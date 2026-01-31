<?php
namespace App\Services;
use App\Traits\HasValidationRules;
use App\Repositories\BiometricRepository;
use App\Repositories\TimeEntriesRepository;
use App\Repositories\ShiftRepository;
use App\Repositories\ScheduleRepository;
use App\Models\Biometric;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;
use App\Services\AuditTrailService;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;

class BiometricService
{
    use HasValidationRules;
    protected BiometricRepository $biometricRepository;
    protected AuditTrailService $auditTrailService;
    protected TimeEntriesRepository $timeEntryRepository;
    protected ShiftRepository $shiftRepository;
    protected ScheduleRepository $scheduleRepository;

    public function __construct(
        BiometricRepository $biometricRepository, 
        AuditTrailService $auditTrailService, 
        TimeEntriesRepository $timeEntryRepository,
        ShiftRepository $shiftRepository,
        ScheduleRepository $scheduleRepository
    )
    {
        $this->biometricRepository = $biometricRepository;
        $this->auditTrailService = $auditTrailService;
        $this->timeEntryRepository = $timeEntryRepository;
        $this->shiftRepository = $shiftRepository;
        $this->scheduleRepository = $scheduleRepository;
    }

    /**
     * Get all biometric entries with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllBiometrics(array $params = []): LengthAwarePaginator|Collection
    {
        // Step 1: Define base validation rules (no operators yet)
        $baseRules = [
            'biometric_id' => 'nullable|string|max:255',
            'date_time'    => 'nullable|date_format:Y-m-d H:i:s',
            'device_name'  => 'nullable|string|max:255',
            'device_ip'    => 'nullable|string|max:255',
            'status'       => 'nullable|in:0,1,2',
            'page'         => 'nullable|integer|min:1',
            'limit'        => 'nullable|integer|min:1|max:1000',
        ];

        // Step 2: Add operator support dynamically via trait/helper
        $rules = $this->withOperators($baseRules);

        // Step 3: Validate the incoming parameters
        $validator = Validator::make($params, $rules);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Step 4: Retrieve validated data
        $filters = $validator->validated();

        // Step 5: Apply pagination defaults
        $page  = $params['page'] ?? 1;
        $limit = $params['limit'] ?? null;

        // Step 6: Logging for debugging
        \Log::info('Biometric filtering:', [
            'original_params' => $params,
            'validated'       => $filters,
        ]);

        // Step 7: Fetch data from repository
        return $this->biometricRepository->getAllFilteredBiometrics($filters, $limit, $page);
    }



    /**
     * Find a biometric entry by ID
     *
     * @param int $id Biometric entry ID
     * @return Biometric
     * @throws InvalidArgumentException
     */
    public function findBiometricById(int $id): Biometric
    {
        $biometric = $this->biometricRepository->findBiometricById($id);
        if (!$biometric) {
            throw new InvalidArgumentException("Biometric entry with ID {$id} not found.");
        }
        return $biometric;
    }

    /**
     * Create a new biometric entry
     *
     * @param array $data Biometric data
     * @return array Response with created biometrics and time entries
     * @throws InvalidArgumentException
     */
    public function createBiometric(array $data)
    {
        // Check if we're processing multiple records (batch)
        if (isset($data[0]) && is_array($data[0])) {
            // Process large batches efficiently
            return $this->processBatchBiometrics($data);
        }
        // echo "Processing single biometric record\n";
        
        // Validate single record
        $this->validateBiometricData($data);
        
        // Check if this biometric entry already exists in time entries
        $biometricId = $data['biometric_id'];
        $date = Carbon::parse($data['time'])->format('Y-m-d');
        $existingTimeEntry = $this->timeEntryRepository->findByBiometricAndDate($biometricId, $date);
        
        // Check if the user exists and has a schedule
        $userAndScheduleExist = $this->biometricRepository->checkUserAndScheduleExist($biometricId, $date);
        // If time entry already exists, set sync_status to 1
        if ($existingTimeEntry) {
            $data['sync_status'] = 1;
            \Log::info("Biometric already processed: Setting sync_status=1", [
                'biometric_id' => $biometricId,
                'date' => $date
            ]);
        } 
        // If user or schedule doesn't exist, set sync_status to 2 (read but no match)
        elseif (!$userAndScheduleExist) {
            $data['sync_status'] = 2;
            \Log::info("User or schedule not found: Setting sync_status=2", [
                'biometric_id' => $biometricId,
                'date' => $date
            ]);
        }
        
        // Create the biometric record
        $biometric = $this->biometricRepository->createBiometric($data);
        
        // Only try to process time entries if user and schedule exist
        if ($userAndScheduleExist) {
            // Process time entry for this biometric
            $timeEntries = $this->processTimeEntriesForDate($biometricId, $date);
            
            if ($timeEntries) {
                $this->timeEntryRepository->createTimeEntry($timeEntries);
                
                // Update the sync_status after creating time entry
                if (!$existingTimeEntry && $biometric->id) {
                    DB::table('biometrics')
                        ->where('id', $biometric->id)
                        ->update(['sync_status' => 1]);
                }
            }
        }
        
        return [
            'biometric' => $biometric,
            'time_entries' => $timeEntries
        ];
    }
    
    /**
     * Process batch biometric records efficiently
     * 
     * @param array $data Array of biometric records
     * @return array Response with created biometrics and time entries
     */
    private function processBatchBiometrics(array $data)
    {
        $chunkSize = 1000; // Adjust based on your system's memory constraints
        $totalRecords = count($data);
        $processedCount = 0;
        $uniqueDates = [];
        $results = [
            'biometrics_processed' => 0,
            'time_entries_processed' => 0,
            'elapsed_time' => 0
        ];
        
        $startTime = microtime(true);
        
        // Validate all records first (optional)
        // Uncomment if validation is critical, but note it adds overhead
        /*
        foreach ($data as $index => $biometricData) {
            try {
                $this->validateBiometricData($biometricData, "");
            } catch (\InvalidArgumentException $e) {
                \Log::warning("Skipping invalid record at index {$index}: " . $e->getMessage());
                continue;
            }
        }
        */
        
        // Process in chunks to avoid memory issues
        foreach (array_chunk($data, $chunkSize) as $chunk) {
            DB::beginTransaction();
            try {
                // Prepare to track which biometric entries already have time entries
                $biometricDateMapping = [];
                $processedBiometrics = [];
                
                // First pass: collect all biometric_id and dates
                foreach ($chunk as $biometricData) {
                    if (empty($biometricData['biometric_id']) || empty($biometricData['time'])) {
                        continue;
                    }
                    
                    $date = Carbon::parse($biometricData['time'])->format('Y-m-d');
                    $biometricDateMapping[$biometricData['biometric_id'] . '-' . $date] = true;
                }
                
                // Check which ones already exist in time entries
                $existingTimeEntries = $this->timeEntryRepository->findExistingBiometricDates(array_keys($biometricDateMapping));
                $existingEntries = collect($existingTimeEntries)->mapWithKeys(function ($item) {
                    return [$item->biometric_id . '-' . $item->entry_date => true];
                })->toArray();
                
                // Bulk insert biometrics
                foreach ($chunk as $biometricData) {
                    try {
                        // Fast validation of critical fields only
                        if (empty($biometricData['biometric_id']) || empty($biometricData['time'])) {
                            continue;
                        }
                        
                        $date = Carbon::parse($biometricData['time'])->format('Y-m-d');
                        $key = $biometricData['biometric_id'] . '-' . $date;
                        
                        // Check if the user exists and has a schedule for this date
                        $userAndScheduleExist = $this->biometricRepository->checkUserAndScheduleExist(
                            $biometricData['biometric_id'], 
                            $date
                        );
                        
                        // Also check if user exists (without schedule requirement)
                        $userExists = $this->biometricRepository->checkUserExists($biometricData['biometric_id']);
                        // echo "User exists: " . ($userExists ? "Yes" : "No") . "\n";
                        
                        // Set sync_status based on conditions:
                        // 1: Already exists in time entries
                        // 2: Read but no match found (no employee at all)
                        // 0: Default - Not processed yet, OR user exists but no schedule (will create schedule)
                        if (isset($existingEntries[$key])) {
                            $biometricData['sync_status'] = 1;
                        } elseif (!$userExists) {
                            // User doesn't exist at all
                            $biometricData['sync_status'] = 2;
                        } elseif ($userExists) {
                            // User exists but no schedule - we'll create one       
                            
                            $biometricData['sync_status'] = 0;
                        }
                        
                        $biometric = $this->biometricRepository->createBiometric($biometricData);
                        $processedCount++;
                        
                        // Track unique employee-date combinations
                        $uniqueDates[$key] = [
                            'biometric_id' => $biometricData['biometric_id'],
                            'date' => $date,
                            'biometric_id_db' => $biometric->id,
                            'has_user_schedule' => $userAndScheduleExist,
                            'has_user' => $userExists
                        ];
                        
                        $processedBiometrics[] = $biometric->id;
                    } catch (\Exception $e) {
                        \Log::error("Error processing biometric: " . $e->getMessage(), [
                            'data' => $biometricData
                        ]);
                        // Continue processing other records
                    }
                }
                
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::error("Batch processing failed: " . $e->getMessage());
                throw $e;
            }
            
            // Report progress for long-running processes
            \Log::info("Processed {$processedCount}/{$totalRecords} biometric records");
        }
        
        // Now process time entries in batches
        $timeEntriesCount = 0;
        $uniqueDatesBatch = array_chunk($uniqueDates, $chunkSize, true);
        
        foreach ($uniqueDatesBatch as $datesBatch) {
            DB::beginTransaction();
            try {
                $timeEntriesData = [];
                
                foreach ($datesBatch as $dateInfo) {
                    // Track if we created a schedule for this record
                    $scheduleWasCreated = false;
                    
                    // CRITICAL: Check if this date should be skipped because it's only a time_out for a previous overnight shift
                    $previousDate = Carbon::parse($dateInfo['date'])->subDay()->format('Y-m-d');
                    $previousDaySchedule = \App\Models\Schedule::whereHas('employee', function($q) use ($dateInfo) {
                        $q->where('biometric_id', $dateInfo['biometric_id']);
                    })
                    ->where('schedule_date', $previousDate)
                    ->with('shift')
                    ->first();
                    
                    // If previous day has an overnight shift AND current date has no schedule, skip processing
                    // This date's biometrics are likely just the time_out for previous day's shift
                    if ($previousDaySchedule && $previousDaySchedule->shift && $previousDaySchedule->shift->is_overnight) {
                        // Check if current date has its own schedule
                        $currentDateHasSchedule = \App\Models\Schedule::whereHas('employee', function($q) use ($dateInfo) {
                            $q->where('biometric_id', $dateInfo['biometric_id']);
                        })
                        ->where('schedule_date', $dateInfo['date'])
                        ->exists();
                        
                        if (!$currentDateHasSchedule) {
                            \Log::info("Skipping time entry processing - date is only time_out for previous overnight shift", [
                                'biometric_id' => $dateInfo['biometric_id'],
                                'current_date' => $dateInfo['date'],
                                'previous_shift_date' => $previousDate
                            ]);
                            // Skip to next record - don't create time entry
                            continue;
                        }
                    }
                    
                    // echo "Processing time entries for biometric_id: " . $dateInfo['has_user'] . " on date: " . $dateInfo['date'] . "\n";
                    // If user exists but no schedule, create shift and schedule first
                    if ($dateInfo['has_user'] && !$dateInfo['has_user_schedule']) {
                        // Before creating a schedule, check if this date is the time_out for a previous day's overnight shift
                        if ($previousDaySchedule && $previousDaySchedule->shift && $previousDaySchedule->shift->is_overnight) {
                            \Log::info("Skipping schedule creation - date is time_out for previous day's overnight shift", [
                                'biometric_id' => $dateInfo['biometric_id'],
                                'current_date' => $dateInfo['date'],
                                'previous_shift_date' => $previousDate
                            ]);
                            // Skip to next record
                            continue;
                        }
                        
                        // echo "Creating shift and schedule for biometric_id: " . $dateInfo['biometric_id'] . " on date: " . $dateInfo['date'] . "\n";
                        try {
                            // Get user details
                            $user = \App\Models\User::where('biometric_id', $dateInfo['biometric_id'])->first();
                            
                            if ($user) {
                                // Create a "No Schedule" shift
                                $shiftData = [
                                    'shift_name' => 'No Schedule from Biometric Batch',
                                    'time_in' => '08:00:00',
                                    'time_out' => '17:00:00',
                                    'max_time_in' => '08:15:00',
                                    'min_work_hours' => 8,
                                    'description' => 'Auto-generated no schedule shift for biometric batch',
                                    'created_by' => 'system',
                                    'updated_by' => 'system',
                                ];
                                $shift = $this->shiftRepository->createNoScheduleShift($shiftData);
                                
                                // Create schedule for this employee
                                $scheduleData = [
                                    'shift_id' => $shift->id,
                                    'employee_id' => $user->employee_id,
                                    'schedule_date' => $dateInfo['date'],
                                    'remarks' => 'No Schedule created from Biometric Batch',
                                    'created_by' => 'system',
                                    'updated_by' => 'system',
                                ];
                                $schedule = $this->scheduleRepository->createNoSchedule($scheduleData);
                                
                                \Log::info("Created shift and schedule for biometric batch without schedule", [
                                    'biometric_id' => $dateInfo['biometric_id'],
                                    'employee_id' => $user->employee_id,
                                    'date' => $dateInfo['date'],
                                    'shift_id' => $shift->id,
                                    'schedule_id' => $schedule->id
                                ]);
                                
                                // Mark that we created a schedule
                                $scheduleWasCreated = true;
                            }
                        } catch (\Exception $e) {
                            \Log::error("Error creating shift/schedule for biometric batch: " . $e->getMessage(), [
                                'biometric_id' => $dateInfo['biometric_id'],
                                'date' => $dateInfo['date']
                            ]);
                            // Continue to next record
                            continue;
                        }
                    }
                    
                    // Now process time entries
                    $entries = $this->processTimeEntriesForDate(
                        $dateInfo['biometric_id'], 
                        $dateInfo['date']
                    );
                    
                    if ($entries) {
                        // Add status 'N' if schedule was created (meaning there was no original schedule)
                        if ($scheduleWasCreated) {
                            $entries['status'] = 'N';
                        }
                        
                        $timeEntriesData[] = $entries;
                        $timeEntriesCount++;
                    }
                }
                
                // Bulk insert time entries if available
                if (!empty($timeEntriesData)) {
                    foreach ($timeEntriesData as $entry) {
                        $getTimeEntry = $this->timeEntryRepository->getTimeEntryByScheduleAndEmployee($entry['entry_date'], $entry['employee_id']);
                        if(!isset($getTimeEntry->dtr_id)) {
                            // insert only if dtr_id is not set
                            $timeEntryResult = $this->timeEntryRepository->createTimeEntry($entry);
                            $this->timeEntryRepository->updateTotalHoursAndDays($timeEntryResult->id);
                        }

                    }
                }
                
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                \Log::error("Time entries processing failed: " . $e->getMessage());
                // Continue to next batch rather than failing completely
            }
        }
        
        $endTime = microtime(true);
        $elapsed = round($endTime - $startTime, 2);
        
        // Log audit summary instead of individual records for large batches
        $this->auditTrailService->log(
            'created',
            'biometric',
            "Created {$processedCount} biometric entries in {$elapsed}s",
            null,
            ['count' => $processedCount]
        );
        
        $this->auditTrailService->log(
            'processed',
            'time_entries',
            "Processed {$timeEntriesCount} time entries in {$elapsed}s",
            null,
            ['count' => $timeEntriesCount]
        );
        
        $results['biometrics_processed'] = $processedCount;
        $results['time_entries_processed'] = $timeEntriesCount;
        $results['elapsed_time'] = $elapsed;
        
        return $results;
    }

    private function validateBiometricData(array $data, $prefix = '')
    {
        $requiredFields = ['biometric_id', 'time'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new \InvalidArgumentException(
                    $prefix . " Missing required field: {$field}"
                );
            }
        }
        
        // Additional validation could be added here
    }

    private function processTimeEntriesForDate($biometricId, $date)
    {
        // Get all biometric records for this employee on this date
        $biometrics = $this->biometricRepository->getBiometricsByEmployeeAndDate($biometricId, $date);
        
        // Check if current date has a schedule
        $currentSchedule = \App\Models\Schedule::whereHas('employee', function($q) use ($biometricId) {
            $q->where('biometric_id', $biometricId);
        })
        ->where('schedule_date', $date)
        ->with('shift')
        ->first();
        
        // Also check if there's a schedule from the previous day that's an overnight shift
        $previousDate = Carbon::parse($date)->subDay()->format('Y-m-d');
        $previousDaySchedule = \App\Models\Schedule::whereHas('employee', function($q) use ($biometricId) {
            $q->where('biometric_id', $biometricId);
        })
        ->where('schedule_date', $previousDate)
        ->with('shift')
        ->first();
        
        // If there's an overnight shift from previous day AND no schedule for current date,
        // check if current date's biometrics should be time_out for previous day's shift
        if ($previousDaySchedule && $previousDaySchedule->shift && $previousDaySchedule->shift->is_overnight && !$currentSchedule) {
            // Get biometrics from current date that could be time_out for previous day's shift
            $nextDayBiometrics = $this->biometricRepository->getBiometricsByEmployeeAndDate($biometricId, $date);
            
            if ($nextDayBiometrics->isNotEmpty()) {
                // Get the earliest biometric from current date (likely the time_out)
                $timeOutCandidate = $nextDayBiometrics->sortBy('time')->first();
                
                // Check if this should be processed as time_out for previous day
                $shiftEndTime = Carbon::parse($previousDate . ' ' . $previousDaySchedule->shift->time_out)->addDay();
                $candidateTime = Carbon::parse($timeOutCandidate->time);
                
                // If the candidate time is close to shift end time (within 2 hours), treat it as time_out for previous day
                if (abs($candidateTime->diffInMinutes($shiftEndTime)) <= 120) {
                    // Process this as time_out for the previous day's shift
                    return $this->processOvernightTimeOut($biometricId, $previousDate, $timeOutCandidate);
                }
            }
        }
        
        // If no biometrics found, return null
        if ($biometrics->isEmpty()) {
            return null;
        }
        
        // Get the first biometric to extract employee and schedule info
        $firstBiometric = $biometrics->first();
        
        if (!$firstBiometric->employee) {
            // Mark all these biometrics with sync_status 2 (read but no match)
            $biometricIds = $biometrics->pluck('id')->toArray();
            if (!empty($biometricIds)) {
                DB::table('biometrics')
                    ->whereIn('id', $biometricIds)
                    ->update(['sync_status' => 2]);
                
                \Log::info("No employee found. Updated sync_status to 2 for biometric records", [
                    'biometric_id' => $biometricId,
                    'date' => $date,
                    'count' => count($biometricIds)
                ]);
            }
            return null;
        }
        
        // Get the correct schedule using the getCorrectSchedule method
        $correctSchedule = $firstBiometric->getCorrectSchedule();
        
        if (!$correctSchedule || !$correctSchedule->shift) {
            // Mark all these biometrics with sync_status 2 (read but no match)
            $biometricIds = $biometrics->pluck('id')->toArray();
            if (!empty($biometricIds)) {
                DB::table('biometrics')
                    ->whereIn('id', $biometricIds)
                    ->update(['sync_status' => 2]);
                
                \Log::info("No schedule found. Updated sync_status to 2 for biometric records", [
                    'biometric_id' => $biometricId,
                    'date' => $date,
                    'count' => count($biometricIds)
                ]);
            }
            return null;
        }
        
        $timeEntry = [
            'employee_id' => $firstBiometric->employee->employee_id,
            'schedule_id' => $correctSchedule->id,
            'biometric_id' => $biometricId,
            'time_in' => null,
            'time_out' => null,
            'break_in' => null,
            'break_out' => null,
            'total_hours' => null,
            'status' => null, // Will be updated based on attendance conditions
            'entry_date' => $date,
        ];
        
        // Create arrays to track biometric IDs for different sync statuses
        $processedBiometricIds = [];
        $unprocessedBiometricIds = [];
        
        // Get shift information
        $shift = $correctSchedule->shift;
        
        // Collect all biometrics for this shift (including next day if overnight)
        $allShiftBiometrics = collect($biometrics);
        
        // If there was a previous day's overnight shift, filter out biometrics from current date
        // that actually belong to the previous shift (early morning time-outs)
        if ($previousDaySchedule && $previousDaySchedule->shift && $previousDaySchedule->shift->is_overnight) {
            $prevShiftEndTime = Carbon::parse($previousDaySchedule->shift->time_out);
            
            // Filter out biometrics from current date that are before/around the previous shift's end time
            $allShiftBiometrics = $allShiftBiometrics->filter(function($bio) use ($prevShiftEndTime) {
                $bioTime = Carbon::parse($bio->time);
                $bioHourMinute = Carbon::parse($bioTime->format('H:i:s'));
                $shiftEnd = Carbon::parse($prevShiftEndTime->format('H:i:s'));
                
                // Exclude biometrics within 2 hours after previous shift end (they belong to previous shift)
                $diffInMinutes = $bioHourMinute->diffInMinutes($shiftEnd, false);
                return $diffInMinutes < -120; // Keep only biometrics more than 2 hours after previous shift end
            });
            
            \Log::info("Filtered out previous shift's time_out from current date biometrics", [
                'date' => $date,
                'previous_shift_end' => $prevShiftEndTime->format('H:i:s'),
                'remaining_count' => $allShiftBiometrics->count(),
                'remaining_times' => $allShiftBiometrics->pluck('time')->toArray()
            ]);
        }
        
        \Log::info("Initial biometrics for date", [
            'date' => $date,
            'schedule_id' => $correctSchedule->id,
            'schedule_date' => $correctSchedule->schedule_date,
            'is_overnight' => $shift->is_overnight,
            'shift_time_in' => $shift->time_in,
            'shift_time_out' => $shift->time_out,
            'biometric_count' => $allShiftBiometrics->count(),
            'biometric_times' => $allShiftBiometrics->pluck('time')->toArray()
        ]);
        
        // For overnight shifts, include biometrics from the next day
        if ($shift && $shift->is_overnight) {
            $nextDate = Carbon::parse($date)->addDay()->format('Y-m-d');
            $nextDayBiometrics = $this->biometricRepository->getBiometricsByEmployeeAndDate($biometricId, $nextDate);
            
            \Log::info("Fetched next day biometrics", [
                'next_date' => $nextDate,
                'count' => $nextDayBiometrics->count(),
                'times' => $nextDayBiometrics->pluck('time')->toArray()
            ]);
            
            if ($nextDayBiometrics->isNotEmpty()) {
                // For overnight shifts, filter next day biometrics based on TIME, not schedule
                // Include biometrics that are BEFORE or AROUND the shift end time (with 2 hour tolerance)
                $shiftEndTime = Carbon::parse($shift->time_out);
                
                $nextDayFiltered = $nextDayBiometrics->filter(function($bio) use ($shiftEndTime) {
                    $bioTime = Carbon::parse($bio->time);
                    $bioHourMinute = $bioTime->format('H:i:s');
                    
                    // Include biometrics within 2 hours after shift end time (for late clock-outs)
                    // Parse both times to compare
                    $shiftEnd = Carbon::parse($shiftEndTime->format('H:i:s'));
                    $bioTimeOnly = Carbon::parse($bioHourMinute);
                    
                    // If biometric is within 2 hours after shift end, include it
                    $diffInMinutes = $bioTimeOnly->diffInMinutes($shiftEnd, false);
                    return $diffInMinutes >= -120; // Within 2 hours after shift end
                });
                
                \Log::info("Filtered next day biometrics by time", [
                    'shift_end_time' => $shiftEndTime->format('H:i:s'),
                    'filtered_count' => $nextDayFiltered->count(),
                    'filtered_times' => $nextDayFiltered->pluck('time')->toArray()
                ]);
                
                $allShiftBiometrics = $allShiftBiometrics->merge($nextDayFiltered);
                
                \Log::info("Including next day biometrics for overnight shift", [
                    'biometric_id' => $biometricId,
                    'shift_date' => $date,
                    'next_day_count' => $nextDayFiltered->count()
                ]);
            }
        }
        
        // Sort all biometrics by time
        $allShiftBiometrics = $allShiftBiometrics->sortBy('time')->values();
        
        \Log::info("All shift biometrics after sorting", [
            'date' => $date,
            'count' => $allShiftBiometrics->count(),
            'times' => $allShiftBiometrics->pluck('time')->toArray()
        ]);
        
        if ($allShiftBiometrics->isEmpty()) {
            return null;
        }
        
        // Assign time_in, time_out, and breaks based on order
        $firstEntry = $allShiftBiometrics->first();
        $lastEntry = $allShiftBiometrics->last();
        
        // Set time_in and time_out
        $timeEntry['time_in'] = $firstEntry->time;
        $processedBiometricIds[] = $firstEntry->id;
        
        if ($allShiftBiometrics->count() > 1) {
            $timeEntry['time_out'] = $lastEntry->time;
            $processedBiometricIds[] = $lastEntry->id;
        }
        
        \Log::info("Assigned time_in and time_out", [
            'date' => $date,
            'time_in' => $timeEntry['time_in'],
            'time_out' => $timeEntry['time_out'] ?? 'null'
        ]);
        
        // Handle breaks (middle entries)
        if ($allShiftBiometrics->count() > 2 && !$shift->is_no_break) {
            $middleEntries = $allShiftBiometrics->slice(1, $allShiftBiometrics->count() - 2);
            
            if ($middleEntries->isNotEmpty()) {
                // First middle entry is when break starts (break_in)
                // Last middle entry is when break ends (break_out)
                $timeEntry['break_out'] = $middleEntries->first()->time;  // SWAPPED: first entry = break_out (leaving)
                $processedBiometricIds[] = $middleEntries->first()->id;
                
                if ($middleEntries->count() > 1) {
                    $timeEntry['break_in'] = $middleEntries->last()->time;  // SWAPPED: last entry = break_in (returning)
                    $processedBiometricIds[] = $middleEntries->last()->id;
                }
            }
        }
        
        // Update sync_status for all processed biometrics (success = 1)
        if (!empty($processedBiometricIds)) {
            DB::table('biometrics')
                ->whereIn('id', $processedBiometricIds)
                ->update(['sync_status' => 1]);
                
            \Log::info("Updated sync_status to 1 for " . count($processedBiometricIds) . " biometric records", [
                'biometric_id' => $biometricId,
                'date' => $date,
                'record_ids' => $processedBiometricIds
            ]);
        }
        
        // Calculate total hours if we have time in and time out
        if ($timeEntry['time_in'] && $timeEntry['time_out']) {
            $timeIn = Carbon::parse($timeEntry['time_in']);
            $timeOut = Carbon::parse($timeEntry['time_out']);
            
            // Handle overnight shifts
            if ($timeIn->gt($timeOut)) {
                $timeOut->addDay();
            }
            
            // Calculate total minutes
            $diffInMinutes = $timeOut->diffInMinutes($timeIn);
            
            // Account for breaks if they exist
            if ($timeEntry['break_in'] && $timeEntry['break_out']) {
                $breakIn = Carbon::parse($timeEntry['break_in']);
                $breakOut = Carbon::parse($timeEntry['break_out']);
                
                // Handle break spanning midnight
                if ($breakIn->gt($breakOut)) {
                    $breakOut->addDay();
                }
                
                // Subtract break time
                $breakMinutes = $breakOut->diffInMinutes($breakIn);
                $diffInMinutes -= $breakMinutes;
            }
            
            // Convert minutes to hours (float format)
            $timeEntry['total_hours'] = round($diffInMinutes / 60, 2);
            
            // Log the calculation
            \Log::info("Calculated total hours for time entry", [
                'date' => $date,
                'biometric_id' => $biometricId,
                'time_in' => $timeEntry['time_in'],
                'time_out' => $timeEntry['time_out'],
                'break_in' => $timeEntry['break_in'] ?? 'null',
                'break_out' => $timeEntry['break_out'] ?? 'null',
                'total_hours' => $timeEntry['total_hours']
            ]);
        }
        
        // Determine status based on time entry data
        // $this->determineTimeEntryStatus($timeEntry, $firstBiometric->schedule);
        
        return $timeEntry;
    }
    
    /**
     * Process overnight shift time_out that occurs on the next day
     */
    private function processOvernightTimeOut($biometricId, $shiftDate, $timeOutBiometric)
    {
        // This biometric from the next day is actually the time_out for the previous day's shift
        // We don't create a new time entry, just return null
        // The time_out will be picked up when processing the previous day's shift
        
        \Log::info("Skipping overnight time_out - will be processed with previous day's shift", [
            'biometric_id' => $biometricId,
            'shift_date' => $shiftDate,
            'time_out' => $timeOutBiometric->time
        ]);
        
        return null;
    }

    /**
     * Determine the status of a time entry based on attendance conditions
     * 
     * @param array $timeEntry Time entry data to update with status
     * @param \App\Models\Schedule $schedule The employee's schedule
     * @return void
     */
    // private function determineTimeEntryStatus(array &$timeEntry, $schedule)
    // {
    //     // Default status
    //     $timeEntry['status'] = 'P';
        
    //     // If no time_in, mark as absent
    //     if (!$timeEntry['time_in']) {
    //         $timeEntry['status'] = 'ABS';
    //         return;
    //     }
        
    //     // If no schedule or no shift, can't determine late/undertime
    //     if (!$schedule || !$schedule->shift) {
    //         return;
    //     }
        
    //     $isLate = false;
    //     $isUndertime = false;
        
    //     // Check if employee is late
    //     if ($timeEntry['time_in']) {
    //         $actualTimeIn = Carbon::parse($timeEntry['time_in']);
            
    //         // Get max time in from shift or default to shift start time + 15 minutes
    //         $maxTimeIn = null;
    //         $shiftStart = Carbon::parse($schedule->schedule_date . ' ' . $schedule->shift->time_in);
            
    //         if ($schedule->shift->max_time_in) {
    //             $maxTimeIn = Carbon::parse($schedule->schedule_date . ' ' . $schedule->shift->max_time_in);
    //         } else {
    //             // Default 15-minute grace period
    //             $maxTimeIn = $shiftStart->copy()->addMinutes(15);
    //         }
            
    //         // Employee is late if they arrived after max time in
    //         $isLate = $actualTimeIn->greaterThan($maxTimeIn);
    //     }
        
    //     // Check if employee has undertime
    //     if ($timeEntry['time_out'] && isset($schedule->shift->min_work_hours) && isset($timeEntry['total_hours'])) {
    //         // Check if total hours worked is less than minimum required
    //         if ($timeEntry['total_hours'] < $schedule->shift->min_work_hours) {
    //             $isUndertime = true;
    //         }
    //     }
        
    //     // Check undertime by comparing time_out with shift end time if available
    //     if ($timeEntry['time_out'] && $schedule->shift->time_out) {
    //         $actualTimeOut = Carbon::parse($timeEntry['time_out']);
    //         $shiftEndTime = Carbon::parse($schedule->schedule_date . ' ' . $schedule->shift->time_out);
            
    //         // Handle overnight shifts
    //         if ($schedule->shift->is_overnight && $shiftEndTime->lt(Carbon::parse($schedule->schedule_date . ' 12:00:00'))) {
    //             $shiftEndTime->addDay();
    //         }
            
    //         // If they left before shift end time, that's also undertime
    //         if ($actualTimeOut->lt($shiftEndTime)) {
    //             $isUndertime = true;
    //         }
    //     }
        
    //     // Set appropriate status based on conditions
    //     if ($isLate && $isUndertime) {
    //         $timeEntry['status'] = 'LATE_UNDERTIME';
    //     } else if ($isLate) {
    //         $timeEntry['status'] = 'L';
    //     } else if ($isUndertime) {
    //         $timeEntry['status'] = 'UT';
    //     }
        
    //     // If approved overtime exists, add to status
    //     if ($timeEntry['time_out'] && isset($timeEntry['total_hours']) && 
    //         $schedule->shift->min_work_hours && 
    //         $timeEntry['total_hours'] > $schedule->shift->min_work_hours) {
            
    //         // Only set overtime status if there's an approved overtime record
    //         // This would require checking for an approved overtime record
    //         // which we're not implementing here
    //     }
        
    //     \Log::info("Determined time entry status", [
    //         // 'id' => $timeEntry['id'],
    //         'schedule_date' => $schedule->schedule_date,
    //         'status' => $timeEntry['status'],
    //         'is_late' => $isLate,
    //         'is_undertime' => $isUndertime,
    //         'biometric_id' => $timeEntry['biometric_id'],
    //         'employee_id' => $timeEntry['employee_id']
    //     ]);
    // }
    
    private function biometricToTimeEntries($biometricId)
    {
        $biometrics = $this->biometricRepository->getBiometricWithDetails($biometricId);
        
        if ($biometrics->isEmpty()) {
            return [];
        }
        
        // Group biometrics by date
        $biometricsByDate = $biometrics->groupBy(function ($biometric) {
            return Carbon::parse($biometric->time)->format('Y-m-d');
        });
        
        $timeEntries = [];
        
        foreach ($biometricsByDate as $date => $dailyBiometrics) {
            $timeEntries[] = $this->processTimeEntriesForDate($biometricId, $date);
        }
        
        return array_filter($timeEntries); // Remove null entries
    }



    /**
     * Update an existing biometric entry
     *
     * @param int $id Biometric entry ID
     * @param array $data Biometric data to update
     * @return Biometric
     * @throws InvalidArgumentException
     */
    public function updateBiometric(int $id, array $data): Biometric
    {
        $biometric = $this->biometricRepository->findBiometricById($id);
        if (!$biometric) {
            throw new InvalidArgumentException("Biometric entry with ID {$id} not found.");
        }

        $validator = Validator::make($data, [
            'biometric_id' => 'sometimes|required|string',
            'time' => 'sometimes|required|date_format:Y-m-d H:i:s',
            'updated_by' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        if (isset($data['time'])) {
            $data['time'] = Carbon::parse($data['time'])->format('Y-m-d H:i:s');
        }

        $updatedBiometric = $this->biometricRepository->updateBiometric($id, $data);
        if ($updatedBiometric) {
            // Log the update in the audit trail
            $this->auditTrailService->log(
                'updated',
                'biometric',
                'Updated biometric entry: ' . 
                null,
                $biometric->toArray(),
                $updatedBiometric->toArray()
            );
            return $updatedBiometric;
        } else {
            throw new InvalidArgumentException("Failed to update biometric entry with ID {$id}.");
        }
    }

   
    /**
     * Delete a biometric entry by ID
     *
     * @param int $id Biometric entry ID
     * @return bool True if deletion was successful
     * @throws InvalidArgumentException
     */
    public function deleteBiometric(int $id): bool
    {
        $biometric = $this->biometricRepository->findBiometricById($id);
        if (!$biometric) {
            throw new InvalidArgumentException("Biometric entry with ID {$id} not found.");
        }

        $deleted = $this->biometricRepository->deleteBiometric($id);
        if ($deleted) {
            // Log the deletion in the audit trail
            $this->auditTrailService->log(
                'deleted',
                'biometric',
                'Deleted biometric entry: ' .
                null,
                $biometric->toArray()
            );
        }
        return $deleted;
    }


    /**
     * Update unsynced biometric records and process time entries
     *
     * @param array $data Array of biometric records to update
     * @return array Summary of the operation
     * @throws InvalidArgumentException
     */
    public function updateUnsyncedRecords(array $data)
    {
        $startTime = microtime(true);
        if(isset($data['employee_id'])) {
            $biometricId = $this->biometricRepository->getBiometricIdByEmployeeId($data['employee_id'] ?? null);
        }
        // Prepare the payload for fetching biometric data
        $payload = [
            'biometric_id' => $biometricId ?? null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null
        ];

        try {
            // Get all biometric records as a collection
            $biometricRecords = $this->biometricRepository->getAllBiometric($payload);
            
            if ($biometricRecords->isEmpty()) {
                return [
                    'success' => true,
                    'data' => [
                        'data' => [],
                        'message' => 'No biometric records found'
                    ]
                ];
            }
            
            $recordCount = $biometricRecords->count();
            \Log::info("Found {$recordCount} biometric records to process");
            
            // Process biometric records using our optimized batch method
            $result = $this->processBatchBiometrics($biometricRecords->toArray());
            
            $endTime = microtime(true);
            $elapsed = round($endTime - $startTime, 2);
            
            // Log the operation
            $this->auditTrailService->log(
                'updated',
                'biometric',
                "Updated {$result['biometrics_processed']} biometric records and created {$result['time_entries_processed']} time entries in {$elapsed}s",
                null,
                $result
            );
            
            return [
                'success' => true,
                'data' => [
                    'processed' => $recordCount,
                    'result' => $result,
                    'elapsed_time' => $elapsed
                ]
            ];
            
        } catch (\Exception $e) {
            $endTime = microtime(true);
            $elapsed = round($endTime - $startTime, 2);
            
            \Log::error("Error processing biometric records (after {$elapsed}s): " . $e->getMessage(), [
                'payload' => $payload,
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'Error processing biometric records: ' . $e->getMessage(),
                'elapsed_time' => $elapsed
            ];
        }
    }

}
