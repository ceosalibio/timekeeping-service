<?php
namespace App\Repositories;
use App\Models\TimeEntries;
use App\Models\CompensatoryTimeOff;
use App\Models\OfficialBusiness;
use App\Models\Leave;
use App\Models\User;
use App\Models\DtrCorrection;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use App\Helpers\QueryHelper;
use Carbon\Carbon;
use App\Models\Schedule;
use App\Models\Holiday;

class TimeEntriesRepository extends ScheduleRepository
{

    /**
     * Get filtered and paginated time entries.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredTimeEntries(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = TimeEntries::query()->with(['schedule.shift', 'employee', 'holiday','workSuspension']);
        
        // Remove all datetime casting to use our custom accessors
        $query->withCasts([
            'time_in' => 'string',
            'time_out' => 'string',
            'break_in' => 'string',
            'break_out' => 'string',
        ]);

        $fields = [
            'employee_id' => 'string',
            'biometric_id' => 'string',
            'time_in' => 'datetime',
            'time_out' => 'datetime',
            'break_in' => 'time',
            'break_out' => 'time',
            'total_hours' => 'number',
            'remarks' => 'string',
            'status' => 'string',
            'schedule.schedule_date' => 'date',
        ];

        QueryHelper::applyFilters($query, $filters, $fields);

        if (!empty($filters['schedule_date'])) {
            \Log::info("Filtering by schedule_date: " . $filters['schedule_date']);
            
            try {
                $formattedDate = date('Y-m-d', strtotime($filters['schedule_date']));
                $query->whereHas('schedule', function ($q) use ($formattedDate) {
                    $q->whereDate('schedule_date', $formattedDate);
                });
            } catch (\Exception $e) {
                \Log::error("Error filtering by schedule_date: " . $e->getMessage());
            }
        }

         // Shift filter through schedule relationship

        if (!empty($filters['shift_id'])) {
            $query->whereHas('schedule', function ($q) use ($filters) {
                $q->where('shift_id', $filters['shift_id']);
            });
        }

        // Remote and Traverse filters through shift relationship
        if (isset($filters['is_remote'])) {
            $isRemote = filter_var($filters['is_remote'], FILTER_VALIDATE_BOOLEAN);
            $query->whereHas('schedule.shift', function ($q) use ($isRemote) {
                $q->where('is_remote', $isRemote);
            });
        }

        if (isset($filters['is_traverse'])) {
            $isTraverse = filter_var($filters['is_traverse'], FILTER_VALIDATE_BOOLEAN);
            $query->whereHas('schedule.shift', function ($q) use ($isTraverse) {
                $q->where('is_traverse', $isTraverse);
            });
        }

      
        // Debug logging
        \Log::info('Time entries query:', [
            'filters' => $filters,
            'time_in_date' => !empty($filters['time_in']) ? explode(' ', trim(preg_replace('/\s+/', ' ', $filters['time_in'])))[0] : null,
            'time_out_date' => !empty($filters['time_out']) ? explode(' ', trim(preg_replace('/\s+/', ' ', $filters['time_out'])))[0] : null,
            'sql' => $query->toSql(),
            'bindings' => $query->getBindings()
        ]);

         $query->orderBy('time_in', 'desc');
        if($perPage){
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }

    /**
     * Find a time entry by its ID.
     *
     * @param int $id
     * @return TimeEntries|null
     */
    public function findTimeEntryById(int $id): ?TimeEntries
    {
        return TimeEntries::with(['schedule.shift', 'employee'])
            ->withCasts([
                'time_in' => 'string',
                'time_out' => 'string',
                'break_in' => 'string',
                'break_out' => 'string',
            ])
            ->find($id);
    }   
    /**
     * Create a new time entry.
     *
     * @param array $data
     * @return TimeEntries
     */
    /**
     * Create a new time entry or update if exists
     *
     * @param array $data
     * @return TimeEntries
     */
    public function createTimeEntry(array $data): TimeEntries
    {
        // echo json_encode($data);
        // Ensure total_hours has a default value of 0 if not set
        if (!isset($data['total_hours'])) {
            $data['total_hours'] = 0;
        }
        
        // Ensure total_days has a default value of 0 if not set
        if (!isset($data['total_days'])) {
            $data['total_days'] = 0;
        }

        // Check if a record already exists for this date and employee
        $existingEntry = TimeEntries::where('schedule_id', $data['schedule_id'])
            ->where('employee_id', $data['employee_id'])
            ->first();
      

        if ($existingEntry) {
            // Update the existing record
            $existingEntry->update($data);
            \Log::info('Updated existing time entry', ['id' => $existingEntry->id]);
            
            // If we have both time_in and time_out, calculate total hours
            if ($existingEntry->time_in && $existingEntry->time_out) {
                $this->updateTotalHoursAndDays($existingEntry->id);
                
                // Reload the model after calculation
                $existingEntry = $existingEntry->fresh();
            } else {
                // This is a problematic entry (missing time_in or time_out)
                // Make sure total_hours and total_days are set to 0
                $existingEntry->update([
                    'total_hours' => 0,
                    'total_days' => 0
                ]);
                $existingEntry = $existingEntry->fresh();
            }
            
            // Always determine and update status
            $this->determineAndUpdateStatus($existingEntry);
            return $existingEntry->fresh(); // Return the refreshed model
        } else {
            // Create a new record
       
            $timeEntry = TimeEntries::create($data);
            \Log::info('Created new time entry', ['id' => $timeEntry->id]);
            
            // If we have both time_in and time_out, calculate total hours
            if ($timeEntry->time_in && $timeEntry->time_out) {
                $this->updateTotalHoursAndDays($timeEntry->id);
                
                // Reload the model after calculation
                $timeEntry = $timeEntry->fresh();
            } else {
                // This is a problematic entry (missing time_in or time_out)
                // Make sure total_hours and total_days are set to 0
                $timeEntry->update([
                    'total_hours' => 0,
                    'total_days' => 0
                ]);
                $timeEntry = $timeEntry->fresh();
            }
            
            // Always determine and update status
            $this->determineAndUpdateStatus($timeEntry);
            
            return $timeEntry;
        }
    }
    
    /**
     * Find if a time entry exists for a specific biometric ID and date
     *
     * @param string $biometricId The biometric ID to look up
     * @param string $date The date to check in Y-m-d format
     * @return TimeEntries|null The time entry if found, otherwise null
     */
    public function findByBiometricAndDate(string $biometricId, string $date): ?TimeEntries
    {
        return TimeEntries::where('biometric_id', $biometricId)
            ->whereHas('schedule', function($query) use ($date) {
                $query->whereDate('schedule_date', $date);
            })
            ->first();
    }
    
    /**
     * Find existing time entries for multiple biometric ID and date combinations
     *
     * @param array $keys Array of keys in format 'biometricId-date'
     * @return array Collection of existing time entries with biometric_id and entry_date
     */
    public function findExistingBiometricDates(array $keys): array
    {
        if (empty($keys)) {
            return [];
        }
        
        $result = [];
        foreach ($keys as $key) {
            list($biometricId, $date) = explode('-', $key);
            
            $entries = DB::table('time_entries as te')
                ->join('schedules as s', 's.id', '=', 'te.schedule_id')
                ->where('te.biometric_id', $biometricId)
                ->whereDate('s.schedule_date', $date)
                ->select('te.biometric_id', DB::raw("DATE(s.schedule_date) as entry_date"))
                ->get();
                
            foreach ($entries as $entry) {
                $result[] = $entry;
            }
        }
        
        return $result;
    }
    
    /**
     * Update an existing time entry
     *
     * @param int $id The ID of the time entry to update
     * @param array $data The data to update
     * @return TimeEntries|null The updated time entry or null if not found
     */
    // public function updateTimeEntry(int $id, array $data): ?TimeEntries
    // {
    //     $timeEntry = TimeEntries::find($id);
        
    //     if ($timeEntry) {
    //         $timeEntry->update($data);
    //         \Log::info('Updated time entry from repository', ['id' => $id]);
    //         return $timeEntry->fresh();
    //     }
        
    //     return null;
    // }
    
    /**
     * Create or update multiple time entries efficiently
     *
     * @param array $entries Array of time entry data
     * @return int Number of entries processed
     */
    public function bulkCreateTimeEntries(array $entries): int
    {
        if (empty($entries)) {
            return 0;
        }
        
        $processed = 0;
        $chunkSize = 500; // Smaller chunk size for more complex records
        
        // Process in chunks to avoid memory issues
        foreach (array_chunk($entries, $chunkSize) as $chunk) {
            // Process each entry in the chunk
            foreach ($chunk as $data) {
                try {
                    // Process time fields to ensure proper format
                    $processedData = $this->processTimeFields($data);
                    
                    // Use updateOrCreate for upsert functionality
                    TimeEntries::updateOrCreate(
                        [
                            'employee_id' => $processedData['employee_id'],
                            'schedule_id' => $processedData['schedule_id']
                        ],
                        $processedData
                    );
                    
                    $processed++;
                } catch (\Exception $e) {
                    \Log::error("Error creating time entry: " . $e->getMessage(), [
                        'data' => $data
                    ]);
                    // Continue processing other entries
                }
            }
        }
        
        return $processed;
    }
    /**
     * Update an existing time entry.
     *
     * @param int $id
     * @param array $data
     * @return TimeEntries|null
     */
    public function updateTimeEntry(int $id, array $data): ?TimeEntries
    {
        // Process time fields to ensure proper format
        $data = $this->processTimeFields($data);
        
        $timeEntry = $this->findTimeEntryById($id);
        if ($timeEntry) {
            $timeEntry->update($data);
            return $timeEntry;
        }
        return null;
    }
    /**
     * Delete a time entry.
     *
     * @param int $id
     * @return bool
     */
    public function deleteTimeEntry(int $id): bool
    {
        $timeEntry = $this->findTimeEntryById($id);
        if ($timeEntry) {
            return $timeEntry->delete();
        }
        return false;
    }

    /**
     * Process time fields to ensure proper format
     *
     * @param array $data
     * @return array
     */
    public function processTimeFields(array $data): array
    {
        // Handle time_in and time_out as full datetime fields (YYYY-MM-DD HH:MM:SS)
        if (isset($data['time_in']) && $data['time_in']) {
            // Clean up the input and ensure it's in the proper format for storage
            $data['time_in'] = $this->formatDateTimeField($data['time_in'], true);
        }
        
        if (isset($data['time_out']) && $data['time_out']) {
            // Clean up the input and ensure it's in the proper format for storage
            $data['time_out'] = $this->formatDateTimeField($data['time_out'], true);
        }
        
        // Handle break_in and break_out as time-only fields (HH:MM:SS)
        if (isset($data['break_in']) && $data['break_in']) {
            // Format as time-only
            $data['break_in'] = $this->formatDateTimeField($data['break_in'], false);
        }
        
        if (isset($data['break_out']) && $data['break_out']) {
            // Format as time-only
            $data['break_out'] = $this->formatDateTimeField($data['break_out'], false);
        }
        
        return $data;
    }
    
    /**
     * Format a datetime or time field to ensure consistent storage
     * 
     * @param string $value The datetime or time value to format
     * @param bool $includeDate Whether to include the date part (true) or return time-only (false)
     * @return string Formatted datetime or time string
     */
    public function formatDateTimeField(string $value, bool $includeDate = true): string
    {
        // Clean up the input - replace multiple spaces with a single space
        $value = trim(preg_replace('/\s+/', ' ', $value));
        
        try {
            if ($includeDate) {
                return date('Y-m-d H:i:s', strtotime($value));
            } else {
                return date('H:i:s', strtotime($value));
            }
        } catch (\Exception $e) {
            \Log::error("Error formatting datetime value: $value - " . $e->getMessage());
            return $value; // Return original if we can't parse it
        }
    }
    
    /**
     * Apply date filtering to a query builder
     *
     * @param \Illuminate\Database\Eloquent\Builder $query The query builder to modify
     * @param array $filters The filters array containing filter values
     * @param string $field The name of the field to filter on (e.g., 'time_in', 'time_out')
     * @return void
     */
    public function applyDateFilter($query, array $filters, string $field): void
    {
        if (empty($filters[$field])) {
            return;
        }
        
        try {
            // Clean up the input and extract date part
            $value = trim(preg_replace('/\s+/', ' ', $filters[$field]));
            
            // Extract just the date portion for datetime fields
            $dateOnly = explode(' ', $value)[0];
            
            // Log what we're filtering by
            \Log::info("Filtering by $field: $value (date part: $dateOnly)");
            
            // Apply the filter using just the date part (more intuitive for users)
            $query->whereDate($field, $dateOnly);
        } catch (\Exception $e) {
            \Log::error("Error applying date filter for field $field with value {$filters[$field]}: " . $e->getMessage());
        }
    }

    // get time entries by schedule date and employee id
    public function getTimeEntryByScheduleAndEmployee(string $scheduleDate, string $employeeId): ?TimeEntries
    {
        // echo "Getting time entry for employee $employeeId on date $scheduleDate";
        $result = TimeEntries::with(['schedule.shift', 'employee'])
            ->whereHas('schedule', function($q) use ($scheduleDate) {
                $q->where('schedule_date', $scheduleDate);
            })
            ->where('employee_id', $employeeId)
            ->first();

        return $result;
    }

    //  get time entries by month
    public function getTimeEntriesByMonth(string $monthYear, ?string $employeeId = null): Collection
    {
        $query = TimeEntries::with(['schedule.shift', 'employee'])
            ->whereHas('schedule', function($q) use ($monthYear) {
                $q->whereRaw("DATE_FORMAT(schedule_date, '%Y-%m') = ?", [$monthYear]);
            });

        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        return $query->get();
    }

    /**
     * Update work suspension for time entries
     * 
     * @param int $id The work suspension ID
     * @param array $data The work suspension data
     * @return int Number of affected time entries
     */
    public function updateWorkSuspension(int $id, array $data)
    {
        if (!isset($data['date_suspended'])) {
            \Log::error("Cannot update work suspension - missing date_suspended");
            return null;
        }

        \Log::info("Updating work suspension for date: {$data['date_suspended']} with ID: $id");

        // 🔍 Find all time entries for the given date
        $query = TimeEntries::whereHas('schedule', function ($q) use ($data) {
            $q->where('schedule_date', $data['date_suspended']);
        });

        $entries = $query->get();

        if ($entries->isEmpty()) {
            \Log::warning("No time entries found for date {$data['date_suspended']}");
            return collect(); // return empty collection
        }

        // ⚙️ Update each entry depending on is_final
        $isFinal = $data['is_final'] ?? true;

        foreach ($entries as $entry) {
            $entry->work_suspension_id = $isFinal ? $id : null;
            $entry->save();
            $this->determineAndUpdateStatus($entry);
        }

        // ✅ Return the updated models (with relationships)
        return $entries->load('schedule');
    }

    /**
     * Update holiday for time entries
     * 
     * @param int $id The holiday ID
     * @param array $data The holiday data
     */

    public function updateHoliday(int $id, array $data)
    {
        if (!isset($data['holiday_date'])) {
            \Log::error("Cannot update holiday - missing holiday_date");
            return collect();
        }

        $employeeId = $data['employee_id'] ?? null;

        \Log::info("Updating holiday for date: {$data['holiday_date']} with ID: $id");

        // Find time entries for the given date (and optionally employee)
        $query = TimeEntries::whereHas('schedule', function ($q) use ($data) {
            $q->where('schedule_date', $data['holiday_date']);
        });

        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        $entries = $query->get();

        if ($entries->isEmpty()) {
            \Log::warning("No time entries found for employee {$employeeId} on {$data['holiday_date']}");
            return collect();
        }

        // Update each entry
        foreach ($entries as $entry) {
            $entry->holiday_id = $id;
            $entry->save();
            $this->determineAndUpdateStatus($entry);
        }

        return $entries->load('schedule');
    }


    /**
     * Update total hours and days for a time entry
     * 
     * @param int $id The time entry ID to update
     * @return TimeEntries|null The updated time entry or null if not found/applicable
     */
    public function updateTotalHoursAndDays(int $id): ?TimeEntries
    {
        $data = TimeEntries::with(['schedule.shift'])->find($id);
        
        // If no time entry exists, return null
        if (!$data) {
            return null;
        }
        
        // Handle case where there's only time_in but no time_out (problematic entry)
        if ($data->time_in && !$data->time_out) {
            // Set default values for problematic entries
            $data->update([
                'total_hours' => 0,
                'total_days' => 0
            ]);
            
            // Call determineAndUpdateStatus to mark as problematic
            $this->determineAndUpdateStatus($data->fresh());
            
            return $data->fresh();
        }
        
        // Check if time entry exists and has both time_in and time_out
        if ($data->time_in && $data->time_out) {
   
            // Calculate time difference in hours
            $timeIn = \Carbon\Carbon::parse($data->time_in);
            $timeOut = \Carbon\Carbon::parse($data->time_out);
            // If time_out is before time_in, we might have a next-day scenario
            // In such cases, add 24 hours to time_out
            if ($timeOut < $timeIn) {
                $timeOut->addDay();
            }
            // echo "Time In: {$timeIn}, Time Out: {$timeOut}\n";
            // Calculate the time difference - note that timeIn should be first parameter
            // to calculate how much time has passed from timeIn to timeOut
            $totalHours = $timeIn->diffInMinutes($timeOut) / 60; // Convert minutes to hours
            // echo "Calculated total hours (before break deduction): $totalHours\n";
            // Check if should deduct break time
            $deductBreak = true;
            // echo $deductBreak;
            // echo json_encode($data->schedule->shift);
            // If shift has is_no_break = true, don't deduct break time
            if ($data->schedule && $data->schedule->shift && $data->schedule->shift->is_no_break) {
            //    echo "Shift is marked as no-break, skipping break deduction.\n";
                $deductBreak = false;
            }
            
            // Check if employee worked through the break period
            // Only deduct break if they actually worked past the break end time
            if ($deductBreak && $data->schedule && $data->schedule->shift) {
                $shift = $data->schedule->shift;
                
                // Get break times from shift (note: break_in is stored as break_out in DB and vice versa)
                if ($shift->break_in && $shift->break_out) {
                    $scheduleDate = $data->schedule->schedule_date;
                    $breakStart = \Carbon\Carbon::parse($scheduleDate . ' ' . $shift->break_out); // break_out is actually start
                    $breakEnd = \Carbon\Carbon::parse($scheduleDate . ' ' . $shift->break_in);     // break_in is actually end
                    
                    // Don't deduct break if:
                    // 1. Employee left before or during break (time_out <= break_end), OR
                    // 2. Employee arrived at or after break ended (time_in >= break_end)
                    if ($timeOut->lte($breakEnd) || $timeIn->gte($breakEnd)) {
                        $deductBreak = false;
                        // echo "Employee didn't take break (arrived at/after break end or left before/during break), not deducting\n";
                    }
                }
            }
            
            // If break_in and break_out are set, use their duration instead of default 1 hour
            // if ($data->break_in && $data->break_out) {
            //     echo "Using actual break times for deduction.\n";
            //     $breakIn = \Carbon\Carbon::parse($data->break_in);
            //     $breakOut = \Carbon\Carbon::parse($data->break_out);
            //     $breakDuration = $breakOut->diffInMinutes($breakIn) / 60; // Convert to hours
                
            //     // Only deduct if break tracking is enabled
            //     if ($deductBreak && $breakDuration > 0) {
            //         $totalHours -= $breakDuration;
            //     }
            // } 
            // Otherwise, deduct standard 1 hour break if applicable
            if ($deductBreak) {
                // echo "Deducting standard 1 hour for break time.\n";
                $totalHours -= 1; // Subtract 1 hour for break time
            }
            // echo "$deductBreak Total hours after break deduction: $totalHours\n";
            
            // Ensure total hours is not negative
            $totalHours = max(0, $totalHours);
          
            
            // Calculate days (total hours divided by 8)
            $totalDays = $totalHours / 8;
            
            // Update the time entry with calculated values
            $data->update([
                'total_hours' => round($totalHours, 2), // Round to 2 decimal places
                'total_days' => round($totalDays, 2)    // Round to 2 decimal places
            ]);
            // echo "Updated total hours to $totalHours and total days to $totalDays for time entry ID: $id\n";

            // Refresh the model to get updated values
            $updatedEntry = $data->fresh();
            
            // Determine and update status based on attendance patterns
            $this->determineAndUpdateStatus($updatedEntry);

            return $updatedEntry; // Return the updated entry
        }
        
        return null; // Return null if entry not found or no time_in/time_out
    }


    /**
     * Get attendance summary for all employees within a month, including counts of late, undertime, and absences
     * @param string $month The month in Y-m format (e.g. 2025-01)
     * @param string|null $employeeId Optional employee ID to filter results
     * @return Collection List of daily attendance summaries
     */
    public function getAttendanceSummary(string $month, ?string $employeeId = null, ?string $status = null)
    {
        // Parse month to create date range - append -01 to ensure proper parsing
        $monthWithDay = $month . '-01';
        $startDate = Carbon::parse($monthWithDay)->startOfMonth();
        $endDate = Carbon::parse($monthWithDay)->endOfMonth();
        
        \Log::info("Attendance Summary Date Range", [
            'month_param' => $month,
            'month_with_day' => $monthWithDay,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d')
        ]);
        
        // Get all schedules for the month - this will be our base Eloquent Collection
        $scheduleQuery = Schedule::with(['shift', 'timeEntries', 'employee'])
            ->whereBetween('schedule_date', [
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            ]);
            
        // Apply employee filter if provided
        if ($employeeId) {
            $scheduleQuery->where('employee_id', $employeeId);
        }
        
        if ($status) {
            $scheduleQuery->whereHas('timeEntries', function ($q) use ($status) {
                $q->where(function ($sub) use ($status) {
                    // Match exact or slash-separated values
                    $sub->where('status', $status);
                        // ->orWhere('status', 'LIKE', $status . '/%')
                        // ->orWhere('status', 'LIKE', '%/' . $status)
                        // ->orWhere('status', 'LIKE', '%/' . $status . '/%');
                });
            });

            $entries = $scheduleQuery->with([
                'timeEntries' => function ($q) use ($status) {
                    $q->where(function ($sub) use ($status) {
                        $sub->where('status', $status)
                            ->orWhere('status', 'LIKE', $status . '/%')
                            ->orWhere('status', 'LIKE', '%/' . $status)
                            ->orWhere('status', 'LIKE', '%/' . $status . '/%');
                    });
                },
                'employee'
            ])->get();
            
            \Log::info("Filtered Schedules Found", [
                'count' => $entries->count(),
                'schedule_dates' => $entries->pluck('schedule_date')->toArray()
            ]);

            $timeEntries = $entries->map(function ($schedule) {
                $timeEntry = $schedule->timeEntries->first();
                return [
                    'schedule_date' => $schedule->schedule_date,
                    'employee_id' => $schedule->employee_id,
                    'employee_name' => $schedule->employee->employee_name ?? null,
                    'status' => $timeEntry->status ?? null,
                    'time_entries' => $schedule->timeEntries,
                ];
            });

            return $timeEntries->values();
        }
        // Get all schedules as Eloquent Collection
        $schedules = $scheduleQuery->get();
        // Group schedules by date
        $schedulesByDate = $schedules->groupBy(function ($schedule) {
            return Carbon::parse($schedule->schedule_date)->format('Y-m-d');
        });
        // Create a temporary array to hold daily summaries
        $summariesArray = [];
        // Generate dates for the entire month
        $currentDate = $startDate->copy();
        while ($currentDate <= $endDate) {
            $dateString = $currentDate->format('Y-m-d');
            // Default summary for this date
            $dateSummary = [
                'date' => $dateString,
                'day_of_week' => $currentDate->format('l'),
                'schedules_count' => 0,
                'present_count' => 0,
                'not_present_count' => 0,
                'problematic_entry' => 0,
                'late_count' => 0,
                'undertime_count' => 0,
                'overtime_count' => 0,
                'on_leave_count' => 0,
                'cto' => 0,
                'dtr_correction' => 0,
                'pass_slip' => 0,
                'official_business' => 0,
                'travel_order' => 0,
                'holiday' => 0,
                'work_suspension' => false
            ];
            
            // Get schedules for this date
            $daySchedules = $schedulesByDate->get($dateString, collect());
            $dateSummary['schedules_count'] = $daySchedules->count();
            
            // Check if there's a work suspension
            $workSuspension = \App\Models\WorkSuspension::whereDate('date_suspended', $dateString)->first();
            if ($workSuspension && $workSuspension->is_final) {
                $dateSummary['work_suspension'] = true;
                // $dateSummary['suspension_reason'] = $workSuspension->name;
            }
            
            // Process each schedule for this date
            foreach ($daySchedules as $schedule) {
                // Get associated time entries
                foreach ($schedule->timeEntries as  $timeEntry) {
                    if ($timeEntry) {
                        if($timeEntry->time_in || $timeEntry->time_out) {
                            $dateSummary['present_count']++;
                        }
                        // problematic entry
                        if ($this->hasProblematicEntry($timeEntry)) {
                            $dateSummary['problematic_entry']++;
                        }
                        // Check for lateness
                        if ($this->isLate($schedule, $timeEntry)) {
                            $dateSummary['late_count']++;
                        } 
                        // Check for undertime
                        if ($this->isUndertime($schedule, $timeEntry)) {
                            $dateSummary['undertime_count']++;
                        }
                        // Check for overtime
                        if ($this->hasOvertime($timeEntry)) {
                            $dateSummary['overtime_count']++;
                        }
                        // Check for entitled for holiday pay
                        if ($this->hasHoliday($timeEntry)) {
                            $dateSummary['holiday']++;
                        }
                        // Check for leaves
                        if ($timeEntry->leave_id) {
                            $dateSummary['on_leave_count']++;
                        }
                        // Check for cto
                        if ($timeEntry->cto_id) {
                            $dateSummary['cto']++;
                        }
                        // Check for dtr correction
                        if ($timeEntry->dtr_id) {
                            $dateSummary['dtr_correction']++;
                        }
                        // Check for pass slip
                        if ($timeEntry->pass_slip_id) {
                            $dateSummary['pass_slip']++;
                        }
                        // Check for official business
                        if ($timeEntry->official_business_id) {
                            $dateSummary['official_business']++;
                        }
                        // Check for travel order
                        if ($timeEntry->travel_order_id) {
                            $dateSummary['travel_order']++;
                        }
                    }
                }
                // No time entry means not present
                $dateSummary['not_present_count'] = $dateSummary['schedules_count'] - $dateSummary['present_count'];
            }
            
            // Add the summary for this date to our array
            $summariesArray[$dateString] = $dateSummary;
            
            // Move to next day
            $currentDate->addDay();
        }
        
        // Convert the array to an Eloquent Collection
        $result = new Collection();
        foreach ($summariesArray as $date => $summary) {
            $result->put($date, (object)$summary);
        }
        
        return $result;
    }

    /** check employee if problematic time entry
     * when there is time in but no time out or vice versa
     * 
     */
    public function hasProblematicEntry(TimeEntries $timeEntry): bool
    {
        return ($timeEntry->time_in && !$timeEntry->time_out) || (!$timeEntry->time_in && $timeEntry->time_out);
    }
    

    
    /**
     * Check if an employee is late based on schedule and time entry
     * 
     * @param \App\Models\Schedule $schedule The schedule
     * @param \App\Models\TimeEntries $timeEntry The time entry
     * @return bool True if employee is late
     */
    public function isLate(\App\Models\Schedule $schedule, \App\Models\TimeEntries $timeEntry): bool
    {
        if (!$schedule->shift || !$timeEntry->time_in) {
            return false;
        }
        if( $timeEntry->remarks == 'ABS'){
            return false;
        }
        
        // Get the shift's scheduled time in
        $shiftStart = \Carbon\Carbon::parse($schedule->schedule_date . ' ' . $schedule->shift->time_in);
        
        // Get the max time in from the shift (the latest allowed arrival time)
        $maxTimeIn = null;
        if ($schedule->shift->max_time_in) {
            $maxTimeIn = Carbon::parse($schedule->schedule_date . ' ' . $schedule->shift->max_time_in);
        } else {
            // If no max_time_in is defined, default to 15 minute grace period
            $maxTimeIn = $shiftStart->copy()->addMinutes(15);
        }
        
        // Get the actual time the employee clocked in
        $actualTimeIn = Carbon::parse($timeEntry->time_in);
        
        // Employee is late if they arrived after the max time in
        return $actualTimeIn->greaterThan($maxTimeIn);
    }
    
    /**
     * Check if an employee left work early (undertime)
     * 
     * @param \App\Models\Schedule $schedule The schedule
     * @param \App\Models\TimeEntries $timeEntry The time entry
     * @return bool True if employee left early
     */
    public function isUndertime(\App\Models\Schedule $schedule, \App\Models\TimeEntries $timeEntry): bool
    {
        if (!$schedule->shift || !$timeEntry->time_out) {
            return false;
        }
        if( $timeEntry->remarks == 'ABS'){
            return false;
        }
        $totalHours = $timeEntry->total_hours ?? 0;
        $minWorkHours = $schedule->shift->min_work_hours ?? null;
        $onLeave = $timeEntry->on_leave ?? false;
        $workSuspension = $timeEntry->work_suspension_id ?? false;
        $timeOutExceed = $schedule->shift->time_out_exceed ?? null;
        // echo "Total Hours: $totalHours, Min Work Hours: $minWorkHours, On Leave: " . ($onLeave ? 'Yes' : 'No') . ", Work Suspension: " . ($workSuspension ? 'Yes' : 'No') . "\n";   
        // Only undertime if total hours is less than min work hours and not on leave or work suspension
        if (isset($minWorkHours) && $totalHours < $minWorkHours && !$onLeave && !$workSuspension) {
           if(Carbon::parse($timeEntry->time_out) < Carbon::parse($schedule->schedule_date . ' ' . $schedule->shift->time_out)){
                // echo "Employee left before scheduled time out.\n";
                return true;
           }
        }
        return false;
    }
    
    /**
     * Check if an employee worked overtime
     * 
     * @param \App\Models\TimeEntries $timeEntry The time entry
     * @return bool True if employee worked overtime
     */
    public function hasOvertime(TimeEntries $timeEntry): bool
    {
        // Most companies consider overtime as working more than 8 hours
        return $timeEntry->overtime_id ? true : false;
    }

    /**
     * Check if an employee is entitled for holiday pay
     */
    public function hasHoliday(TimeEntries $timeEntry): bool
    {
        // Most companies consider overtime as working more than 8 hours
        if($timeEntry->holiday_id){
            // echo json_encode($timeEntry->id);
        }
        return $timeEntry->holiday_id ? true : false;
    }

    /**
     * Determine and update status for a time entry based on attendance patterns
     *
     * @param TimeEntries $timeEntry The time entry to update
     * @return void
     */
    public function determineAndUpdateStatus(TimeEntries $timeEntry): void
    {
        // Get the schedule for this time entry
        $scheduleQuery = Schedule::with(['shift', 'timeEntries', 'employee'])
            ->where('id', $timeEntry->schedule_id)
            ->where('employee_id', $timeEntry->employee_id);
        $schedule = $scheduleQuery->first();
        
        if (!$schedule) {
            \Log::error("Cannot determine status - schedule not found for time entry ID: {$timeEntry->id}");
            return;
        }
        
        // Initialize status array to collect all applicable statuses
        $status = "";
        $remarks = [];
        $ob = null;
        // if there is ob
        if ($timeEntry->official_business_id) {
            $ob = OfficialBusiness::find($timeEntry->official_business_id);
        }
        // echo "this is status: " . $timeEntry->status;
        // Check for work suspension (highest priority)
        if ($timeEntry->work_suspension_id) {
            $status = 'WS';
            $remarks[] = 'WS';
        }
        
        // Check for work from home
        if ($schedule && $schedule->shift && $schedule->shift->is_remote) {
            $remarks[] = 'WFH';
        }
        
      

        // check with time in and time out but no schedule (no schedule assigned)
        if ($timeEntry->time_in && $timeEntry->time_out && !$schedule) {
            $status = 'N'; // No Schedule
        }
        if( $timeEntry->status == 'N'){
            $status = 'N';
        }
        
        // If no time_in and no time_out, mark as absent
        if (!$timeEntry->time_in && !$timeEntry->time_out && $timeEntry->dtr_id) {
            $remarks[] = 'ABS';
        }
        
        // Check if employee is late
        if ($this->isLate($schedule, $timeEntry) && !$timeEntry->cto_id && !$timeEntry->leave_id) {
           if(!$ob || ($ob && $ob->personal)){
                $status = 'U';
                $remarks[] = 'LT';
           }
            
        }
        
        // Check for undertime
        if ($this->isUndertime($schedule, $timeEntry) && !$timeEntry->cto_id && !$timeEntry->leave_id) {
           if(!$ob || ($ob && $ob->personal)){
                $status = 'U';
                $remarks[] = 'UT';
           }
        }

        // check if cto
        if ($timeEntry->cto_id) {
            // $status = 'CS';
            $cto = CompensatoryTimeOff::find($timeEntry->cto_id);
            if((float)$cto->total_hours > $timeEntry->total_hours){
                $status = 'U';
                $remarks[] = 'LT/UT';
            }
            $remarks[] = 'CTO';
        }

        //  Check if dtr correction
        if ($timeEntry->dtr_id) {
            $status = 'R';
        }

        // Check for official business
        if ($timeEntry->official_business_id || $timeEntry->pass_slip_id) {
            $remarks[] = 'OB';
        }

        // Check for travel order
        if ($timeEntry->travel_order_id) {
            $remarks[] = 'TO';
        }
        // Check for holiday
        if ($this->hasHoliday($timeEntry)) {
            $status = 'H';
            $remarks[] = 'H';
        }
        // training
        if ($timeEntry->training_id) {
            $remarks[] = 'TR';
        }
        // On leave
        if ($timeEntry->leave_id) {
            $leave = Leave::find($timeEntry->leave_id);
            // if half day leave and total hours greater than leave total hours, mark as late
            if($leave->is_half_day && (float)$timeEntry->total_hours < $leave->total_hours){
            $remarks[] = 'LT/UT';
            }
            $status = 'L';
        }
          // Check for problematic entries (missing time in or time out) AND both work_suspension_id and leave_id are null
        // if ($timeEntry->travel_order_id) { // subject for confirmation (if no travel order id)
            if ((!$timeEntry->time_in || !$timeEntry->time_out) &&
                is_null($timeEntry->work_suspension_id) && is_null($timeEntry->leave_id) && is_null($timeEntry->dtr_id)
            ) {
                $status = 'P';
            }
        // }else{
        //     $status[] = 'C';
        // }
        
        // If no status codes applied and there's both time_in and time_out, mark as Present/Complete
        if (empty($status) && $timeEntry->time_in && $timeEntry->time_out) {
            $status = 'C';
        }
        
    // Remove duplicate status codes (e.g., U/U -> U)
        // $uniqueStatus = array_unique($status);
        // $finalStatus = !empty($uniqueStatus) ? implode('/', $uniqueStatus) : 'C';
        $finalStatus = !$status ? 'C' : $status;
        $finalRemarks = !empty($remarks) ? implode('/', $remarks) : null;
        // For problematic entries (missing time_in or time_out), ensure total_hours and total_days are set to 0
        $updateData = [
            
            // 'status' => $finalStatus,
            'status' => $timeEntry->travel_order_id ? 'C' : $finalStatus,
            'remarks' => $finalRemarks
        ];
        
            if ($timeEntry->total_hours === null || 
                ($this->hasProblematicEntry($timeEntry) && $timeEntry->total_hours !== 0)) {
                $updateData['total_hours'] = 0;
                $updateData['total_days'] = 0;
                
                \Log::info("Setting total_hours to 0 for problematic entry", [
                    'id' => $timeEntry->id,
                    'has_time_in' => $timeEntry->time_in ? 'yes' : 'no',
                    'has_time_out' => $timeEntry->time_out ? 'yes' : 'no'
                ]);
            }
        
        
        $timeEntry->update($updateData);
        
        \Log::info("Updated time entry status", [
            'id' => $timeEntry->id,
            'date' => $schedule->schedule_date,
            'status' => $finalStatus,
            'employee_id' => $timeEntry->employee_id,
            'total_hours' => $timeEntry->total_hours ?? 0
        ]);
   
    }


    //*****************for reporting */
    public function generateTardinessReport(array $filters ,int $perPage = 10, int $page = 1)
    {
        $query = TimeEntries::with(['schedule.shift', 'employee'])
            ->where(function($q) {
                $q->where('remarks', 'like', '%LT%'); // Undertime or Late
            });

        // Apply date range filter
        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->whereHas('schedule', function($q) use ($filters) {
                $q->whereBetween('schedule_date', [$filters['date_from'], $filters['date_to']]);
            });
        }

        // Apply employee filter
        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }
        if(!empty($filters['employee_name'])){
            $query->whereHas('employee', function($q) use ($filters) {
                $q->where('employee_name', 'like', '%' . $filters['employee_name'] . '%');
            });
        }   

        return $query->orderBy('id', 'asc')->get();
        
    }

    public function generateUndertimeReport(array $filters ,int $perPage = 10, int $page = 1)
    {
        $query = TimeEntries::with(['schedule.shift', 'employee'])
            ->where(function($q) {
                $q->where('remarks', 'like', '%UT%'); // Undertime
            });

        // Apply date range filter
        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->whereHas('schedule', function($q) use ($filters) {
                $q->whereBetween('schedule_date', [$filters['date_from'], $filters['date_to']]);
            });
        }

        // Apply employee filter
        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }
        if(!empty($filters['employee_name'])){
            $query->whereHas('employee', function($q) use ($filters) {
                $q->where('employee_name', 'like', '%' . $filters['employee_name'] . '%');
            });
        }   

        return $query->orderBy('id', 'asc')->get();
        
    }

    // generate online attendance (WFH) report
    public function generateOnlineAttendanceReport(array $filters, int $perPage = 10, int $page = 1)
    {
        $query = TimeEntries::with(['schedule.shift', 'employee'])
            ->where(function($q) {
                $q->where('remarks', 'like', '%WFH%'); // Work From Home
            });

        // Apply date range filter
        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->whereHas('schedule', function($q) use ($filters) {
                $q->whereBetween('schedule_date', [$filters['date_from'], $filters['date_to']]);
            });
        }

        // Apply employee filter
        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }
        if(!empty($filters['employee_name'])){
            $query->whereHas('employee', function($q) use ($filters) {
                $q->where('employee_name', 'like', '%' . $filters['employee_name'] . '%');
            });
        }   

        return $query->orderBy('id', 'asc')->get();
    }

    // generate problematic time-in report
    public function generateIssueTrackerReport(array $filters, int $perPage = 10, int $page = 1)
    {
        $query = TimeEntries::with(['schedule.shift', 'employee'])
            ->where(function($q) {
                $q->where('status', 'like', '%P%'); // Problematic entries
                $q->whereNull('cto_id');
            });

        // Apply date range filter
        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->whereHas('schedule', function($q) use ($filters) {
                $q->whereBetween('schedule_date', [$filters['date_from'], $filters['date_to']]);
            });
        }

        // Apply employee filter
        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }
        if(!empty($filters['employee_name'])){
            $query->whereHas('employee', function($q) use ($filters) {
                $q->where('employee_name', 'like', '%' . $filters['employee_name'] . '%');
            });
        }   

        return $query->orderBy('id', 'asc')->get();
    }

    // generate dtr correction report
    public function generateDtrCorrectionReport(array $filters ,int $perPage = 10, int $page = 1)
    {
        $query = TimeEntries::with(['schedule.shift', 'employee', 'dtrCorrection'])
            ->whereNotNull('dtr_id');
             $query->whereHas('dtrCorrection', function($q) use ($filters) {
                $q->where('status', 'approved');
            });
        // Apply date range filter
        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->whereHas('schedule', function($q) use ($filters) {
                $q->whereBetween('schedule_date', [$filters['date_from'], $filters['date_to']]);
            });
        }
        // Apply employee filter
        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }
        if(!empty($filters['employee_name'])){
            $query->whereHas('employee', function($q) use ($filters) {
                $q->where('employee_name', 'like', '%' . $filters['employee_name'] . '%');
            });
        }
        return $query->orderBy('id', 'asc')->get();
    }



    
    // generate absence report
    // Generate Absences Report (grouped by employee per month)
    public function generateAbsencesReport(array $filters, int $perPage = 10, int $page = 1)
    {
        $query = TimeEntries::with(['schedule.shift', 'employee'])
            ->where(function($q) {
                $q->where('remarks', 'like', '%ABS%'); // Absence
            });

        // Apply date range filter
        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->whereHas('schedule', function($q) use ($filters) {
                $q->whereBetween('schedule_date', [$filters['date_from'], $filters['date_to']]);
            });
        }

        // Apply employee filters
        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (!empty($filters['employee_name'])) {
            $query->whereHas('employee', function($q) use ($filters) {
                $q->where('employee_name', 'like', '%' . $filters['employee_name'] . '%');
            });
        }

        // Retrieve and group results by employee and month
        $grouped = $query->get()
            ->groupBy(function($item) {
                return $item->employee_id . '-' . \Carbon\Carbon::parse($item->schedule->schedule_date)->format('Y-m');
            })
            ->map(function($group) {
                $employee = $group->first()->employee;
                $dates = $group->pluck('schedule.schedule_date')->unique()->values();

                $monthYear = \Carbon\Carbon::parse($dates->first())->format('F Y');
                $month = \Carbon\Carbon::parse($dates->first())->format('m');
                $year = \Carbon\Carbon::parse($dates->first())->format('Y');

                return [
                    'employee_id' => $employee->employee_id,
                    'employee_name' => $employee->employee_name,
                    'month' => $month,
                    'year' => $year,
                    'month_year' => $monthYear,
                    'total_absences' => $group->count(),
                    'frequency' => $group->count(), // This is your frequency per month
                    'dates_absent' => $dates,
                ];
            })
            ->values();

        // Step 4: Apply frequency operator filter (if provided)
        if (!empty($filters['frequency']) && !empty($filters['frequency_operator'])) {
            $operatorMap = [
                'less_than'     => '<',
                'greater_than'  => '>',
                'equal'         => '=',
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

        // Optional pagination
        $paged = $grouped->forPage($page, $perPage)->values();

        return [
            'success' => true,
            'data' => $paged,
            'meta' => [
                'total' => $grouped->count(),
                'page' => $page,
                'per_page' => $perPage,
            ],
        ];
    }


    // generate perfect attendace
    public function generatePerfectAttendanceReport(array $filters, int $perPage = 10, int $page = 1)
    {
        // Determine date range
        if (!empty($filters['month']) && !empty($filters['year'])) {
            $startDate = Carbon::createFromDate($filters['year'], $filters['month'], 1)->startOfMonth();
            $endDate = Carbon::createFromDate($filters['year'], $filters['month'], 1)->endOfMonth();
        } elseif (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $startDate = Carbon::parse($filters['date_from']);
            $endDate = Carbon::parse($filters['date_to']);
        } else {
            // Default: current month
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfMonth();
        }

        // Step 1: Get all employees
        $employees = User::query();

        if (!empty($filters['employee_id'])) {
            $employees->where('employee_id', $filters['employee_id']);
        }

        if (!empty($filters['employee_name'])) {
            $employees->where('employee_name', 'like', '%' . $filters['employee_name'] . '%');
        }

        $employees = $employees->get();

        // Step 2: Collect employees with absences/tardiness/undertime
        $nonPerfect = TimeEntries::with('employee', 'schedule')
            ->whereHas('schedule', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('schedule_date', [$startDate, $endDate]);
            })
            ->where(function ($q) {
                $q->where('remarks', 'like', '%ABS%')
                ->orWhere('remarks', 'like', '%LT%')
                ->orWhereNotNull('leave_id')
                ->orWhere('remarks', 'like', '%UT%')
                ->orWhere('remarks', 'like', '%P%')
                 ->orWhereNull('time_in')   // ❌ missing time in
                ->orWhereNull('time_out'); // ❌ missing time out
            })
            ->pluck('employee_id')
            ->unique();

        // Step 3: Filter employees with perfect attendance
        $perfectEmployees = $employees->reject(function ($emp) use ($nonPerfect) {
            return $nonPerfect->contains($emp->employee_id);
        });

        // Step 4: Format data
        $result = $perfectEmployees->map(function ($emp) use ($startDate, $endDate) {
            return [
                'employee_id' => $emp->employee_id,
                'employee_name' => $emp->employee_name,
                'month_covered' => $startDate->format('F Y'),
                'date_covered' => $startDate->format('Y-m-d') . ' to ' . $endDate->format('Y-m-d'),
                'status' => 'Perfect Attendance',
            ];
        });

        // Step 5: Paginate manually (optional)
        $paged = $result->forPage($page, $perPage)->values();

        return [
            'success' => true,
            'message' => 'Perfect attendance report generated successfully',
            'data' => $paged,
            'meta' => [
                'month' => $startDate->format('F Y'),
                'total_employees' => $employees->count(),
                'perfect_count' => $paged->count(),
                'current_page' => $page,
                'per_page' => $perPage,
            ],
        ];
    }



    /**
     * Get time entries by employee and date range
     *
     * @param string $employeeId
     * @param string $dateFrom
     * @param string $dateTo
     * @return Collection
     */
    public function getTimeEntriesByEmployeeAndDateRange(string $employeeId, string $dateFrom, string $dateTo): Collection
    {
        return TimeEntries::with(['schedule.shift', 'leave', 'overtime'])
            ->where('employee_id', $employeeId)
            ->whereHas('schedule', function ($query) use ($dateFrom, $dateTo) {
                $query->whereBetween('schedule_date', [$dateFrom, $dateTo]);
            })
            ->get();
    }

    // remove leave base on leave id in time entries
    public function removeLeaveFromTimeEntries(int $leaveId): void
    {
        TimeEntries::where('leave_id', $leaveId)->delete();
    }

}