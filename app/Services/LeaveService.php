<?php
namespace App\Services;
use App\Repositories\LeaveRepository;
use App\Repositories\LeaveManagementRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\TimeEntriesRepository;
use App\Repositories\BiometricRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use App\Traits\HasValidationRules;
use App\Services\AuditTrailService;
use App\Services\LeaveReturnService;
use Carbon\Carbon;
use App\Helpers\DateHelper;
use App\Models\Leave;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\Collection;

class LeaveService extends BaseService
{
    use HasValidationRules;
    protected LeaveRepository $leaveRepository;
    protected LeaveManagementRepository $leaveManagementRepository;
    protected ScheduleRepository $scheduleRepository;
    protected TimeEntriesRepository $timeEntriesRepository;
    protected BiometricRepository $biometricRepository;
    protected AuditTrailService $auditTrailService;
    protected LeaveReturnService $leaveReturnService;

    public function __construct(LeaveRepository $leaveRepository, LeaveManagementRepository $leaveManagementRepository, ScheduleRepository $scheduleRepository, TimeEntriesRepository $timeEntriesRepository, BiometricRepository $biometricRepository, AuditTrailService $auditTrailService, LeaveReturnService $leaveReturnService)
    {
        $this->leaveRepository = $leaveRepository;
        $this->leaveManagementRepository = $leaveManagementRepository;
        $this->scheduleRepository = $scheduleRepository;
        $this->biometricRepository = $biometricRepository;
        $this->timeEntriesRepository = $timeEntriesRepository;
        $this->auditTrailService = $auditTrailService;
        $this->leaveReturnService = $leaveReturnService;
    }

    /**
     * Get all leave entries with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllLeaveEntries(array $params = [])
    {
        // Step 1: Define base validation rules (no operators yet)
        $baseRules = [
            'employee_id'   => 'nullable|string',
            'leave_type_id' => 'nullable|integer|exists:leave_types,id',
            'date_filed'     => 'nullable|date_format:Y-m-d',
            'date_leave'       => 'nullable|date_format:Y-m-d',
            'total_days'    => 'nullable|number',
            'total_hours'   => 'nullable|number',
            'is_half_day'   => 'nullable|boolean',
            'is_with_pay'   => 'nullable|boolean',
            'reason'        => 'nullable|string',
            'remarks'        => 'nullable|string',
            'status'        => 'nullable|string|in:pending,approved,disapproved',
            'page'          => 'nullable|integer|min:1',
            'limit'         => 'nullable|integer|min:1|max:1000',
        ];

        // Step 2: Merge in operator validation using your trait
        $rules = $this->withOperators($baseRules);

        // Step 3: Validate parameters
        $validator = Validator::make($params, $rules);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Step 4: Retrieve validated data
        $filters = $validator->validated();

        // Step 5: Pagination defaults
        $page  = $params['page'] ?? 1;
        $limit = $params['limit'] ?? null;

        // Step 6: Logging for debugging filters and operators
        \Log::info('Leave filtering:', [
            'filters' => $filters,
        ]);

        // Step 7: Fetch filtered leaves from repository
        $leaves = $this->leaveRepository->getFilteredLeaves($filters, $limit, $page);

        // Convert paginator to collection if necessary
        $leaveCollection = $leaves instanceof \Illuminate\Pagination\AbstractPaginator
            ? collect($leaves->items())
            : collect($leaves);

        // Group by leave_group_id
        $grouped = $leaveCollection->groupBy('leave_id_group')->map(function ($group) {
            $first = $group->first();

            // Determine leave date range
            $from = $group->min('date_leave');
            $to   = $group->max('date_leave');

            // Build leaveData array with individual leave details
            $leaveData = $group->sortBy('id')->map(function ($leave) {
                return [
                    'id'           => $leave->id,
                    'date_leave'   => $leave->date_leave,
                    'total_days'   => $leave->total_days,
                    'is_half_day'  => $leave->is_half_day,
                    'is_with_pay'  => $leave->is_with_pay,
                    'status'       => $leave->status,
                ];
            })->values()->toArray();

            return [
                'leave_id_group' => $first->leave_id_group,
                'date_filed'     => $first->date_filed,
                'employee_id'    => $first->employee_id,
                'leave_date'     => $from === $to ? $from : "$from to $to",
                'reason'         => $first->reason ?? null,
                'remarks'        => $first->remarks ?? null,
                'leaveData'      => $leaveData,
            ];
        })->values();

        // If paginated, include pagination metadata
        if ($leaves instanceof \Illuminate\Pagination\AbstractPaginator) {
            return [
                'data' => $grouped,
                'pagination' => [
                    'current_page' => $leaves->currentPage(),
                    'last_page' => $leaves->lastPage(),
                    'per_page' => $leaves->perPage(),
                    'total' => $leaves->total(),
                ],
            ];
        }

        // Otherwise just return grouped data
        return response()->json([
            'success' => true,
            'data' => $grouped,
        ]);
    }

    /**
     * Find a leave entry by its ID.
     * @param int $id
     * @return Leave|null
     */
    public function findLeaveEntryById(int $id): ?Leave
    {
        return $this->leaveRepository->findLeaveById($id);
    }

    /**
     * Create a new leave entry
     *
     * @param array $data
     * @return Leave
     */    public function createLeaveEntry(array $data)
    {
        try {
           $validator = Validator::make($data, [
                'employee_id'   => 'required|string',
                'leave_type_id' => 'required|integer|exists:leave_types,id',
                'date_filed'    => 'required|date_format:Y-m-d',
                'date_leave'    => 'required|array',
                'date_leave.*'  => 'date_format:Y-m-d',
                'is_half_day'   => 'nullable|boolean',
                'reason'        => 'nullable|string',
                'remarks'       => 'nullable|string',
                'broken_date'   => 'required|boolean'
            ]);
            if ($validator->fails()) {
                throw new InvalidArgumentException($validator->errors()->first());
            }
            // Normalize employee IDs and leave dates using helper
            // $employeeIds = DateHelper::normalizeToArray($data['employee_id'] ?? []);
            $rawDates = DateHelper::normalizeToArray($data['date_leave'] ?? []);
            $dates = DateHelper::parseAndFormatDates($rawDates);
            if (empty($dates)) {
                throw new InvalidArgumentException('date_leave must contain at least one date');
            }
            $expandedDates = DateHelper::expandedDates($dates, ($data['broken_date'] ?? true));
            
            $lastCreated = null;
            $leaveIdGroup = $data["leave_id_group"] ?? uniqid('leave');
            $newLeaveData = []; // Initialize for update mode
            $skippedDates = []; // Track dates with no schedule
            
            // First, count how many dates actually have schedules
            $validDatesCount = 0;
            foreach ($expandedDates as $checkDate) {
                $scheduleCheck = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($data['employee_id'], $checkDate);
                if (!empty($scheduleCheck)) {
                    $validDatesCount++;
                }
            }
            
            // Check leave balance and determine distribution across leave types
            $totalLeaveDays = $validDatesCount; // Use valid dates count instead of all expanded dates
            echo "Total Leave Days: " . $totalLeaveDays . "\n";
            \Log::info("Schedule validation:", [
                'total_expanded_dates' => count($expandedDates),
                'dates_with_schedule' => $validDatesCount
            ]);
            
            // Create leave entry for each date - simply skip dates without schedules
            foreach ($expandedDates as $lDate) {
                // Check if employee has a schedule for this date
                $scheduleExists = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($data['employee_id'], $lDate);
                // Skip this date if no schedule exists
                if (empty($scheduleExists)) {
                    $skippedDates[] = $lDate;
                    \Log::warning("No schedule found for employee {$data['employee_id']} on {$lDate}, skipping.");
                    continue;
                }
                
                // We have a valid schedule, prepare leave data
                $totalHours = ($data['is_half_day'] ?? false) ? ($scheduleExists->shift->min_work_hours / 2) : $scheduleExists->shift->min_work_hours;
                $leaveData = $data;
                $leaveData['leave_id_group'] = $leaveIdGroup;
                $leaveData['date_leave'] = $scheduleExists->schedule_date;
                $leaveData['status'] = 'pending';
                $leaveData['leave_type_id'] = $data['leave_type_id'];
                $leaveData['total_days'] = ($data['is_half_day'] ?? false) ? 0.5 : 1;
                $leaveData['total_hours'] = $totalHours;
                // $leaveData['is_with_pay'] = $data['is_with_pay'] ?? true;
            
                // Create or update leave entry
                if (!isset($data["leave_id_group"])) {
                    // CREATE mode: creating new leave entries
                    $created = $this->leaveRepository->createLeaveEntry($leaveData);
                    
                    $this->auditTrailService->log(
                        'created',
                        'leave',
                        "Created new leave for employee ID: {$data['employee_id']} on {$scheduleExists->schedule_date}",
                        null,
                        $created->toArray() ?? []
                    );
                    
                    $lastCreated = $created;
                } else {
                    // UPDATE mode: collect all dates for batch update
                    $newLeaveData[] = $leaveData;
                }
            }
            
            // If in UPDATE mode, perform batch update after collecting all dates
            if (isset($data["leave_id_group"]) && !empty($newLeaveData)) {
                $created = $this->leaveRepository->updateLeaveEntry($leaveIdGroup, $newLeaveData);
                $lastCreated = $created;
            }

            // Build response
            $response = [
                'data' => $lastCreated,
                'message' => 'Leave entries processed successfully.'
            ];

            if (!empty($skippedDates)) {
                $response['skipped_dates'] = $skippedDates;
                $response['message'] .= ' Some dates were skipped due to missing schedule: ' . implode(', ', $skippedDates);
            }

            return $response;


            
        } catch (\Exception $e) {
            \Log::error('Error creating/updating leave entry:', [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Update an existing leave entry
     * @param int $id
     * @param array $data
     * @return Leave|null
     * @throws InvalidArgumentException
     */

    public function updateLeaveEntry(string $id, array $data)
    {
        // echo "Updating leave entry with group ID: {$id}\n"; // Debug log
        $leaveEntry = $this->leaveRepository->getLeavesByGroupId($id);
        if (!$leaveEntry) {
            throw new InvalidArgumentException('Leave entry not found');
        }
        if($leaveEntry->status === 'approved') {
            throw new InvalidArgumentException('Cannot update leave entry with status approved');
        }

        $validator = Validator::make($data, [
            'leave_type_id' => 'nullable|integer|exists:leave_types,id',
            'date_leave'    => 'nullable|array',
            'date_leave.*'  => 'date_format:Y-m-d',
            'reason'        => 'nullable|string',
            'remarks'       => 'nullable|string',
            'broken_date'   => 'required|boolean'
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }


        $validatedData = $validator->validated();
        $validatedData['employee_id'] = $leaveEntry->employee_id;
        $validatedData['date_filed'] = $leaveEntry->date_filed;
        $validatedData['leave_id_group'] = $leaveEntry->leave_id_group;
        $oldValues = $leaveEntry->toArray();

        $leaveEntry = $this->createLeaveEntry($validatedData);
        // echo json_encode($leaveEntry);
        // Log the update in audit trails
        $this->auditTrailService->log(
            'updated',
            'leave',
            "Updated leave entry ID: {$id}",
            $oldValues,
            null
        );

        return $leaveEntry;
    }

    /**
     * Delete a leave entry by its ID.
     * @param int $id
     * @return bool
     * @throws InvalidArgumentException
     */
    public function deleteLeaveEntry(int $id): bool
    {
        $leaveEntry = $this->leaveRepository->findLeaveById($id);
        if (!$leaveEntry) {
            throw new InvalidArgumentException('Leave entry not found');
        }
        // if ($leaveEntry->status === 'approved') {
        //     throw new InvalidArgumentException('Cannot delete leave entry with status approved');
        // }
        $leaveEntry->status = 'void';
        $leaveEntry->save();
        $oldValues = $leaveEntry->toArray();
        if ($leaveEntry->status === 'approved') {
            // return leaves to balance
           $this->leaveReturnService->returnLeaveForVoidedLeaves($leaveEntry->toArray());
            //remove in time entries
           $this->timeEntriesRepository->removeLeaveFromTimeEntries($leaveEntry->id);
        }
        $deleted = $this->leaveRepository->deleteLeaveEntry($id);
        
        if ($deleted) {
            // Log the deletion in audit trails
            $this->auditTrailService->log(
                'deleted',
                'leave',
                "Deleted leave entry ID: {$id}",
                $oldValues,
                null
            );
        }

        return $deleted;
    }

    // approval function (supports array of leave entries with individual settings)
    public function approvalLeave(array $data): array
    {
        $leaveEntries = $data['data'] ?? [];

        $validator = Validator::make(
            ['data' => $leaveEntries],
            [
                'data' => 'required|array|min:1',
                'data.*.id' => 'required|integer|exists:leaves,id',
                'data.*.is_with_pay' => 'nullable|boolean',
                'data.*.leave_type_id' => 'nullable|integer|exists:leave_types,id',
                'data.*.status' => 'required|in:approved,disapproved',
            ]
        );
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $updated = \DB::transaction(function () use ($leaveEntries, $data) {
            $updatedIds = [];
            
            foreach ($leaveEntries as $entry) {
                // Get the leave entry by ID
                $leaveEntry = $this->leaveRepository->findLeaveById($entry['id']);
                
                if (!$leaveEntry) {
                    throw new InvalidArgumentException("Leave entry not found for ID: {$entry['id']}");
                }

                $old = $leaveEntry->toArray();
                
                // Update status and other fields individually
                $leaveEntry->status = $entry['status'];
                
                if (isset($entry['leave_type_id'])) {
                    $leaveEntry->leave_type_id = $leaveEntry->leave_type_id;
                }
                
                if (isset($entry['is_with_pay'])) {
                    $leaveEntry->is_with_pay = $entry['is_with_pay'];
                }
                
                if (isset($entry['remarks'])) {
                    $leaveEntry->remarks = $entry['remarks'];
                }
                
                $leaveEntry->save();

                // If approved, process leave management and time entries
                if ($entry['status'] === 'approved') {
                    if($leaveEntry->is_with_pay) {
                         // Create leave management entry
                        $leaveManagementData = [
                            'employee_id' => $leaveEntry->employee_id,
                            'leave_type_id' => $entry['leave_type_id'],
                            'operator' => "-",
                            'no_of_leaves' => $leaveEntry->total_days,
                            'date_managed' => $leaveEntry->date_leave,
                            'remarks' => 'from filing leave ID: ' . $leaveEntry->id,
                        ];
                        $this->leaveManagementRepository->createLeaveManagementEntry($leaveManagementData);
                    }

                    // Update leave_id in time_entries
                    $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn(
                        $leaveEntry->employee_id, 
                        $leaveEntry->date_leave
                    );
                    
                    if (!$schedule) {
                        \Log::warning("Schedule not found for employee {$leaveEntry->employee_id} on {$leaveEntry->date_leave}");
                        continue;
                    }

                    $timeEntryData = [
                        'employee_id' => $leaveEntry->employee_id,
                        'schedule_id' => $schedule->id,
                        "leave_id" => $leaveEntry->id,
                        "biometric_id" => $this->biometricRepository->getBiometricIdByEmployeeId($leaveEntry->employee_id),
                        'created_by' => $data['updated_by'] ?? 'admin',
                        'updated_by' => $data['updated_by'] ?? 'admin',
                    ];
                    $this->timeEntriesRepository->createTimeEntry($timeEntryData);
                }

                // Log audit trail
                $this->auditTrailService->log(
                    'updated', 
                    'leave', 
                    "Leave ID {$leaveEntry->id} {$entry['status']}", 
                    $old, 
                    $leaveEntry->toArray()
                );
                
                $updatedIds[] = $leaveEntry->id;
            }
            
            return $updatedIds;
        });

        return $updated;
    }

}