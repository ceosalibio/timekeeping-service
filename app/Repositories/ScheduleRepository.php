<?php

namespace App\Repositories;

use App\Models\Schedule;
use App\Models\DtrCorrection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use App\Helpers\QueryHelper;
use Illuminate\Support\Str;


class ScheduleRepository
{
    /**
     * Get filtered and paginated schedules.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredSchedules(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = Schedule::query()->with(['shift', 'employee']);
        
        // echo $filters['schedule_date'] ?? 'no schedule_date filter';
        $fields = [
            'schedule_date' => 'date',
            'employee_id' => 'string',
            'shift_id' => 'integer',
            // 'description' => 'string'
        ];

        QueryHelper::applyFilters($query, $filters, $fields);

        // if (!empty($filters['schedule_date'])) {
        //     echo 'schedule_date filter applied';
        //     $query->where('schedule_date', '<', $filters['schedule_date']);
        // }

        // if (!empty($filters['schedule_to'])) {
        //     $query->where('schedule_date', '<=', $filters['schedule_to']);
        // }
        // if (!empty($filters['employee_id'])) {
        //     $query->where('employee_id', $filters['employee_id']);
        // }

        // if (!empty($filters['month'])) {
        //     $query->whereMonth('schedule_date', $filters['month']);
        // }

       

        // // Shift filter
        // if (!empty($filters['shift_id'])) {
        //     $query->where('shift_id', $filters['shift_id']);
        // }

        // Status filter
        // if (isset($filters['is_active'])) {
        //     $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        // }

        // Days of week filter
        // if (!empty($filters['days_of_week'])) {
        //     $query->where(function ($query) use ($filters) {
        //         foreach ($filters['days_of_week'] as $day) {
        //             $query->whereJsonContains('days_of_week', $day);
        //         }
        //     });
        // }

        if (!empty($filters['description'])) {
            // echo 'description filter applied';
            $query->whereHas('shift', function ($query) use ($filters) {
                $query->where('description', 'like', "%{$filters['description']}%");
            });
        }

        // Apply sorting
       

        $query->orderBy('schedule_date', 'asc');
        if($perPage){;
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }

    /**
     * Find schedule by ID
     *
     * @param int $id
     * @return Schedule|null
     */
    public function findScheduleById(int $id): ?Schedule
    {
        return Schedule::with('shift')->find($id);
    }

    /**
     * Bulk create, update, remove, or ignore schedules based on options
     *
     * @param array $scheduleData Array of schedules to create/update
     * @param array $daysToRemove Array of employee_id/date combinations to remove
     * @param array $daysToIgnore Array of employee_id/date combinations to ignore
     * @return array Results of the operation
     */
    public function createSchedule(array $scheduleData, array $daysToRemove = [], array $daysToIgnore = []): array
    {
        $chunkSize = 1000;
        $processed = [];
        $removedCount = 0;
        $ignoredCount = 0;
        $updatedCount = 0;

        // Create lookup arrays for faster checking
        $removeKeys = [];
        foreach ($daysToRemove as $item) {
            $removeKeys[$item['employee_id'] . '_' . $item['date']] = true;
        }

        $ignoreKeys = [];
        foreach ($daysToIgnore as $item) {
            $ignoreKeys[$item['employee_id'] . '_' . $item['date']] = true;
        }

        DB::beginTransaction();
        try {
            // First handle removals if any
            if (!empty($daysToRemove)) {
                foreach (array_chunk($daysToRemove, $chunkSize) as $chunk) {
                    $employeeIds = array_column($chunk, 'employee_id');
                    $dates = array_column($chunk, 'date');
                    
                    $removedCount += Schedule::whereIn('employee_id', $employeeIds)
                        ->whereIn('schedule_date', $dates)
                        ->delete();
                }
            }

            // Process create/update in chunks to avoid memory issues
            foreach (array_chunk($scheduleData, $chunkSize) as $chunk) {
                $dates = array_column($chunk, 'schedule_date');
                $employeeIds = array_column($chunk, 'employee_id');

                // Get existing schedules
                $existing = Schedule::whereIn('employee_id', $employeeIds)
                    ->whereIn('schedule_date', $dates)
                    ->get()
                    ->keyBy(function ($item) {
                        return $item->employee_id . '_' . $item->schedule_date;
                    });

                $toInsert = [];
                $toUpdate = [];

                foreach ($chunk as $schedule) {
                    $key = $schedule['employee_id'] . '_' . $schedule['schedule_date'];
                    
                    // Skip this record if it's in the ignore list
                    if (isset($ignoreKeys[$key])) {
                        $ignoredCount++;
                        continue;
                    }
                    
                    // Skip this record if it's in the remove list (already handled above)
                    if (isset($removeKeys[$key])) {
                        continue;
                    }

                    if (isset($existing[$key])) {
                        $toUpdate[] = [
                            'id' => $existing[$key]->id,
                            'shift_id' => $schedule['shift_id'],
                            'updated_at' => now()
                        ];
                    } else {
                        $toInsert[] = $schedule;
                    }
                }

                // Bulk insert new records
                if (!empty($toInsert)) {
                    Schedule::insert($toInsert);
                    $processed = array_merge($processed, $toInsert);
                }

                // Bulk update existing records
                if (!empty($toUpdate)) {
                    foreach ($toUpdate as $update) {
                        Schedule::where('id', $update['id'])
                            ->update([
                                'shift_id' => $update['shift_id'],
                                'updated_at' => $update['updated_at']
                            ]);
                        $updatedCount++;
                    }
                }
            }

            // If we've removed schedules, get their details to include in the response
            $updatedRecords = [];
            if ($updatedCount > 0) {
                $employeeIds = array_column($scheduleData, 'employee_id');
                $dates = array_column($scheduleData, 'schedule_date');
                
                $updatedRecords = Schedule::whereIn('employee_id', $employeeIds)
                    ->whereIn('schedule_date', $dates)
                    ->whereIn('id', array_column($toUpdate, 'id'))
                    ->with('shift')
                    ->get()
                    ->toArray();
            }

            DB::commit();
            
            return [
                'created' => $processed,
                'created_count' => count($processed),
                'updated' => $updatedRecords,
                'updated_count' => $updatedCount,
                'removed_count' => $removedCount,
                'ignored_count' => $ignoredCount
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Update existing schedule
     *
     * @param int $id
     * @param array $data
     * @return Schedule|null
     */
    public function updateSchedule(int $id, array $data): ?Schedule
    {
        $schedule = $this->findScheduleById($id);
        if ($schedule) {
            $schedule->update($data);
            return $schedule->fresh();
        }
        return null;
    }

    /**
     * Delete schedule
     *
     * @param int $id
     * @return bool
     */
    public function deleteSchedule(int $id): bool
    {
        $schedule = $this->findScheduleById($id);
        if ($schedule) {
            return $schedule->delete();
        }
        return false;
    }

    /**
     * Get schedules for an employee within a date range
     *
     * @param string $employeeId
     * @param string $startDate
     * @param string $endDate
     * @return Collection
     */
    public function getSchedulesByEmployeeAndDateTimeIn(string $employeeId, string $startDate)
    {   
        // echo "Fetching schedule for Employee ID: $employeeId on Date: $startDate\n";
        $timestamp = strtotime($startDate);
        $startDate = date('Y-m-d', $timestamp);
        $result = Schedule::with('shift')
            ->where('employee_id', $employeeId)
            ->where('schedule_date', $startDate)
            ->first();
            // echo json_encode($result);
        return $result;
    }
    // get schedules for an employee within a month - its used in the time entries report
    public function getSchedulesByEmployeeAndMonth(string $employeeId = null, string $month): Collection
    {
        
        // echo "Fetching schedules for Employee ID: $employeeId for Month: $month\n";
        if(isset($employeeId)){
            $schedules = Schedule::with(['shift','timeEntries'])
            ->where('employee_id', $employeeId)
            ->where('schedule_date', 'like', $month . '%')
            ->orderBy('schedule_date', 'asc')
            ->get();

            // Attach dtr corrections based on schedule_date
            foreach ($schedules as $schedule) {
                $schedule->dtr_corrections = DtrCorrection::where('employee_id', $employeeId)
                    ->whereDate('schedule_date', $schedule->schedule_date)
                    ->get();
            }

        }else{
             $schedules = Schedule::with(['shift','timeEntries'])
            ->where('schedule_date', 'like', $month . '%')
            ->orderBy('schedule_date', 'asc')
            ->get();
        }
        
        return $schedules;
    }

    public function createUpdateSingleSchedule(array $data): Schedule
    {
        return Schedule::updateOrCreate(
            [
                'employee_id' => $data['employee_id'],
                'schedule_date' => $data['schedule_date'],
            ],
            $data
        );
    }

    /**
     * Get schedules by employee and date range
     *
     * @param string $employeeId
     * @param string $dateFrom
     * @param string $dateTo
     * @return Collection
     */
    public function getSchedulesByEmployeeAndDateRange(string $employeeId, string $dateFrom, string $dateTo): Collection
    {
        return Schedule::with(['shift'])
            ->where('employee_id', $employeeId)
            ->whereBetween('schedule_date', [$dateFrom, $dateTo])
            ->orderBy('schedule_date', 'asc')
            ->get();
    }

    // create schedules for no schedule
    public function createNoSchedule(array $data): Schedule
    {
        return Schedule::create($data);
    }
}