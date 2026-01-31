<?php
namespace App\Services;
use App\Repositories\ScheduleRepository;
use App\Repositories\TimeEntriesRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\TimeEntries;
use Carbon\Carbon;
use App\Services\AuditTrailService;
use Illuminate\Support\Collection;

class TimeEntriesService
{
    protected TimeEntriesRepository $timeEntriesRepository;
    protected AuditTrailService $auditTrailService;
    protected ScheduleRepository $scheduleRepository;

    public function __construct(TimeEntriesRepository $timeEntriesRepository, AuditTrailService $auditTrailService, ScheduleRepository $scheduleRepository)
    {
        $this->timeEntriesRepository = $timeEntriesRepository;
        $this->auditTrailService = $auditTrailService;
        $this->scheduleRepository = $scheduleRepository;
    }

    /**
     * Get all time entries with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllTimeEntries(array $params = []): LengthAwarePaginator|Collection
    {

        // Convert string boolean values to actual booleans
        if (isset($params['is_remote'])) {
            $params['is_remote'] = filter_var($params['is_remote'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        if (isset($params['is_traverse'])) {
            $params['is_traverse'] = filter_var($params['is_traverse'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        if (isset($params['on_leave'])) {
            $params['on_leave'] = filter_var($params['on_leave'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        if (isset($params['with_dtr_correction'])) {
            $params['with_dtr_correction'] = filter_var($params['with_dtr_correction'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        $validator = Validator::make($params, [
            // More flexible datetime format validation for both date-only and datetime strings
            'time_in' => 'nullable',  
            'time_out' => 'nullable',
            'shift_id' => 'nullable|integer|exists:shifts,id',
            'schedule_id' => 'nullable|integer|exists:schedules,id',
            'schedule_date' => 'nullable|date_format:Y-m-d',
            // Time-only format validation
            'break_in' => 'nullable',
            'break_out' => 'nullable',
            'on_leave' => 'nullable|boolean',
            'is_remote' => 'nullable|boolean',
            'with_dtr_corrected' => 'nullable|boolean',
            'is_traverse' => 'nullable|boolean',
            'leave_type' => 'nullable|string',
            'with_dtr_correction' => 'nullable|boolean',
            'source' => 'nullable|string',
            'status' => 'nullable|string',
            'employee_id' => 'nullable|string',
            // 'is_active' => 'nullable|boolean',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:1000'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $this->processFilters($params);
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? null;

        // Debug logging to help diagnose filter issues
        \Log::info('TimeEntries filtering:', [
            'original_params' => $params,
            'processed_filters' => $filters,
            'break_in_param' => $params['break_in'] ?? 'not provided'
        ]);

        return $this->timeEntriesRepository->getFilteredTimeEntries($filters, $limit, $page);
    }

    /**
     * Process and sanitize filter parameters
     *
     * @param array $params
     * @return array
     */
    protected function processFilters(array $params): array
    {
        $filters = [];
        foreach ($params as $key => $value) {
            // Skip empty values
            if (!$value) {
                continue;
            }
            
            // Handle datetime fields (time_in, time_out)
            if (in_array($key, ['time_in', 'time_out'])) {
                try {
                    // Try to parse as a datetime
                    $dateTime = Carbon::parse($value);
                    $filters[$key] = $dateTime->format('Y-m-d H:i:s'); // Standardize format
                } catch (\Exception $e) {
                    \Log::warning("Failed to parse datetime for $key: $value", ['exception' => $e->getMessage()]);
                    // Skip invalid values
                    continue;
                }
            }
            // Handle time-only fields (break_in, break_out)
            elseif (in_array($key, ['break_in', 'break_out'])) {
                try {
                    // Check if it's a valid time format (HH:MM:SS)
                    if (preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9]):([0-5][0-9])$/', $value)) {
                        $filters[$key] = $value; // Valid time-only format
                    } else {
                        // Try to parse as a datetime and extract just the time
                        $dateTime = Carbon::parse($value);
                        $filters[$key] = $dateTime->format('H:i:s');
                    }
                } catch (\Exception $e) {
                    \Log::warning("Failed to parse time for $key: $value", ['exception' => $e->getMessage()]);
                    // Skip invalid values
                    continue;
                }
            }
            // Handle boolean fields
            elseif (in_array($key, ['on_leave', 'with_dtr_correction', 'is_traverse', 'is_remote']) && $value !== null) {
                $filters[$key] = (bool)$value;
            } 
            // Handle date fields
            elseif ($key === 'schedule_date') {
                try {
                    $date = Carbon::parse($value);
                    $filters[$key] = $date->format('Y-m-d');
                } catch (\Exception $e) {
                    \Log::warning("Failed to parse date for schedule_date: $value", ['exception' => $e->getMessage()]);
                    continue;
                }
            }
            // Handle ID fields
            elseif (in_array($key, ['shift_id', 'schedule_id', 'employee_id'])) {
                $filters[$key] = $value;
            } 
            // Handle string fields
            elseif (in_array($key, ['leave_type', 'source', 'status'])) {
                $filters[$key] = (string)$value;
            }
            // Include pagination parameters
            elseif (in_array($key, ['page', 'limit'])) {
                $filters[$key] = (int)$value;
            }
        }
        return $filters;
    }

    /**
     * Find a time entry by its ID
     *
     * @param int $id
     * @return TimeEntries|null
     */
    public function findTimeEntryById(int $id): ?TimeEntries
    {
        return $this->timeEntriesRepository->findTimeEntryById($id);
    }

    /**
     * Create a new time entry
     *
     * @param array $data
     * @return TimeEntries
     * @throws InvalidArgumentException
     */
    public function createTimeEntry(array $data): TimeEntries
    {
        // Validate input data
        $validator = Validator::make($data, [
            'time_in' => 'required|date_format:Y-m-d H:i:s',
            'time_out' => 'nullable|date_format:Y-m-d H:i:s|after:time_in',
            'schedule_id' => 'nullable|integer|exists:schedules,id',
            'break_in' => 'nullable|date_format:H:i:s',
            'break_out' => 'nullable|date_format:H:i:s|after:break_in',
            'on_leave' => 'nullable|boolean',
            'leave_type' => 'nullable|string|max:255',
            'with_dtr_correction' => 'nullable|boolean',
            'source' => 'nullable|string|max:255',
            'status' => 'nullable|string|max:255',
            'employee_id' => 'required|string|max:50',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Get schedule for the employee and date
        $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn(
            $data['employee_id'], 
            Carbon::parse($data['time_in'])->toDateString()
        );

        // Debug logging
        \Log::info('Found schedule:', [
            'employee_id' => $data['employee_id'],
            'time_in' => $data['time_in'],
            'schedule' => $schedule ? $schedule->toArray() : null
        ]);

        // Set schedule_id from found schedule
        if ($schedule) {
            $data['schedule_id'] = $schedule->id;
        }

        // Create time entry
        $timeEntry = $this->timeEntriesRepository->createTimeEntry($data);

        // Log audit trail
        $this->auditTrailService->log(
            'created',
            'time_entry',
            'Created time entry with ID: ' . $timeEntry->id,
            null,
            $timeEntry->toArray()
        );

        return $timeEntry;
    }

    /**
     * Update an existing time entry
     *
     * @param int $id
     * @param array $data
     * @return TimeEntries|null
     * @throws InvalidArgumentException
     */
    public function updateTimeEntry(int $id, array $data): ?TimeEntries
    {
        $validator = Validator::make($data, [
            'time_in' => 'sometimes|required|date_format:Y-m-d H:i:s',
            'time_out' => 'sometimes|nullable|date_format:Y-m-d H:i:s|after:time_in',
            // 'shift_id' => 'sometimes|nullable|integer|exists:shifts,id',
            'schedule_id' => 'sometimes|required|integer|exists:schedules,id',
            'break_in' => 'sometimes|nullable|date_format:H:i:s',
            'break_out' => 'sometimes|nullable|date_format:H:i:s|after:break_in',
            'on_leave' => 'sometimes|nullable|boolean',
            'leave_type' => 'sometimes|nullable|string|max:255',
            'with_dtr_correction' => 'sometimes|nullable|boolean',
            'source' => 'sometimes|nullable|string|max:255',
            'status' => 'sometimes|nullable|string|max:255',
            'employee_id' => 'sometimes|required|string|max:50',
            'accomplishment_report' => 'sometimes|nullable|string',
            // 'is_active' => 'sometimes|nullable|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $oldTimeEntry = $this->timeEntriesRepository->findTimeEntryById($id);
        if (!$oldTimeEntry) {
            throw new InvalidArgumentException('Time entry not found');
        }

        $updatedTimeEntry = $this->timeEntriesRepository->updateTimeEntry($id, $data);
        $this->auditTrailService->log(
            'updated',
            'time_entry',
            'Updated time entry with ID: ' . $id,
            // 'Updated time entry: ' . $id,
            $oldTimeEntry->toArray(),
            $updatedTimeEntry ? $updatedTimeEntry->toArray() : null
        );

        return $updatedTimeEntry;
    }
    /**
     * Delete a time entry by its ID
     *
     * @param int $id
     * @return bool
     * @throws InvalidArgumentException
     */
    public function deleteTimeEntry(int $id): bool
    {
        $oldTimeEntry = $this->timeEntriesRepository->findTimeEntryById($id);
        if (!$oldTimeEntry) {
            throw new InvalidArgumentException('Time entry not found');
        }

        $result = $this->timeEntriesRepository->deleteTimeEntry($id);
        if ($result) {
            $this->auditTrailService->log(
                'deleted',
                'time_entry',
                'Deleted time entry with ID: ' . $id,
                // 'Deleted time entry: ' . $id,
                $oldTimeEntry->toArray(),
                null
            );
        }
        return $result;
    }


    /*
        * Get attendance summary for all employees within a date range
        *
        * @param string $startDate (Y-m-d)
        * @param string $endDate (Y-m-d)
        * @return array
        * @throws InvalidArgumentException
        */
    /**
     * Get attendance summary by month with optional employee filtering
     *
     * @param string $month The month in Y-m format
     * @param string|null $employeeId Optional employee ID to filter results
     * @return Collection Collection of daily attendance summaries
     */
    public function getAttendanceSummary(array $params)
    {
        // \Log::info("Generating attendance summary for month: $month" . ($employeeId ? " and employee: $employeeId" : ""));

        $validator = Validator::make($params, [
            'month' => 'required|date_format:Y-m',
            'employee_id' => 'sometimes|string',
            'status' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        return $this->timeEntriesRepository->getAttendanceSummary($params['month'], $params['employee_id'] ?? null, $params['status'] ?? null);
    }



    /**this is for report section */

    /**
     * Generate tardiness report for employees over a specified date range
     *
     * @param string $startDate (Y-m-d)
     * @param string $endDate (Y-m-d)
     * @return array
     * @throws InvalidArgumentException
     */    
    public function generateTardinessReport(array $params = [])
    {
        // Normalize employee_id to array if it's a string
        if (isset($params['employee_id']) && is_string($params['employee_id'])) {
            // Handle JSON string format like '["EMP001", "EMP002"]'
            $decoded = json_decode($params['employee_id'], true);
            if (is_array($decoded)) {
                $params['employee_id'] = $decoded;
            } else {
                // Handle single value or comma-separated values
                $params['employee_id'] = array_map('trim', explode(',', $params['employee_id']));
            }
        }

        $validator = Validator::make($params, [
            'employee_id' => 'nullable|array',
            'employee_id.*' => 'string',
            'employee_name' => 'nullable|string',
            'frequency' => 'nullable|integer|min:1',
            'frequency_operator' => 'nullable|string',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'limit' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $validator->validated();
        $page = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? 10;
        
        $employeeIds = $filters['employee_id'] ?? [];
        $allGrouped = collect([]);

        // If multiple employee IDs, process each one separately
        if (!empty($employeeIds)) {
            foreach ($employeeIds as $employeeId) {
                $employeeFilters = $filters;
                $employeeFilters['employee_id'] = $employeeId;
                
                $records = $this->timeEntriesRepository->generateTardinessReport($employeeFilters, $limit, $page);
                
                // Process records for this employee
                $grouped = $this->processTardinessRecords($records, $filters);
                $allGrouped = $allGrouped->merge($grouped);
            }
        } else {
            // No employee filter - get all
            $records = $this->timeEntriesRepository->generateTardinessReport($filters, $limit, $page);
            $allGrouped = $this->processTardinessRecords($records, $filters);
        }

        // Step 5: Return JSON (clean format)
        return [
            'success' => true,
            'message' => 'Tardiness report generated successfully',
            'data' => $allGrouped->values(),
            'meta' => [
                'current_page' => $page,
                'per_page' => $limit,
                'records_returned' => $allGrouped->count(),
            ],
        ];
    }

    /**
     * Process tardiness records and group by employee
     */
    private function processTardinessRecords($records, $filters)
    {
        // Step 1: Build raw result
        $result = [];
        foreach ($records as $value) {
            $maxTimeIn = null;

            if ($value->schedule && $value->schedule->shift && $value->schedule->shift->max_time_in) {
                $dateTimeString = $value->schedule->schedule_date . ' ' . $value->schedule->shift->max_time_in;
                try {
                    $maxTimeIn = Carbon::parse($dateTimeString)->format('Y-m-d H:i:s');
                } catch (\Exception $e) {
                    $maxTimeIn = $dateTimeString;
                }
            }

            $result[] = [
                'employee_id' => $value->employee_id,
                'employee_name' => $value->employee->employee_name,
                'schedule' => $value->schedule?->schedule_date,
                'max_time_in' => $maxTimeIn,
                'time_in' => $value->time_in,
            ];
        }

        // Step 2: Compute lateness per record
        $collection = collect($result)->map(function ($row) {
            try {
                $max = Carbon::parse($row['max_time_in']);
                $actualFull = Carbon::parse($row['time_in']);
            } catch (\Exception $e) {
                return array_merge($row, [
                    'late_seconds' => 0,
                    'duration' => '00:00:00',
                ]);
            }

            $actualAnchored = Carbon::parse($row['schedule'] . ' ' . $actualFull->format('H:i:s'));
            $actual = $max->diffInDays($actualAnchored) > 1 ? $actualFull : $actualAnchored;

            $lateSeconds = $actual->greaterThan($max)
                ? $max->diffInSeconds($actual)
                : 0;

            // Convert seconds to HH:MM:SS
            $hours = floor($lateSeconds / 3600);
            $minutes = floor(($lateSeconds % 3600) / 60);
            $seconds = $lateSeconds % 60;
            $duration = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);

            return array_merge($row, [
                'late_seconds' => $lateSeconds,
                'duration' => $duration,
            ]);
        });

        // Step 3: Group per employee
        $grouped = $collection->groupBy('employee_id')->map(function (Collection $group) {
            $first = $group->first();

            $dates = $group->pluck('schedule')->filter()->sort();
            $start = $dates->first() ? Carbon::parse($dates->first()) : null;
            $end = $dates->last() ? Carbon::parse($dates->last()) : null;
            $dateCovered = $start && $end
                ? $start->format('Y-m-d') . ' to ' . $end->format('Y-m-d')
                : null;

            $frequency = $group->count();
            $frequencyPer10Month = intdiv($frequency, 10);

            $totalSeconds = $group->sum('late_seconds');
            $hours = floor($totalSeconds / 3600);
            $minutes = floor(($totalSeconds % 3600) / 60);
            $seconds = $totalSeconds % 60;
            $totalDuration = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);

            return [
                'employee_id' => $first['employee_id'],
                'employee_name' => $first['employee_name'],
                'date_covered' => $dateCovered,
                'frequency' => $frequency,
                'frequency_per_10_month' => $frequencyPer10Month,
                'total_duration' => $totalDuration,
                'employee_data' => $group->values()->all(),
            ];
        })->values();

        // Step 4: Apply frequency operator filter (if provided)
        if (!empty($filters['frequency']) && !empty($filters['frequency_operator'])) {
            $operatorMap = [
                'less_than'     => '<',
                'greater_than'  => '>',
                'equal'         => '=',
                'like'          => 'like',
                'contains'      => 'like',
                'starts_with'   => 'like',
                'ends_with'     => 'like',
                'lte'           => '<=',
                'gte'           => '>=',
            ];

            $operator = $operatorMap[$filters['frequency_operator']] ?? '=';

            $grouped = $grouped->filter(function ($item) use ($filters, $operator) {
                $frequency = $item['frequency'];
                $filterVal = $filters['frequency'];

                switch ($operator) {
                    case '<':  return $frequency < $filterVal;
                    case '>':  return $frequency > $filterVal;
                    case '<=': return $frequency <= $filterVal;
                    case '>=': return $frequency >= $filterVal;
                    case '=':  return $frequency == $filterVal;
                    default:   return true;
                }
            })->values();
        }

        return $grouped;
    }


        /**
     * Generate undertime report for employees over a specified date range
     *
     * @param string $startDate (Y-m-d)
     * @param string $endDate (Y-m-d)
     * @return array
     * @throws InvalidArgumentException
     */    
    public function generateUndertimeReport(array $params = [])
    {
        // Normalize employee_id to array if it's a string
        if (isset($params['employee_id']) && is_string($params['employee_id'])) {
            // Handle JSON string format like '["EMP001", "EMP002"]'
            $decoded = json_decode($params['employee_id'], true);
            if (is_array($decoded)) {
                $params['employee_id'] = $decoded;
            } else {
                // Handle single value or comma-separated values
                $params['employee_id'] = array_map('trim', explode(',', $params['employee_id']));
            }
        }

        $validator = Validator::make($params, [
            'employee_id' => 'nullable|array',
            'employee_id.*' => 'string',
            'employee_name' => 'nullable|string',
            'frequency' => 'nullable|integer|min:1',
            'frequency_operator' => 'nullable|string',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'limit' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $validator->validated();
        $page = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? 10;
        
        $employeeIds = $filters['employee_id'] ?? [];
        $allGrouped = collect([]);

        // If multiple employee IDs, process each one separately
        if (!empty($employeeIds)) {
            foreach ($employeeIds as $employeeId) {
                $employeeFilters = $filters;
                $employeeFilters['employee_id'] = $employeeId;
                
                $records = $this->timeEntriesRepository->generateUndertimeReport($employeeFilters, $limit, $page);
                
                // Process records for this employee
                $grouped = $this->processUndertimeRecords($records, $filters);
                $allGrouped = $allGrouped->merge($grouped);
            }
        } else {
            // No employee filter - get all
            $records = $this->timeEntriesRepository->generateUndertimeReport($filters, $limit, $page);
            $allGrouped = $this->processUndertimeRecords($records, $filters);
        }

        // Return JSON (clean format)
        return [
            'success' => true,
            'message' => 'Undertime report generated successfully',
            'data' => $allGrouped->values(),
            'meta' => [
                'current_page' => $page,
                'per_page' => $limit,
                'records_returned' => $allGrouped->count(),
            ],
        ];
    }

    /**
     * Process undertime records and group by employee
     */
    private function processUndertimeRecords($records, $filters)
    {
        // Step 1: Build raw result
        $result = [];
        foreach ($records as $value) {
            if ($value->schedule && $value->schedule->shift) {
                $undertimeInSecods = ($value->schedule->shift->min_work_hours - $value->total_hours) * 60;
                $minWorkingHOurs = $value->schedule->shift->min_work_hours * 3600;
                $totalWorksHours = $value->total_hours * 3600;
                $undertimeInSecods = $minWorkingHOurs - $totalWorksHours;
            }

            $result[] = [
                'employee_id' => $value->employee_id,
                'employee_name' => $value->employee->employee_name,
                'schedule' => $value->schedule?->schedule_date,
                'undertime_seconds' => $undertimeInSecods,
            ];
        }

        // Step 2: Compute undertime per record
        $collection = collect($result)->map(function ($row) {
            $undertimeSeconds = $row['undertime_seconds'] > 0 ? $row['undertime_seconds'] : 0;

            // Convert seconds to HH:MM:SS
            $hours = floor($undertimeSeconds / 3600);
            $minutes = floor(($undertimeSeconds % 3600) / 60);
            $seconds = $undertimeSeconds % 60;
            $duration = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);

            return array_merge($row, [
                'duration' => $duration,
            ]);
        });

        // Step 3: Group per employee
        $grouped = $collection->groupBy('employee_id')->map(function (Collection $group) {
            $first = $group->first();

            $dates = $group->pluck('schedule')->filter()->sort();
            $start = $dates->first() ? Carbon::parse($dates->first()) : null;
            $end = $dates->last() ? Carbon::parse($dates->last()) : null;
            $dateCovered = $start && $end
                ? $start->format('Y-m-d') . ' to ' . $end->format('Y-m-d')
                : null;

            $frequency = $group->count();
            $frequencyPer10Month = intdiv($frequency, 10);

            $totalSeconds = $group->sum('undertime_seconds');
            $hours = floor($totalSeconds / 3600);
            $minutes = floor(($totalSeconds % 3600) / 60);
            $seconds = $totalSeconds % 60;
            $totalDuration = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);

            return [
                'employee_id' => $first['employee_id'],
                'employee_name' => $first['employee_name'],
                'date_covered' => $dateCovered,
                'frequency' => $frequency,
                'frequency_per_10_month' => $frequencyPer10Month,
                'total_duration' => $totalDuration,
                'employee_data' => $group->values()->all(),
            ];
        })->values();

        // Step 4: Apply frequency operator filter (if provided)
        if (!empty($filters['frequency']) && !empty($filters['frequency_operator'])) {
            $operatorMap = [
                'less_than'     => '<',
                'greater_than'  => '>',
                'equal'         => '=',
                'like'          => 'like',
                'contains'      => 'like',
                'starts_with'   => 'like',
                'ends_with'     => 'like',
                'lte'           => '<=',
                'gte'           => '>=',
            ];

            $operator = $operatorMap[$filters['frequency_operator']] ?? '=';

            $grouped = $grouped->filter(function ($item) use ($filters, $operator) {
                $frequency = $item['frequency'];
                $filterVal = $filters['frequency'];

                switch ($operator) {
                    case '<':  return $frequency < $filterVal;
                    case '>':  return $frequency > $filterVal;
                    case '<=': return $frequency <= $filterVal;
                    case '>=': return $frequency >= $filterVal;
                    case '=':  return $frequency == $filterVal;
                    default:   return true;
                }
            })->values();
        }

        return $grouped;
    }

    public function generateDtrCorrectionReport(array $params = [])
    {
        // Normalize employee_id to array if it's a string
        if (isset($params['employee_id']) && is_string($params['employee_id'])) {
            // Handle JSON string format like '["EMP001", "EMP002"]'
            $decoded = json_decode($params['employee_id'], true);
            if (is_array($decoded)) {
                $params['employee_id'] = $decoded;
            } else {
                // Handle single value or comma-separated values
                $params['employee_id'] = array_map('trim', explode(',', $params['employee_id']));
            }
        }

        $validator = Validator::make($params, [
            'employee_id' => 'nullable|array',
            'employee_id.*' => 'string',
            'employee_name' => 'nullable|string',
            'frequency' => 'nullable|integer|min:1',
            'frequency_operator' => 'nullable|string',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'limit' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $validator->validated();
        $page = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? 10;
        
        $employeeIds = $filters['employee_id'] ?? [];
        $allGrouped = collect([]);

        // If multiple employee IDs, process each one separately
        if (!empty($employeeIds)) {
            foreach ($employeeIds as $employeeId) {
                $employeeFilters = $filters;
                $employeeFilters['employee_id'] = $employeeId;
                
                $records = $this->timeEntriesRepository->generateDtrCorrectionReport($employeeFilters, $limit, $page);
                
                // Process records for this employee
                $grouped = $this->processDtrCorrectionRecords($records, $filters);
                $allGrouped = $allGrouped->merge($grouped);
            }
        } else {
            // No employee filter - get all
            $records = $this->timeEntriesRepository->generateDtrCorrectionReport($filters, $limit, $page);
            $allGrouped = $this->processDtrCorrectionRecords($records, $filters);
        }

        // Return JSON (clean format)
        return [
            'success' => true,
            'message' => 'DTR correction report generated successfully',
            'data' => $allGrouped->values(),
            'meta' => [
                'current_page' => $page,
                'per_page' => $limit,
                'records_returned' => $allGrouped->count(),
            ],
        ];
    }

    /**
     * Process DTR correction records and group by employee
     */
    private function processDtrCorrectionRecords($records, $filters)
    {
        // Step 1: Build raw result
        $result = [];
        foreach ($records as $value) {

            $result[] = [
                'employee_id' => $value->employee_id,
                'employee_name' => $value->employee->employee_name,
                'schedule' => $value->schedule?->schedule_date,
                'dtr_correction' => Carbon::parse($value->dtrCorrection->date_correction)->format('Y-m-d'),
            ];
        }
        
        // Convert array to Collection before grouping
        $grouped = collect($result)->groupBy('employee_id')->map(function (Collection $group) {
            $first = $group->first();

            $dates = $group->pluck('schedule')->filter()->sort();
            $start = $dates->first() ? Carbon::parse($dates->first()) : null;
            $end = $dates->last() ? Carbon::parse($dates->last()) : null;
            $dateCovered = $start && $end
                ? $start->format('Y-m-d') . ' to ' . $end->format('Y-m-d')
                : null;

            $frequency = $group->count();

            return [
                'employee_id' => $first['employee_id'],
                'employee_name' => $first['employee_name'],
                'date_covered' => $dateCovered,
                'frequency' => $frequency,
                'employee_data' => $group->values()->all(),
            ];
        })->values();

        // Apply frequency operator filter (if provided)
        if (!empty($filters['frequency']) && !empty($filters['frequency_operator'])) {
            $operatorMap = [
                'less_than'     => '<',
                'greater_than'  => '>',
                'equal'         => '=',
                'like'          => 'like',
                'contains'      => 'like',
                'starts_with'   => 'like',
                'ends_with'     => 'like',
                'lte'           => '<=',
                'gte'           => '>=',
            ];

            $operator = $operatorMap[$filters['frequency_operator']] ?? '=';

            $grouped = $grouped->filter(function ($item) use ($filters, $operator) {
                $frequency = $item['frequency'];
                $filterVal = $filters['frequency'];

                switch ($operator) {
                    case '<':  return $frequency < $filterVal;
                    case '>':  return $frequency > $filterVal;
                    case '<=': return $frequency <= $filterVal;
                    case '>=': return $frequency >= $filterVal;
                    case '=':  return $frequency == $filterVal;
                    default:   return true;
                }
            })->values();
        }

        return $grouped;
    }

    // generate absence report
    public function generateAbsencesReport(array $params = [])
    {
        // Normalize employee_id to array if it's a string
        if (isset($params['employee_id']) && is_string($params['employee_id'])) {
            // Handle JSON string format like '["EMP001", "EMP002"]'
            $decoded = json_decode($params['employee_id'], true);
            if (is_array($decoded)) {
                $params['employee_id'] = $decoded;
            } else {
                // Handle single value or comma-separated values
                $params['employee_id'] = array_map('trim', explode(',', $params['employee_id']));
            }
        }

        $validator = Validator::make($params, [
            'employee_id' => 'nullable|array',
            'employee_id.*' => 'string',
            'employee_name' => 'nullable|string',
            'frequency' => 'nullable|integer|min:1',
            'frequency_operator' => 'nullable|string',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'limit' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $validator->validated();
        $page = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? 10;
        
        $employeeIds = $filters['employee_id'] ?? [];
        $allResults = collect([]);

        // If multiple employee IDs, process each one separately
        if (!empty($employeeIds)) {
            foreach ($employeeIds as $employeeId) {
                $employeeFilters = $filters;
                $employeeFilters['employee_id'] = $employeeId;
                
                $result = $this->timeEntriesRepository->generateAbsencesReport($employeeFilters, $limit, $page);
                
                // Merge the data from each employee
                if (isset($result['data'])) {
                    $allResults = $allResults->merge($result['data']);
                }
            }
        } else {
            // No employee filter - get all
            $result = $this->timeEntriesRepository->generateAbsencesReport($filters, $limit, $page);
            if (isset($result['data'])) {
                $allResults = $result['data'];
            }
        }

        return [
            'success' => true,
            'data' => $allResults->values(),
            'meta' => [
                'total' => $allResults->count(),
                'page' => $page,
                'per_page' => $limit,
            ],
        ];
    }

    // generate perfect attendance report
    public function generatePerfectAttendanceReport(array $params = [])
    {
        // Normalize employee_id to array if it's a string
        if (isset($params['employee_id']) && is_string($params['employee_id'])) {
            // Handle JSON string format like '["EMP001", "EMP002"]'
            $decoded = json_decode($params['employee_id'], true);
            if (is_array($decoded)) {
                $params['employee_id'] = $decoded;
            } else {
                // Handle single value or comma-separated values
                $params['employee_id'] = array_map('trim', explode(',', $params['employee_id']));
            }
        }

        $validator = Validator::make($params, [
            'employee_id' => 'nullable|array',
            'employee_id.*' => 'string',
            'employee_name' => 'nullable|string',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'limit' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $validator->validated();
        $page = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? 10;
        
        $employeeIds = $filters['employee_id'] ?? [];
        $allResults = collect([]);

        // If multiple employee IDs, process each one separately
        if (!empty($employeeIds)) {
            foreach ($employeeIds as $employeeId) {
                $employeeFilters = $filters;
                $employeeFilters['employee_id'] = $employeeId;
                
                $result = $this->timeEntriesRepository->generatePerfectAttendanceReport($employeeFilters, $limit, $page);
                
                // Merge the data from each employee
                if (isset($result['data'])) {
                    $allResults = $allResults->merge($result['data']);
                }
            }
        } else {
            // No employee filter - get all
            $result = $this->timeEntriesRepository->generatePerfectAttendanceReport($filters, $limit, $page);
            if (isset($result['data'])) {
                $allResults = $result['data'];
            }
        }

        return [
            'success' => true,
            'message' => 'Perfect attendance report generated successfully',
            'data' => $allResults->values(),
            'meta' => [
                'current_page' => $page,
                'per_page' => $limit,
                'records_returned' => $allResults->count(),
            ],
        ];
    }

    /**
     * Generate online attendance (WFH) report for employees
     *
     * @param array $params
     * @return array
     * @throws InvalidArgumentException
     */
    public function generateOnlineAttendanceReport(array $params = [])
    {
        // Normalize employee_id to array if it's a string
        if (isset($params['employee_id']) && is_string($params['employee_id'])) {
            // Handle JSON string format like '["EMP001", "EMP002"]'
            $decoded = json_decode($params['employee_id'], true);
            if (is_array($decoded)) {
                $params['employee_id'] = $decoded;
            } else {
                // Handle single value or comma-separated values
                $params['employee_id'] = array_map('trim', explode(',', $params['employee_id']));
            }
        }

        $validator = Validator::make($params, [
            'employee_id' => 'nullable|array',
            'employee_id.*' => 'string',
            'employee_name' => 'nullable|string',
            'frequency' => 'nullable|integer|min:1',
            'frequency_operator' => 'nullable|string',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'limit' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $validator->validated();
        $page = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? 10;
        
        $employeeIds = $filters['employee_id'] ?? [];
        $allGrouped = collect([]);

        // If multiple employee IDs, process each one separately
        if (!empty($employeeIds)) {
            foreach ($employeeIds as $employeeId) {
                $employeeFilters = $filters;
                $employeeFilters['employee_id'] = $employeeId;
                
                $records = $this->timeEntriesRepository->generateOnlineAttendanceReport($employeeFilters, $limit, $page);
                
                // Process records for this employee
                $grouped = $this->processOnlineAttendanceRecords($records, $filters);
                $allGrouped = $allGrouped->merge($grouped);
            }
        } else {
            // No employee filter - get all
            $records = $this->timeEntriesRepository->generateOnlineAttendanceReport($filters, $limit, $page);
            $allGrouped = $this->processOnlineAttendanceRecords($records, $filters);
        }

        // Return JSON (clean format)
        return [
            'success' => true,
            'message' => 'Online attendance (WFH) report generated successfully',
            'data' => $allGrouped->values(),
            'meta' => [
                'current_page' => $page,
                'per_page' => $limit,
                'records_returned' => $allGrouped->count(),
            ],
        ];
    }

    /**
     * Process online attendance (WFH) records and group by employee
     */
    private function processOnlineAttendanceRecords($records, $filters)
    {
        // Step 1: Build raw result
        $result = [];
        foreach ($records as $value) {
            $result[] = [
                'employee_id' => $value->employee_id,
                'employee_name' => $value->employee->employee_name,
                'schedule_date' => $value->schedule?->schedule_date,
                'time_in' => $value->time_in,
                'time_out' => $value->time_out,
                'total_hours' => $value->total_hours,
                'remarks' => $value->remarks,
            ];
        }

        // Step 2: Group per employee
        $grouped = collect($result)->groupBy('employee_id')->map(function (Collection $group) {
            $first = $group->first();

            $dates = $group->pluck('schedule_date')->filter()->sort();
            $start = $dates->first() ? Carbon::parse($dates->first()) : null;
            $end = $dates->last() ? Carbon::parse($dates->last()) : null;
            $dateCovered = $start && $end
                ? $start->format('Y-m-d') . ' to ' . $end->format('Y-m-d')
                : null;

            $frequency = $group->count();
            $totalHours = $group->sum('total_hours');

            return [
                'employee_id' => $first['employee_id'],
                'employee_name' => $first['employee_name'],
                'date_covered' => $dateCovered,
                'frequency' => $frequency,
                'total_wfh_hours' => round($totalHours, 2),
                'employee_data' => $group->values()->all(),
            ];
        })->values();

        // Step 3: Apply frequency operator filter (if provided)
        if (!empty($filters['frequency']) && !empty($filters['frequency_operator'])) {
            $operatorMap = [
                'less_than'     => '<',
                'greater_than'  => '>',
                'equal'         => '=',
                'like'          => 'like',
                'contains'      => 'like',
                'starts_with'   => 'like',
                'ends_with'     => 'like',
                'lte'           => '<=',
                'gte'           => '>=',
            ];

            $operator = $operatorMap[$filters['frequency_operator']] ?? '=';

            $grouped = $grouped->filter(function ($item) use ($filters, $operator) {
                $frequency = $item['frequency'];
                $filterVal = $filters['frequency'];

                switch ($operator) {
                    case '<':  return $frequency < $filterVal;
                    case '>':  return $frequency > $filterVal;
                    case '<=': return $frequency <= $filterVal;
                    case '>=': return $frequency >= $filterVal;
                    case '=':  return $frequency == $filterVal;
                    default:   return true;
                }
            })->values();
        }

        return $grouped;
    }

    /**
     * Generate problematic time-in report for employees
     *
     * @param array $params
     * @return array
     * @throws InvalidArgumentException
     */
    public function generateIssueTrackerReport(array $params = [])
    {
        // Normalize employee_id to array if it's a string
        if (isset($params['employee_id']) && is_string($params['employee_id'])) {
            // Handle JSON string format like '["EMP001", "EMP002"]'
            $decoded = json_decode($params['employee_id'], true);
            if (is_array($decoded)) {
                $params['employee_id'] = $decoded;
            } else {
                // Handle single value or comma-separated values
                $params['employee_id'] = array_map('trim', explode(',', $params['employee_id']));
            }
        }

        $validator = Validator::make($params, [
            'employee_id' => 'nullable|array',
            'employee_id.*' => 'string',
            'employee_name' => 'nullable|string',
            'frequency' => 'nullable|integer|min:1',
            'frequency_operator' => 'nullable|string',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'limit' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $validator->validated();
        $page = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? 10;
        
        $employeeIds = $filters['employee_id'] ?? [];
        $allGrouped = collect([]);

        // If multiple employee IDs, process each one separately
        if (!empty($employeeIds)) {
            foreach ($employeeIds as $employeeId) {
                $employeeFilters = $filters;
                $employeeFilters['employee_id'] = $employeeId;
                
                $records = $this->timeEntriesRepository->generateIssueTrackerReport($employeeFilters, $limit, $page);
                
                // Process records for this employee
                $grouped = $this->processIssueTrackerRecords($records, $filters);
                $allGrouped = $allGrouped->merge($grouped);
            }
        } else {
            // No employee filter - get all
            $records = $this->timeEntriesRepository->generateIssueTrackerReport($filters, $limit, $page);
            $allGrouped = $this->processIssueTrackerRecords($records, $filters);
        }

        // Return JSON (clean format)
        return [
            'success' => true,
            'message' => 'Problematic time-in report generated successfully',
            'data' => $allGrouped->values(),
            'meta' => [
                'current_page' => $page,
                'per_page' => $limit,
                'records_returned' => $allGrouped->count(),
            ],
        ];
    }

    /**
     * Process problematic time-in records and group by employee
     */
    private function processIssueTrackerRecords($records, $filters)
    {
        // Step 1: Build raw result
        $result = [];
        foreach ($records as $value) {
            $result[] = [
                'employee_id' => $value->employee_id,
                'employee_name' => $value->employee->employee_name,
                'schedule_date' => $value->schedule?->schedule_date,
                'time_in' => $value->time_in,
                'time_out' => $value->time_out,
                'status' => $value->status,
                'remarks' => $value->remarks,
                'issue' => $this->identifyProblematicIssue($value),
            ];
        }

        // Step 2: Group per employee
        $grouped = collect($result)->groupBy('employee_id')->map(function (Collection $group) {
            $first = $group->first();

            $dates = $group->pluck('schedule_date')->filter()->sort();
            $start = $dates->first() ? Carbon::parse($dates->first()) : null;
            $end = $dates->last() ? Carbon::parse($dates->last()) : null;
            $dateCovered = $start && $end
                ? $start->format('Y-m-d') . ' to ' . $end->format('Y-m-d')
                : null;

            $frequency = $group->count();

            return [
                'employee_id' => $first['employee_id'],
                'employee_name' => $first['employee_name'],
                'date_covered' => $dateCovered,
                'frequency' => $frequency,
                'employee_data' => $group->values()->all(),
            ];
        })->values();

        // Step 3: Apply frequency operator filter (if provided)
        if (!empty($filters['frequency']) && !empty($filters['frequency_operator'])) {
            $operatorMap = [
                'less_than'     => '<',
                'greater_than'  => '>',
                'equal'         => '=',
                'like'          => 'like',
                'contains'      => 'like',
                'starts_with'   => 'like',
                'ends_with'     => 'like',
                'lte'           => '<=',
                'gte'           => '>=',
            ];

            $operator = $operatorMap[$filters['frequency_operator']] ?? '=';

            $grouped = $grouped->filter(function ($item) use ($filters, $operator) {
                $frequency = $item['frequency'];
                $filterVal = $filters['frequency'];

                switch ($operator) {
                    case '<':  return $frequency < $filterVal;
                    case '>':  return $frequency > $filterVal;
                    case '<=': return $frequency <= $filterVal;
                    case '>=': return $frequency >= $filterVal;
                    case '=':  return $frequency == $filterVal;
                    default:   return true;
                }
            })->values();
        }

        return $grouped;
    }

    /**
     * Identify the specific issue with a problematic time entry
     */
    private function identifyProblematicIssue($timeEntry): string
    {
        if ($timeEntry->time_in && !$timeEntry->time_out) {
            return 'Missing time out';
        } elseif (!$timeEntry->time_in && $timeEntry->time_out) {
            return 'Missing time in';
        } elseif (!$timeEntry->time_in && !$timeEntry->time_out) {
            return 'Missing both time in and time out';
        }
        return 'Unknown issue';
    }


    /**
     * generate payroll report
     */
    public function generatePayrollSummaryReport(array $params = [])
    {
        // Normalize employee_id to array if it's a string
        if (isset($params['employee_id']) && is_string($params['employee_id'])) {
            // Handle JSON string format like '["EMP001", "EMP002"]'
            $decoded = json_decode($params['employee_id'], true);
            if (is_array($decoded)) {
                $params['employee_id'] = $decoded;
            } else {
                // Handle single value or comma-separated values
                $params['employee_id'] = array_map('trim', explode(',', $params['employee_id']));
            }
        }

        // Normalize presume_date to array if it's a string
        if (isset($params['presume_date']) && is_string($params['presume_date'])) {
            $decoded = json_decode($params['presume_date'], true);
            if (is_array($decoded)) {
                $params['presume_date'] = $decoded;
            } else {
                $params['presume_date'] = array_map('trim', explode(',', $params['presume_date']));
            }
        }

        // Normalize presume_deduct to array if it's a string
        if (isset($params['presume_deduct']) && is_string($params['presume_deduct'])) {
            $decoded = json_decode($params['presume_deduct'], true);
            if (is_array($decoded)) {
                $params['presume_deduct'] = $decoded;
            } else {
                $params['presume_deduct'] = array_map('trim', explode(',', $params['presume_deduct']));
            }
        }

        $validator = Validator::make($params, [
            'employee_id' => 'required|array',
            'employee_id.*' => 'string',
            'date_from' => 'required|date_format:Y-m-d',
            'date_to' => 'required|date_format:Y-m-d|after_or_equal:date_from',
            'presume_date' => 'nullable|array',
            'presume_date.*' => 'date_format:Y-m-d',
            'presume_deduct' => 'nullable|array',
            'presume_deduct.*' => 'date_format:Y-m-d',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $filters = $validator->validated();
        $employeeIds = $filters['employee_id'];
        $dateFrom = $filters['date_from'];
        $dateTo = $filters['date_to'];
        $presumeDates = $filters['presume_date'] ?? [];
        $presumeDeduct = $filters['presume_deduct'] ?? [];

        $results = [];

        foreach ($employeeIds as $employeeId) {
            // Get all time entries for this employee in date range
            $timeEntries = $this->timeEntriesRepository->getTimeEntriesByEmployeeAndDateRange(
                $employeeId,
                $dateFrom,
                $dateTo
            );

            $totalLateSeconds = 0;
            $totalUndertimeSeconds = 0;
            $totalAbsent = 0;
            $totalLeaveWithoutPay = 0;
            $totalLeaveWitPay = 0;
            $totalOvertimeHours = 0;
            $totalPresumedPresent = 0;

            // Count all presume_deduct dates as absences upfront
            $totalAbsent = count($presumeDeduct);

            foreach ($timeEntries as $entry) {
                $scheduleDate = $entry->schedule?->schedule_date;
      
                // Skip calculations if date is in presume_deduct (already counted as absent)
                if (in_array($scheduleDate, $presumeDeduct)) {
                    continue;
                }

                // Skip calculations if date is in presume_date (presumed perfect attendance)
                if (in_array($scheduleDate, $presumeDates)) {
                    $totalPresumedPresent++;
                    continue;
                }

                // Calculate tardiness (late) with break time exclusion
                if ($entry->schedule && $entry->schedule->shift && $entry->schedule->shift->max_time_in && $entry->time_in && !$entry->cto_id && !$entry->leave_id) {
                    try {
                        $shift = $entry->schedule->shift;
                        $maxTimeIn = Carbon::parse($scheduleDate . ' ' . $shift->max_time_in);
                        $actualTimeIn = Carbon::parse($entry->time_in);
                        
                        if ($actualTimeIn->greaterThan($maxTimeIn)) {
                            $lateSeconds = $maxTimeIn->diffInSeconds($actualTimeIn);
                            
                            // Get break times if shift has breaks (note: break_in/break_out are swapped in DB)
                            if (!$shift->is_no_break && $shift->break_in && $shift->break_out) {
                                $breakStart = Carbon::parse($scheduleDate . ' ' . $shift->break_out); // break_out is actually start
                                $breakEnd = Carbon::parse($scheduleDate . ' ' . $shift->break_in);     // break_in is actually end
                                
                                // Apply break exclusion logic
                                if ($maxTimeIn->lt($breakStart)) {
                                    // If came in during break (after break started but before/at break end)
                                    if ($actualTimeIn->gte($breakStart) && $actualTimeIn->lte($breakEnd)) {
                                        // They're late from max_time_in to break start only (exclude the break)
                                        $lateSeconds = $maxTimeIn->diffInSeconds($breakStart);
                                    }
                                    // If came in after break ended
                                    else if ($actualTimeIn->gt($breakEnd)) {
                                        // Calculate: (max_time_in to break_start) + (break_end to actual_time_in)
                                        $lateBeforeBreak = $maxTimeIn->diffInSeconds($breakStart);
                                        $lateAfterBreak = $breakEnd->diffInSeconds($actualTimeIn);
                                        $lateSeconds = $lateBeforeBreak + $lateAfterBreak;
                                    }
                                }
                            }
                            
                            $totalLateSeconds += $lateSeconds;
                        }
                    } catch (\Exception $e) {
                        \Log::warning("Error calculating tardiness for entry {$entry->id}: " . $e->getMessage());
                    }
                }

                // Calculate undertime with break time exclusion
                if ($entry->schedule && $entry->schedule->shift && $entry->time_out && !$entry->cto_id && !$entry->leave_id) {
                    try {
                        $shift = $entry->schedule->shift;
                        
                        // Check if left early from expected time out
                        if ($shift->time_out) {
                            $expectedTimeOut = Carbon::parse($scheduleDate . ' ' . $shift->time_out);
                            $actualTimeOut = Carbon::parse($entry->time_out);
                            
                            if ($actualTimeOut->lt($expectedTimeOut)) {
                                $undertimeSeconds = $actualTimeOut->diffInSeconds($expectedTimeOut);
                                
                                // Get break times if shift has breaks (note: break_in/break_out are swapped in DB)
                                if (!$shift->is_no_break && $shift->break_in && $shift->break_out) {
                                    $breakStart = Carbon::parse($scheduleDate . ' ' . $shift->break_out); // break_out is actually start
                                    $breakEnd = Carbon::parse($scheduleDate . ' ' . $shift->break_in);     // break_in is actually end
                                    
                                    // Apply break exclusion logic for undertime
                                    // If left before break started
                                    if ($actualTimeOut->lte($breakStart)) {
                                        // They left before break, undertime is: actual_time_out to expected_time_out minus break duration
                                        $undertimeWithoutBreak = $actualTimeOut->diffInSeconds($breakStart);
                                        $undertimeAfterBreak = $breakEnd->diffInSeconds($expectedTimeOut);
                                        $undertimeSeconds = $undertimeWithoutBreak + $undertimeAfterBreak;
                                    }
                                    // If left during break (after break started but before/at break end)
                                    else if ($actualTimeOut->gt($breakStart) && $actualTimeOut->lte($breakEnd)) {
                                        // They left during break, undertime is: break_end to expected_time_out only
                                        $undertimeSeconds = $breakEnd->diffInSeconds($expectedTimeOut);
                                    }
                                    // If left after break but before expected time out - no adjustment needed
                                }
                                
                                $totalUndertimeSeconds += $undertimeSeconds;
                            }
                        }
                    } catch (\Exception $e) {
                        \Log::warning("Error calculating undertime for entry {$entry->id}: " . $e->getMessage());
                    }
                }

                // Count leave with pay and without pay
                if ($entry->leave_id) {
                    $leave = $entry->leave;
                    \Log::info("Checking leave for entry {$entry->id}", [
                        'leave_id' => $entry->leave_id,
                        'leave_exists' => $leave ? 'yes' : 'no',
                        'is_with_pay' => $leave ? $leave->is_with_pay : 'N/A'
                    ]);
                    
                    if ($leave) {
                        // Use loose comparison or explicit check for 0/false
                        if ($leave->is_with_pay === false || $leave->is_with_pay === 0) {
                            $totalLeaveWithoutPay++;
                            \Log::info("Counted leave without pay for date: {$scheduleDate}");
                        } else {
                            $totalLeaveWitPay++;
                            \Log::info("Counted leave with pay for date: {$scheduleDate}");
                        }
                    }
                }

                // Count overtime hours
                if ($entry->overtime_id) {
                    $overtime = $entry->overtime;
                    $totalOvertimeHours += $overtime ? $overtime->total_hours : 0;
                }
            }

            // Check for absences (schedules without time entries)
            $schedules = $this->scheduleRepository->getSchedulesByEmployeeAndDateRange(
                $employeeId,
                $dateFrom,
                $dateTo
            );

            // Count total schedules and add presume_date count
            $totalSchedules = $schedules->count() + count($presumeDates);

            foreach ($schedules as $schedule) {
                $scheduleDate = $schedule->schedule_date;
                
                // Skip absence check if date is in presume_date (presumed present - no absence)
                if (in_array($scheduleDate, $presumeDates)) {
                    continue;
                }

                // Skip if date is in presume_deduct - already counted in time entries loop
                if (in_array($scheduleDate, $presumeDeduct)) {
                    continue;
                }
                // Check if there's a time entry for this schedule
                $hasTimeEntry = $timeEntries->contains(function ($entry) use ($schedule) {
                    return $entry->schedule_id === $schedule->id;
                });
                

                // If no time entry and no leave, count as absent
                if (!$hasTimeEntry) {
                    $leave = \App\Models\Leave::where('employee_id', $employeeId)
                        ->where('date_leave', $scheduleDate)
                        ->where('status', 'approved')
                        ->first();
                    
                    \Log::info("Checking absence for schedule date: {$scheduleDate}", [
                        'has_time_entry' => false,
                        'leave_exists' => $leave ? 'yes' : 'no',
                        'is_with_pay' => $leave ? ($leave->is_with_pay ? 'true' : 'false') : 'N/A'
                    ]);
                    
                    if (!$leave) {
                        $totalAbsent++;
                        \Log::info("Counted as absent (no leave): {$scheduleDate}");
                    } elseif ($leave->is_with_pay === false || $leave->is_with_pay === 0) {
                        $totalLeaveWithoutPay++;
                        \Log::info("Counted as leave without pay: {$scheduleDate}");
                    } else {
                        $totalLeaveWitPay++;
                        \Log::info("Counted as leave with pay: {$scheduleDate}");
                    }
                }
            }

            // Convert seconds to hours and minutes
            $lateHours = floor($totalLateSeconds / 3600);
            $lateMinutes = floor(($totalLateSeconds % 3600) / 60);
            
            $undertimeHours = floor($totalUndertimeSeconds / 3600);
            $undertimeMinutes = floor(($totalUndertimeSeconds % 3600) / 60);

            // Calculate total leaves (with pay + without pay)
            $totalLeaves = $totalLeaveWitPay + $totalLeaveWithoutPay;

            $results[] = [
                'employee_id' => $employeeId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'total_schedules' => $totalSchedules,
                'total_late_hours' => $lateHours,
                'total_late_minutes' => $lateMinutes,
                'total_undertime_hours' => $undertimeHours,
                'total_undertime_minutes' => $undertimeMinutes,
                'total_absent' => $totalAbsent,
                'total_leaves' => $totalLeaves,
                'total_leave_without_pay' => $totalLeaveWithoutPay,
                'total_leave_with_pay' => $totalLeaveWitPay,
                'overtime_hours' => round($totalOvertimeHours, 2),
            ];
        }

        return [
            'success' => true,
            'message' => 'Payroll summary report generated successfully',
            'data' => $results,
        ];
    }


    // training services
    public function storeTrainingEntries(array $data)
    {
        $validator = Validator::make($data, [
            'employee_id' => 'required|array|min:1',
            'employee_id.*' => 'required|string',
            'training_id' => 'required|integer',
            'schedule_date' => 'required|date_format:Y-m-d',
            'training_hours' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        

        $results = [];
        
        foreach ($data['employee_id'] as $employee) {
            $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($employee, $data['schedule_date']);
            if (!$schedule) {
                throw new InvalidArgumentException("No schedule found for employee ID {$employee} on date {$data['schedule_date']}");
            }
            $entryData = [
                'employee_id' => $employee,
                'training_id' => $data['training_id'],
                'schedule_id' => $schedule->id,
                'training_hours' => $data['training_hours'],
            ];
            
            $result = $this->timeEntriesRepository->createTimeEntry($entryData);
            $results[] = $result;
            
            // Log the creation
            $this->auditTrailService->log(
                'created',
                'TimeEntries',
                'Created training time entry for employee: ' . $employee,
                null,
                $result->toArray() ?? []
            );
        }
        
        return $results;
    }

}