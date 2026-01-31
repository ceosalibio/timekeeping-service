<?php
namespace App\Services;
use App\Models\DtrCorrection;
use App\Models\CompensatoryTimeOff;
use App\Models\Leave;
use App\Traits\HasValidationRules;
use App\Repositories\TimeEntriesRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\BiometricRepository;
use App\Repositories\DtrRepository;
use App\Repositories\AttachmentRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;
use App\Services\AuditTrailService;
use App\Services\BaseService;
use Illuminate\Database\Eloquent\Collection;


class DtrService extends BaseService
{
    use HasValidationRules;
    protected TimeEntriesRepository $timeEntryRepository;
    protected DtrRepository $dtrRepository;
    protected ScheduleRepository $scheduleRepository;
    protected AuditTrailService $auditTrailService;
    protected AttachmentRepository $attachmentRepository;
    protected BiometricRepository $biometricRepository;


    public function __construct(
        TimeEntriesRepository $timeEntryRepository,
        DtrRepository $dtrRepository,
        ScheduleRepository $scheduleRepository,
        AuditTrailService $auditTrailService,
        AttachmentRepository $attachmentRepository,
        BiometricRepository $biometricRepository
        )
    {
        $this->timeEntryRepository = $timeEntryRepository;
        $this->dtrRepository = $dtrRepository;
        $this->scheduleRepository = $scheduleRepository;
        $this->auditTrailService = $auditTrailService;
        $this->attachmentRepository = $attachmentRepository;
        $this->biometricRepository = $biometricRepository;
    }

    /**
     * Get all DTR corrections with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllDtrCorrections(array $params = []): LengthAwarePaginator|Collection
    {
        // Step 1: Define base validation rules (no operators yet)
        $baseRules = [
            'employee_id'     => 'nullable|string',
            'employee_name'   => 'nullable|string',
            'date_correction' => 'nullable|date_format:Y-m-d',
            'schedule_date'   => 'nullable|date_format:Y-m-d',
            'time_in'         => 'nullable|date_format:Y-m-d H:i:s',
            'break_in'        => 'nullable|date_format:H:i:s',
            'break_out'       => 'nullable|date_format:H:i:s',
            'time_out'        => 'nullable|date_format:Y-m-d H:i:s',
            'remarks'         => 'nullable|string',
            'reason'          => 'nullable|string',
            'status'          => 'nullable|string|in:pending,approved,disapproved',
            'page'            => 'nullable|integer|min:1',
            'limit'           => 'nullable|integer|min:1|max:1000',
        ];

        // Step 2: Merge in operator validation using your trait method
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
        \Log::info('DTR Correction filtering:', [
            'original_params' => $params,
            'validated' => $filters,
        ]);

        // Step 7: Fetch filtered DTR corrections
        return $this->dtrRepository->getDtrCorrections($filters, $page, $limit);
    }

    
   

    /**
     * Find a DTR correction by ID  
     * *
     * @param int $id ID of the DTR correction
     * @return DtrCorrection|null The found DTR correction or null if not found
     */
    public function findDtrById(int $id)
    {
        return $this->dtrRepository->findDtrById($id);
    }


    /*     * Create a new DTR correction
     *
     * @param array $data Data for the new DTR correction
     * @return DtrCorrection The created DTR correction entry
     * @throws InvalidArgumentException
     */
    public function createDtr(array $data): DtrCorrection
    {
        if (!isset($data['date_correction']) || $data['date_correction'] === null) {
            $data['date_correction'] = now()->format('Y-m-d');
        }

        if (!isset($data['created_by']) || $data['created_by'] === null) {
            $data['created_by'] = 'admin'; // Default to 'admin' if not provided
        }
        $validator = Validator::make($data, [
            'is_filing' => 'required|boolean',
            'employee_id' => 'required|string',
            'date_correction' => 'required|date_format:Y-m-d',
            'schedule_date' => 'required|date_format:Y-m-d',
            'time_in' => 'nullable|date_format:Y-m-d H:i:s',
            'break_in' => 'nullable|date_format:Y-m-d H:i:s',
            'break_out' => 'nullable|date_format:Y-m-d H:i:s',
            'time_out' => 'nullable|date_format:Y-m-d H:i:s',
            'remarks' => 'nullable|string',
            'reason' => 'required|string',
            'status' => 'nullable|string|in:pending,approved,rejected',
            'created_by' => 'required|string',
        ]);
        if (isset($data['time_in']) && $data['time_in'] !== null) {
            $data['time_in'] = Carbon::parse($data['time_in'])->format('Y-m-d H:i:s');
        }

        if (isset($data['time_out']) && $data['time_out'] !== null) {
            $data['time_out'] = Carbon::parse($data['time_out'])->format('Y-m-d H:i:s');
        }

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // if(isset($data['is_filing']) && !$data['is_filing']) {
        //    $data['is_final'] = true;
        // }

        

        //  if ($this->dtrRepository->findDtrByEmployeeAndDate($data)) {
        //     throw new InvalidArgumentException('A DTR correction for this employee on the specified schedule date already exists.');
        // }

        $dtrCorrection = $this->dtrRepository->createDtrCorrection($data);
        
        if(isset($data['is_filing']) && !$data['is_filing']) {
            $approvalData = [
                'employee_id' => $data['employee_id'],
                'schedule_date' => $data['schedule_date'],
                'biometric_id' => $this->biometricRepository->getBiometricIdByEmployeeId($data['employee_id']),
                'status' => 'approved',
            ];
            $this->approvalDtr($approvalData);
        }
       
        // Handle attachments if present using our reusable base service method
        if(isset($data['attachments']) && !empty($data['attachments'])) {
            \Log::info("Processing attachments for DTR correction ID: {$dtrCorrection->id}");
            
            try {
                // Use the base service method to process attachments
                $processedAttachments = $this->processModelAttachments(
                    $dtrCorrection->id,
                    is_array($data['attachments']) ? $data['attachments'] : [$data['attachments']],
                    $data['created_by'] ?? 'admin',
                    'dtr',
                    $this->attachmentRepository
                );
                
                \Log::info('Successfully processed ' . count($processedAttachments) . ' attachments for DTR correction');
            } catch (\Exception $e) {
                \Log::error('Error processing attachments: ' . $e->getMessage());
            }
        }
        // Log the creation in the audit trail
        $this->auditTrailService->log(
            'create',
            'dtr_correction',
            'create new dtr_correction',
            null,
            $dtrCorrection->toArray()
        );

        return $dtrCorrection;
    }


    /**
     * Update an existing DTR correction
     *
     * @param int $id ID of the DTR correction to update
     * @param array $data Data to update
     * @return DtrCorrection|null The updated DTR correction entry or null if not found
     * @throws InvalidArgumentException
     */
    public function updateDtr(int $id, array $data): ?DtrCorrection
    {
      
        $existingDtr = $this->dtrRepository->findDtrById($id);
        if (!$existingDtr) {
            throw new InvalidArgumentException('DTR entry not found.');
        }
        if($existingDtr->is_final){
            throw new InvalidArgumentException('Cannot update a finalized DTR entry.');
        }

        if($existingDtr->status == 'approved'){
            throw new InvalidArgumentException('Cannot update a approved DTR entry.');
        }

        $validator = Validator::make($data, [
            'employee_id' => 'nullable|string',
            'date_correction' => 'nullable|date_format:Y-m-d',
            'schedule_date' => 'nullable|date_format:Y-m-d',
            'time_in' => 'nullable|date_format:Y-m-d H:i:s',
            'break_in' => 'nullable|date_format:Y-m-d H:i:s',
            'break_out' => 'nullable|date_format:Y-m-d H:i:s',
            'time_out' => 'nullable|date_format:Y-m-d H:i:s',
            'remarks' => 'nullable|string',
            'reason' => 'nullable|string',
            'is_final' => 'nullable|boolean',
            'is_absent' => 'nullable|boolean',
            'status' => 'nullable|string|in:pending,approved,disapproved',
            'updated_by' => 'nullable|string',
        ]);
        if(isset($data['is_absent']) || isset($data['is_final'])) {
            $data['is_absent'] = filter_var($data['is_absent'], FILTER_VALIDATE_BOOLEAN);
            $data['is_final'] = filter_var($data['is_final'], FILTER_VALIDATE_BOOLEAN);
        }
        if (isset($data['is_absent']) && $data["is_absent"]) {
            $data['is_absent'] = filter_var($data['is_absent'], FILTER_VALIDATE_BOOLEAN);
            // If absent, force is_final = true
            if ($data['is_absent'] === true) {
                $data['status'] = 'ABS';
                $data['is_final'] = true;
                $timeEntries = $this->timeEntryRepository->getTimeEntryByScheduleAndEmployee($existingDtr->schedule_date, $existingDtr->employee_id);
                if(!empty($timeEntries)){
                    // echo 'here';
                    $timeEntries->time_in = null;     
                    $timeEntries->break_in = null;   
                    $timeEntries->break_out = null;   
                    $timeEntries->time_out = null;
                    $timeEntries->total_hours = 0;
                    $timeEntries->total_days = 0;
                    $timeEntries->remarks = 'ABS';
                    $timeEntries->status = 'R';
                    $timeEntries->save();
                }else{
                    $this->timeEntryRepository->createTimeEntry([
                        'employee_id' => $existingDtr->employee_id,
                        'schedule_id' => $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($existingDtr->employee_id, $existingDtr->schedule_date)->id,
                        'biometric_id' => $this->biometricRepository->getBiometricIdByEmployeeId($existingDtr->employee_id),
                        'dtr_id' => $existingDtr->id,
                        'time_in' => null,
                        'time_out' => null,
                        'break_in' => null,
                        'break_out' => null,
                        'created_by' => $data['updated_by'] ?? 'admin',
                        'updated_by' => $data['updated_by'] ?? 'admin',
                    ]);
                }
                
            } 
        }

        // if final
        // if ($data["is_final"] == true) {
        //     $data['status'] = 'approved';
        // }

        if (isset($data["status"]) && $data["status"] == 'approved') {
       
            // $data['is_final'] = filter_var($data['is_final'], FILTER_VALIDATE_BOOLEAN);
            $timeEntries = $this->timeEntryRepository->getTimeEntryByScheduleAndEmployee($existingDtr->schedule_date, $existingDtr->employee_id);
        //    echo json_encode($timeEntries);
            if(!empty($timeEntries)){
                // echo json_encode($existingDtr);
                // Format time values properly before saving
                if (isset($data['time_in'])) {
                    echo "here";
                    $timeEntries->time_in = Carbon::parse($data['time_in'])->format('Y-m-d H:i:s');
                }else{
                    // echo "there";
                    $timeEntries->time_in = $existingDtr->time_in ? Carbon::parse($existingDtr->time_in)->format('Y-m-d H:i:s') : $timeEntries->time_in;
                }
                if (isset($data['break_in'])) {
                    $timeEntries->break_in = Carbon::parse($data['break_in'] ?? $existingDtr->break_in)->format('Y-m-d H:i:s');
                }else{
                    $timeEntries->break_in = $existingDtr->break_in ? Carbon::parse($existingDtr->break_in)->format('Y-m-d H:i:s') : $timeEntries->break_in;
                }
                if (isset($data['break_out'])) {
                    $timeEntries->break_out = Carbon::parse($data['break_out'] ?? $existingDtr->break_out)->format('Y-m-d H:i:s');
                }else{
                    $timeEntries->break_out = $existingDtr->break_out ? Carbon::parse($existingDtr->break_out)->format('Y-m-d H:i:s') : $timeEntries->break_out;
                }
                if (isset($data['time_out'])) {
                    $timeEntries->time_out = Carbon::parse($data['time_out'] ?? $existingDtr->time_out)->format('Y-m-d H:i:s');
                }else{
                    $timeEntries->time_out = $existingDtr->time_out ? Carbon::parse($existingDtr->time_out)->format('Y-m-d H:i:s') : $timeEntries->time_out;
                }
                
                $timeEntries->dtr_id = $existingDtr->id;
                $timeEntries->biometric_id = $this->biometricRepository->getBiometricIdByEmployeeId($existingDtr->employee_id);
                // Convert the TimeEntries object to an array before passing it to createTimeEntry
                $this->timeEntryRepository->createTimeEntry($timeEntries->toArray());
                // $timeEntries->save();
            }else{
                // Format entry data with proper date-time values
                $entryData = [
                    'employee_id' => $existingDtr->employee_id,
                    'schedule_id' => $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($existingDtr->employee_id, $existingDtr->schedule_date)->id,
                    'biometric_id' => $this->biometricRepository->getBiometricIdByEmployeeId($existingDtr->employee_id),
                    'dtr_id' => $existingDtr->id,
                    'created_by' => $data['updated_by'] ?? 'admin',
                    'updated_by' => $data['updated_by'] ?? 'admin',
                ];
                
                // Format time values properly with schedule_date
                if (isset($data['time_in'])) {
                    $entryData['time_in'] = Carbon::parse($data['time_in'])->format('Y-m-d H:i:s');
                } else if ($existingDtr->time_in) {
                    $entryData['time_in'] = Carbon::parse($existingDtr->time_in)->format('Y-m-d H:i:s');
                }
                
                if (isset($data['break_in'])) {
                    $entryData['break_in'] = Carbon::parse($data['break_in'])->format('Y-m-d H:i:s');
                } else if ($existingDtr->break_in) {
                    $entryData['break_in'] = Carbon::parse($existingDtr->break_in)->format('Y-m-d H:i:s');
                }
                
                if (isset($data['break_out'])) {
                    $entryData['break_out'] = Carbon::parse($data['break_out'])->format('Y-m-d H:i:s');
                } else if ($existingDtr->break_out) {
                    $entryData['break_out'] = Carbon::parse($existingDtr->break_out)->format('Y-m-d H:i:s');
                }
                
                if (isset($data['time_out'])) {
                    $entryData['time_out'] = Carbon::parse($data['time_out'])->format('Y-m-d H:i:s');
                } else if ($existingDtr->time_out) {
                    $entryData['time_out'] = Carbon::parse($existingDtr->time_out)->format('Y-m-d H:i:s');
                }
                if(isset($data['status'])){
                    $entryData['status'] = $data['status'];
                }
                
                $this->timeEntryRepository->createTimeEntry($entryData);
            }
        }

        

        if (isset($data['time_in']) && $data['time_in'] !== null) {
            if (!isset($data['schedule_date']) || $data['schedule_date'] === null) {
                $data['schedule_date'] = $existingDtr->schedule_date;
            }
            $data['time_in'] = Carbon::parse($data['time_in'])->format('Y-m-d H:i:s');
        }

        if (isset($data['time_out']) && $data['time_out'] !== null) {
            if (!isset($data['schedule_date']) || $data['schedule_date'] === null) {
                $data['schedule_date'] = $existingDtr->schedule_date;
            }
            $data['time_out'] = Carbon::parse($data['time_out'])->format('Y-m-d H:i:s');
        }

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $oldValues = $existingDtr->toArray();


        $updatedDtr = $this->dtrRepository->updateDtrCorrection($id, $data);

        // Log the update in the audit trail
        $this->auditTrailService->log(
            'update',
            'dtr_correction',
            'Updated dtr_correction with ID: ' . $id,
            $oldValues,
            $updatedDtr ? $updatedDtr->toArray() : null
        );
        return $updatedDtr;

    }


    /*     * Delete a DTR correction by ID
     *
     * @param int $id ID of the DTR correction to delete
     * @return bool True if deletion was successful, false otherwise
     * @throws InvalidArgumentException
     */
    public function deleteDtr(int $id): bool
    {
        $existingDtr = $this->dtrRepository->findDtrById($id);
        if (!$existingDtr) {
            throw new InvalidArgumentException('DTR entry not found.');
        }

        // Log the deletion in the audit trail
        $this->auditTrailService->log(
            'delete',
            'dtr_correction',
            'Deleted dtr_correction with ID: ' . $id,
            $existingDtr->toArray(),
            null
        );

        return $this->dtrRepository->deleteDtrCorrection($id);
    }


    /**
     * update the status of a DTR correction
     * *
     * @params array $data Data to update
     * @return DtrCorrection|null The updated DTR correction entry or null if not found
     */

     public function approvalDtr(array $data): ?DtrCorrection
     {
        if (!isset($data['employee_id']) || $data['employee_id'] === null) {
            throw new InvalidArgumentException('Employee ID is required.');
        }
        if (!isset($data['schedule_date']) || $data['schedule_date'] === null) {
            throw new InvalidArgumentException('Schedule date  is required.');
        }

        if (!isset($data['status']) || $data['status'] === null) {
            throw new InvalidArgumentException('Status is required.');
        }

         $existingDtr = $this->dtrRepository->findDtrByEmployeeAndDate($data);
        if (!$existingDtr) {
            throw new InvalidArgumentException('DTR entry not found.');
        }
        if($existingDtr->is_final){
            throw new InvalidArgumentException('Cannot update a finalized DTR entry.');
        }
        

        $validator = Validator::make($data, [
            'status' => 'required|string|in:approved,rejected',
            'updated_by' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $oldValues = $existingDtr->toArray();
        // Get the ID whether $existingDtr is an object or array
        $dtrId = is_object($existingDtr) ? $existingDtr->id : ($existingDtr['id'] ?? null);
        // echo "DTR ID: " . $dtrId . "\n"; // Debugging line
        if (!$dtrId) {
            throw new \InvalidArgumentException("Could not determine the DTR correction ID");
        }

        $updatedDtr = $this->dtrRepository->updateDtrCorrection($dtrId, [
            'status' => $data['status'],
            'updated_by' => $data['updated_by'] ?? 'admin',
        ]);

        // Log the update in the audit trail
        $this->auditTrailService->log(
            'update',
            'dtr_correction',
            'Updated dtr_correction status with ID: ' . $dtrId,
            $oldValues,
            $updatedDtr ? $updatedDtr->toArray() : null
        );
        if($data['status'] === 'approved'){
        
            // get schedule id
            $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($data['employee_id'], $data['schedule_date']);
            if (!$schedule) {
                throw new InvalidArgumentException('Schedule not found for the given employee and date.');
            }
            $timeEntryData = [
                'employee_id' => $existingDtr->employee_id,
                'biometric_id' => $data['biometric_id'],
                'schedule_id' => $schedule->id,
                "dtr_id" => $updatedDtr->id,
                'created_by' => $data['updated_by'] ?? 'admin',
                'updated_by' => $data['updated_by'] ?? 'admin',
            ];
            
            // Only add fields that have values
            if (!empty($updatedDtr->time_in)) {
                $timeEntryData['time_in'] = $updatedDtr->time_in;
            }
            
            if (!empty($updatedDtr->time_out)) {
                $timeEntryData['time_out'] = $updatedDtr->time_out;
            }
            
            if (!empty($updatedDtr->break_in)) {
                $timeEntryData['break_in'] = $updatedDtr->break_in;
            }
            
            if (!empty($updatedDtr->break_out)) {
                $timeEntryData['break_out'] = $updatedDtr->break_out;
            }
            $this->timeEntryRepository->createTimeEntry($timeEntryData);
        }
        return $updatedDtr;
     }


    //* get DTR correction by employee and month
    public function getDtrByEmployeeAndMonth(array $data)
    {
        if (!isset($data['employee_id']) || $data['employee_id'] === null) {
            throw new InvalidArgumentException('Employee ID is required.');
        }
        if (!isset($data['month']) || $data['month'] === null) {
            throw new InvalidArgumentException('Month  is required.');
        }

        $validator = Validator::make($data, [
            'employee_id' => 'required|string',
            'month' => 'required|date_format:Y-m',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // $page = $data['page'] ?? 1;
        // $limit = $data['limit'] ?? 100;

        return $this->scheduleRepository->getSchedulesByEmployeeAndMonth($data['employee_id'], $data['month']);

    }


    /**
     * get csc dtr form
     * @param array $data
     * @return array
     */
    /**
     * Generate CSC DTR form data with late, overtime, and undertime calculations
     * 
     * @param array $data Parameters containing employee_id and month
     * @return array The formatted DTR data for CSC form
     * @throws InvalidArgumentException
     */
    public function generateCscDtrForm(array $data)
    {
        if (!isset($data['employee_id']) || empty($data['employee_id'])) {
            throw new InvalidArgumentException('Employee ID(s) are required.');
        }
        if (!isset($data['month']) || $data['month'] === null) {
            throw new InvalidArgumentException('Month is required.');
        }

        // Accept JSON array or plain array
        $employeeIds = is_array($data['employee_id'])
            ? $data['employee_id']
            : json_decode($data['employee_id'], true);

        if (!is_array($employeeIds) || empty($employeeIds)) {
            throw new InvalidArgumentException('Invalid employee_id format. Must be an array.');
        }

        $validator = Validator::make($data, [
            'month' => 'required|date_format:Y-m',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $results = [];

        foreach ($employeeIds as $employeeId) {
            // Fetch employee’s schedules for the given month
            $schedules = $this->scheduleRepository->getSchedulesByEmployeeAndMonth($employeeId, $data['month']);

            $dailyEntries = [];
            $totalLateMinutes = 0;
            $totalUndertimeMinutes = 0;
            $totalOvertimeMinutes = 0;

            foreach ($schedules as $schedule) {
                $timeEntry = $schedule->timeEntries->first();
                $shift = $schedule->shift;
                $lateMinutes = $undertimeMinutes = $overtimeMinutes = 0;
                $lateFormatted = $undertimeFormatted = $overtimeFormatted = null;
                $totalHours = 0;
                $payableHours = $shift->min_work_hours ?? 0;
                $remarks = $timeEntry->remarks ?? null;
                $status = $timeEntry->status ?? null;

                if ($timeEntry && $shift) {
                    if ($timeEntry->time_in && $timeEntry->time_out ) {
                        $timeIn = Carbon::parse($timeEntry->time_in);
                        $timeOut = Carbon::parse($timeEntry->time_out);
                        if ($timeOut->lt($timeIn)) {
                            $timeOut->addDay();
                        }

                        // Calculate total hours on-the-fly with correct break logic
                        $totalHours = $timeIn->diffInMinutes($timeOut) / 60;
                        
                        // Determine if break should be deducted
                        $deductBreak = !$shift->is_no_break;
                        
                        // Check if employee worked through the break period
                        if ($deductBreak && $shift->break_in && $shift->break_out) {
                            $breakStart = Carbon::parse($schedule->schedule_date . ' ' . $shift->break_out); // break_out is actually start
                            $breakEnd = Carbon::parse($schedule->schedule_date . ' ' . $shift->break_in);     // break_in is actually end
                            
                            // Don't deduct break if:
                            // 1. Employee left before or during break (time_out <= break_end), OR
                            // 2. Employee arrived at or after break ended (time_in >= break_end)
                            if ($timeOut->lte($breakEnd) || $timeIn->gte($breakEnd)) {
                                $deductBreak = false;
                            }
                        }
                        
                        // Deduct 1 hour for break if applicable
                        if ($deductBreak) {
                            $totalHours -= 1;
                        }
                        
                        // Ensure non-negative
                        $totalHours = max(0, round($totalHours, 2));

                        $actualTimeIn = Carbon::parse($timeEntry->time_in);
                        $actualTimeOut = Carbon::parse($timeEntry->time_out);
                        $maxTimeIn = $shift->max_time_in
                            ? Carbon::parse($schedule->schedule_date . ' ' . $shift->max_time_in)
                            : Carbon::parse($schedule->schedule_date . ' ' . $shift->time_in);
                        
                        // Get break times if shift has breaks
                        $breakStart = null;
                        $breakEnd = null;
                        if (!$shift->is_no_break && $shift->break_in && $shift->break_out) {
                            $breakStart = Carbon::parse($schedule->schedule_date . ' ' . $shift->break_out);
                            $breakEnd = Carbon::parse($schedule->schedule_date . ' ' . $shift->break_in);
                        }
                        
                        // Late calculation - skip if CTO or leave
                        if ($actualTimeIn->gt($maxTimeIn) && !$timeEntry->cto_id && !$timeEntry->leave_id) {
                            $lateMinutes = $maxTimeIn->diffInMinutes($actualTimeIn);
                            
                            \Log::info('Late calculation', [
                                'schedule_date' => $schedule->schedule_date,
                                'max_time_in' => $maxTimeIn->format('Y-m-d H:i:s'),
                                'actual_time_in' => $actualTimeIn->format('Y-m-d H:i:s'),
                                'initial_late_minutes' => $lateMinutes,
                                'has_break' => !$shift->is_no_break,
                                'break_start' => $breakStart ? $breakStart->format('H:i:s') : null,
                                'break_end' => $breakEnd ? $breakEnd->format('H:i:s') : null,
                            ]);
                            
                            // If employee came in during or after break time, exclude break duration from late calculation
                            if ($breakStart && $breakEnd) {
                                // Check if max_time_in is before break starts and actual time_in is during/after break
                                if ($maxTimeIn->lt($breakStart)) {
                                    // If came in during break (after break started but before/at break end)
                                    if ($actualTimeIn->gte($breakStart) && $actualTimeIn->lte($breakEnd)) {
                                        // They're late from max_time_in to break start only (exclude the break)
                                        $lateMinutes = $maxTimeIn->diffInMinutes($breakStart);
                                        \Log::info('Came in during break - adjusted late', ['late_minutes' => $lateMinutes]);
                                    }
                                    // If came in after break ended
                                    else if ($actualTimeIn->gt($breakEnd)) {
                                        // Calculate: (max_time_in to break_start) + (break_end to actual_time_in)
                                        $lateBeforeBreak = $maxTimeIn->diffInMinutes($breakStart);
                                        $lateAfterBreak = $breakEnd->diffInMinutes($actualTimeIn);
                                        $lateMinutes = $lateBeforeBreak + $lateAfterBreak;
                                        \Log::info('Came in after break - adjusted late', [
                                            'late_before_break' => $lateBeforeBreak,
                                            'late_after_break' => $lateAfterBreak,
                                            'total_late_minutes' => $lateMinutes
                                        ]);
                                    }
                                    // If came in between max_time_in and break_start (normal late, no break adjustment needed)
                                    else {
                                        \Log::info('Came in before break - no adjustment', ['late_minutes' => $lateMinutes]);
                                    }
                                } else {
                                    \Log::info('max_time_in is not before break_start - no break adjustment applied');
                                }
                            }
                            
                            $totalLateMinutes += $lateMinutes;
                            $lateFormatted = $this->formatMinutesToHoursAndMinutes($lateMinutes);
                        }
                        
                        // undertime calculation
                        $undertimeMinutes = 0;
                        
                        // Check CTO undertime: if CTO total hours > actual hours worked
                        if ($timeEntry->cto_id) {
                            $cto = CompensatoryTimeOff::find($timeEntry->cto_id);
                            if ($cto && (float)$cto->total_hours > $timeEntry->total_hours) {
                                $undertimeMinutes = ($cto->total_hours - $timeEntry->total_hours) * 60;
                            }
                        }
                        // Check leave undertime: if half-day leave and actual hours < leave hours
                        else if ($timeEntry->leave_id) {
                            $leave = Leave::find($timeEntry->leave_id);
                            if ($leave && $leave->is_half_day && (float)$timeEntry->total_hours < $leave->total_hours) {
                                $undertimeMinutes = ($leave->total_hours - $timeEntry->total_hours) * 60;
                            }
                        }
                        // Regular undertime calculation for non-CTO/leave entries
                        else {
                            if (isset($shift->time_out) && $actualTimeOut) {
                                // If met min hours but left early from shift end time
                                $expectedTimeOut = Carbon::parse($schedule->schedule_date . ' ' . $shift->time_out);
                                
                                // If actual time out is before expected time out, calculate undertime
                                if ($actualTimeOut->lt($expectedTimeOut) && !$shift->is_gliding) {
                                    $undertimeMinutes = $actualTimeOut->diffInMinutes($expectedTimeOut);
                                    
                                    \Log::info('Undertime calculation (fixed schedule)', [
                                        'schedule_date' => $schedule->schedule_date,
                                        'actual_time_out' => $actualTimeOut->format('Y-m-d H:i:s'),
                                        'expected_time_out' => $expectedTimeOut->format('Y-m-d H:i:s'),
                                        'initial_undertime_minutes' => $undertimeMinutes,
                                        'has_break' => !$shift->is_no_break,
                                        'break_start' => $breakStart ? $breakStart->format('H:i:s') : null,
                                        'break_end' => $breakEnd ? $breakEnd->format('H:i:s') : null,
                                    ]);
                                    
                                    // If employee left during or before break time, exclude break duration from undertime calculation
                                    if ($breakStart && $breakEnd) {
                                        // Check if actual_time_out is before expected_time_out and break exists in between
                                        if ($actualTimeOut->lt($expectedTimeOut)) {
                                            // If left before break started
                                            if ($actualTimeOut->lte($breakStart)) {
                                                // They left before break, undertime is: actual_time_out to expected_time_out minus break duration
                                                $undertimeWithoutBreak = $actualTimeOut->diffInMinutes($breakStart);
                                                $undertimeAfterBreak = $breakEnd->diffInMinutes($expectedTimeOut);
                                                $undertimeMinutes = $undertimeWithoutBreak + $undertimeAfterBreak;
                                                \Log::info('Left before break - adjusted undertime', [
                                                    'undertime_before_break' => $undertimeWithoutBreak,
                                                    'undertime_after_break' => $undertimeAfterBreak,
                                                    'total_undertime_minutes' => $undertimeMinutes
                                                ]);
                                            }
                                            // If left during break (after break started but before/at break end)
                                            else if ($actualTimeOut->gt($breakStart) && $actualTimeOut->lte($breakEnd)) {
                                                // They left during break, undertime is: break_end to expected_time_out only
                                                $undertimeMinutes = $breakEnd->diffInMinutes($expectedTimeOut);
                                                \Log::info('Left during break - adjusted undertime', ['undertime_minutes' => $undertimeMinutes]);
                                            }
                                            // If left after break but before expected time out
                                            else if ($actualTimeOut->gt($breakEnd)) {
                                                // Normal case: calculate from actual_time_out to expected_time_out (no break adjustment needed)
                                                $undertimeMinutes = $actualTimeOut->diffInMinutes($expectedTimeOut);
                                                \Log::info('Left after break - no adjustment', ['undertime_minutes' => $undertimeMinutes]);
                                            }
                                        }
                                    }
                                }
                                // For gliding/flexible schedules, only calculate undertime if didn't meet minimum work hours
                                else if ($shift->is_gliding && isset($shift->min_work_hours) && $actualTimeOut->lt($expectedTimeOut)) {
                                    if ($totalHours < $shift->min_work_hours) {
                                        // Calculate undertime based on shortfall from minimum required hours
                                       $undertimeMinutes = $actualTimeOut->diffInMinutes($expectedTimeOut);
                                        
                                        \Log::info('Undertime calculation (gliding schedule)', [
                                            'schedule_date' => $schedule->schedule_date,
                                            'total_hours' => $totalHours,
                                            'min_work_hours' => $shift->min_work_hours,
                                            'undertime_minutes' => $undertimeMinutes,
                                        ]);
                                    }
                                }
                            }
                        }
                        
                        // Add to total and format if undertime exists
                        if ($undertimeMinutes > 0) {
                            $totalUndertimeMinutes += $undertimeMinutes;
                            $undertimeFormatted = $this->formatMinutesToHoursAndMinutes($undertimeMinutes);
                        }
                        
                        // overtime calculation
                        if ($totalHours > $shift->min_work_hours && $timeEntry->overtime_id) {
                            $overtimeMinutes = ($totalHours - $shift->min_work_hours) * 60;
                            $totalOvertimeMinutes += $overtimeMinutes;
                            $overtimeFormatted = $this->formatMinutesToHoursAndMinutes($overtimeMinutes);
                        }
                         if($timeEntry->overtime_id && $status == 'N'){
                            $overtimeMinutes = $totalHours * 60;
                            $totalOvertimeMinutes += $overtimeMinutes;
                            $overtimeFormatted = $this->formatMinutesToHoursAndMinutes($overtimeMinutes);
                        }
                    }
                }

                $dailyEntries[] = [
                    'shift' => $schedule->shift->description ?? null,
                    'schedule_date' => $schedule->schedule_date,
                    'time_in' => $timeEntry->time_in ?? null,
                    'break_out' => $timeEntry->break_out ?? null,
                    'break_in' => $timeEntry->break_in ?? null,
                    'time_out' => $timeEntry->time_out ?? null,
                    'late' => $lateMinutes > 0 ? [
                        'minutes' => $lateMinutes,
                        'formatted' => $lateFormatted,
                    ] : null,
                    'undertime' => $undertimeMinutes > 0 ? [
                        'minutes' => $undertimeMinutes,
                        'formatted' => $undertimeFormatted,
                    ] : null,
                    'overtime' => $overtimeMinutes > 0 ? [
                        'minutes' => $overtimeMinutes,
                        'formatted' => $overtimeFormatted,
                    ] : null,
                    'total_hours' => $totalHours,
                    'payable_hours' => $payableHours,
                    'remarks' => $remarks,
                    'status' => $status,
                ];
            }

            $totalHoursWorked = collect($dailyEntries)->sum('total_hours');

            $results[] = [
                'employee_id' => $employeeId,
                'month' => $data['month'],
                'daily_entries' => $dailyEntries,
                'summary' => [
                    'total_days' => count($dailyEntries),
                    'present_days' => collect($dailyEntries)->filter(fn($entry) =>
                        $entry['status'] !== 'ABS' && $entry['time_in'] !== null
                    )->count(),
                    'absent_days' => collect($dailyEntries)->filter(fn($entry) =>
                        $entry['status'] === 'ABS' || $entry['time_in'] === null
                    )->count(),
                    'total_hours_worked' => $totalHoursWorked,
                    'total_late' => [
                        'minutes' => $totalLateMinutes,
                        'formatted' => $this->formatMinutesToHoursAndMinutes($totalLateMinutes),
                    ],
                    'total_undertime' => [
                        'minutes' => $totalUndertimeMinutes,
                        'formatted' => $this->formatMinutesToHoursAndMinutes($totalUndertimeMinutes),
                    ],
                    'total_overtime' => [
                        'minutes' => $totalOvertimeMinutes,
                        'formatted' => $this->formatMinutesToHoursAndMinutes($totalOvertimeMinutes),
                    ],
                ],
            ];
        }

        return $results;
    }

    
    /**
     * Generate CSV table from CSC DTR form data
     * 
     * @param array $data Parameters containing employee_id and month
     * @return string CSV content
     * @throws InvalidArgumentException
     */
    public function generateCscDtrCsv(array $data): string
    {
        // Get the DTR data first
        $dtrData = $this->generateCscDtrForm($data);
        
        $csvLines = [];
        
        foreach ($dtrData as $employeeData) {
            // Add employee header
            $csvLines[] = "Employee ID: {$employeeData['employee_id']}";
            $csvLines[] = "Month: {$employeeData['month']}";
            $csvLines[] = "";
            
            // Add table headers
            $csvLines[] = "Day,A.M. Arrival,A.M. Departure,P.M. Arrival,P.M. Departure,Late Hours,Late Minutes,Undertime Hours,Undertime Minutes,Remarks,Shift";
            
            // Add daily entries
            foreach ($employeeData['daily_entries'] as $entry) {
                     
                // Extract day number from schedule_date
                $day = Carbon::parse($entry['schedule_date'])->day;
                
           
                
                $timeIn = $entry['time_in'] ? Carbon::parse($entry['time_in'])->format('h:i A') : '-';
                $breakOut = $entry['break_out'] ? Carbon::parse($entry['break_out'])->format('h:i A') : '-';
                $breakIn = $entry['break_in'] ? Carbon::parse($entry['break_in'])->format('h:i A') : '-';
                $timeOut = $entry['time_out'] ? Carbon::parse($entry['time_out'])->format('h:i A') : '-';
                
                // Parse late
                $lateHours = '00';
                $lateMinutes = '00';
                if ($entry['late']) {
                    $lateHours = str_pad(floor($entry['late']['minutes'] / 60), 2, '0', STR_PAD_LEFT);
                    $lateMinutes = str_pad($entry['late']['minutes'] % 60, 2, '0', STR_PAD_LEFT);
                }
                
                // Parse undertime
                $undertimeHours = '00';
                $undertimeMinutes = '00';
                if ($entry['undertime']) {
                    $undertimeHours = str_pad(floor($entry['undertime']['minutes'] / 60), 2, '0', STR_PAD_LEFT);
                    $undertimeMinutes = str_pad($entry['undertime']['minutes'] % 60, 2, '0', STR_PAD_LEFT);
                }
                
                // Check for remarks
                $remarks = '';
                if ($entry['status'] === 'ABS' || $entry['remarks'] === 'ABS') {
                    $remarks = 'ABS';
                } elseif ($entry['remarks']) {
                    $remarks = $entry['remarks'];
                }
                // Get shift description
                $shiftDescription = $entry['shift'] ?? '-';
                
                $csvLines[] = "$day,$timeIn,$breakOut,$breakIn,$timeOut,$lateHours,$lateMinutes,$undertimeHours,$undertimeMinutes,$remarks,$shiftDescription";
            }
            
            // Add summary
            $csvLines[] = "";
            $csvLines[] = "Summary";
            $csvLines[] = "Total Days,{$employeeData['summary']['total_days']}";
            $csvLines[] = "Present Days,{$employeeData['summary']['present_days']}";
            $csvLines[] = "Absent Days,{$employeeData['summary']['absent_days']}";
            $csvLines[] = "Total Hours Worked,{$employeeData['summary']['total_hours_worked']}";
            $csvLines[] = "Total Late,{$employeeData['summary']['total_late']['formatted']}";
            $csvLines[] = "Total Undertime,{$employeeData['summary']['total_undertime']['formatted']}";
            $csvLines[] = "";
            $csvLines[] = "----------------------------------------";
            $csvLines[] = "";
        }
        
        return implode("\n", $csvLines);
    }

    
    /**
     * Format minutes to hours and minutes string in format "00:00"
     * 
     * @param int $totalMinutes
     * @return string
     */
    private function formatMinutesToHoursAndMinutes(int $totalMinutes): string
    {
        if ($totalMinutes <= 0) {
            return "00:00";
        }
        
        $hours = floor($totalMinutes / 60);
        $minutes = $totalMinutes % 60;
        
        return sprintf("%02d:%02d", $hours, $minutes);
    }


    // finalize DTR correction
    public function finalizeDtr(array $data): array
    {
        if (!isset($data['id']) || empty($data['id'])) {
            throw new InvalidArgumentException('DTR ID(s) are required.');
        }

        // Normalize ID input - accept single ID, array, or JSON string
        $ids = $data['id'];
        if (is_string($ids)) {
            $decoded = json_decode($ids, true);
            $ids = is_array($decoded) ? $decoded : [$ids];
        } elseif (!is_array($ids)) {
            $ids = [$ids];
        }

        if (empty($ids)) {
            throw new InvalidArgumentException('At least one DTR ID is required.');
        }

        $updatedBy = $data['updated_by'] ?? 'admin';
        $results = [
            'success' => [],
            'failed' => [],
            'total' => count($ids),
        ];

        foreach ($ids as $id) {
            try {
                $existingDtr = $this->dtrRepository->findDtrById($id);
                
                if (!$existingDtr) {
                    $results['failed'][] = [
                        'id' => $id,
                        'error' => 'DTR entry not found.',
                    ];
                    continue;
                }

                if ($existingDtr->is_final) {
                    $results['failed'][] = [
                        'id' => $id,
                        'error' => 'DTR entry is already finalized.',
                    ];
                    continue;
                }

                $oldValues = $existingDtr->toArray();

                // Update the DTR to finalized
                $updatedDtr = $this->dtrRepository->updateDtrCorrection($id, [
                    'is_final' => true,
                    'updated_by' => $updatedBy,
                ]);

                if ($updatedDtr) {
                    // Log the update in the audit trail
                    $this->auditTrailService->log(
                        'finalize',
                        'dtr_correction',
                        'Finalized DTR correction with ID: ' . $id,
                        $oldValues,
                        $updatedDtr->toArray()
                    );

                    $results['success'][] = [
                        'id' => $id,
                        'employee_id' => $updatedDtr->employee_id,
                        'schedule_date' => $updatedDtr->schedule_date,
                        'message' => 'DTR successfully finalized.',
                    ];
                } else {
                    $results['failed'][] = [
                        'id' => $id,
                        'error' => 'Failed to update DTR entry.',
                    ];
                }
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'id' => $id,
                    'error' => $e->getMessage(),
                ];
                \Log::error("Error finalizing DTR ID {$id}: " . $e->getMessage());
            }
        }

        return $results;
    }

    // mark as absent
    public function markDtrAsAbsence(array $data): array
    {
        if (!isset($data['employee_id']) || empty($data['employee_id'])) {
            throw new InvalidArgumentException('Employee ID(s) are required.');
        }

        if (!isset($data['schedule_date']) || empty($data['schedule_date'])) {
            throw new InvalidArgumentException('Schedule date is required.');
        }

        // Normalize employee_id input - accept single ID, array, or JSON string
        $employeeIds = $data['employee_id'];
        if (is_string($employeeIds)) {
            $decoded = json_decode($employeeIds, true);
            $employeeIds = is_array($decoded) ? $decoded : [$employeeIds];
        } elseif (!is_array($employeeIds)) {
            $employeeIds = [$employeeIds];
        }

        if (empty($employeeIds)) {
            throw new InvalidArgumentException('At least one Employee ID is required.');
        }

        $validator = Validator::make($data, [
            'schedule_date' => 'required|date_format:Y-m-d',
            'updated_by' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $updatedBy = $data['updated_by'] ?? 'admin';
        $scheduleDate = $data['schedule_date'];
        
        $results = [
            'success' => [],
            'failed' => [],
            'total' => count($employeeIds),
        ];

        foreach ($employeeIds as $employeeId) {
            try {
                // Find DTR correction for this employee and date
                $existingDtr = $this->dtrRepository->findDtrByEmployeeAndDate([
                    'employee_id' => $employeeId,
                    'schedule_date' => $scheduleDate,
                ]);

                // If no DTR exists, create one
                if (!$existingDtr) {
                    try {
                        $existingDtr = $this->dtrRepository->createDtrCorrection([
                            'employee_id' => $employeeId,
                            'schedule_date' => $scheduleDate,
                            'date_correction' => now()->format('Y-m-d'),
                            'reason' => 'Marked as absent',
                            'status' => 'approved',
                            'is_absent' => true,
                            'is_final' => true,
                            // 'is_filing' => false,
                            'created_by' => $updatedBy,
                            'updated_by' => $updatedBy,
                        ]);
                        
                        \Log::info("Created new DTR correction for absent employee", [
                            'employee_id' => $employeeId,
                            'schedule_date' => $scheduleDate,
                            'dtr_id' => $existingDtr->id
                        ]);
                    } catch (\Exception $e) {
                        $results['failed'][] = [
                            'employee_id' => $employeeId,
                            'schedule_date' => $scheduleDate,
                            'error' => 'Failed to create DTR entry: ' . $e->getMessage(),
                        ];
                        continue;
                    }
                }

                $oldValues = $existingDtr->toArray();
                $dtrId = is_object($existingDtr) ? $existingDtr->id : ($existingDtr['id'] ?? null);

                if (!$dtrId) {
                    $results['failed'][] = [
                        'employee_id' => $employeeId,
                        'schedule_date' => $scheduleDate,
                        'error' => 'Could not determine DTR correction ID.',
                    ];
                    continue;
                }

                // Update DTR correction to mark as absent (skip if already marked)
                $updatedDtr = $existingDtr;
                $wasAlreadyAbsent = $existingDtr->is_absent && $existingDtr->is_final;
                
                if (!$wasAlreadyAbsent) {
                    $updatedDtr = $this->dtrRepository->updateDtrCorrection($dtrId, [
                        'status' => 'ABS',
                        'is_absent' => true,
                        'is_final' => true,
                        'updated_by' => $updatedBy,
                    ]);

                    if (!$updatedDtr) {
                        $results['failed'][] = [
                            'employee_id' => $employeeId,
                            'schedule_date' => $scheduleDate,
                            'error' => 'Failed to update DTR correction.',
                        ];
                        continue;
                    }
                }

                // Update or create time entry
                $timeEntries = $this->timeEntryRepository->getTimeEntryByScheduleAndEmployee($scheduleDate, $employeeId);
                // echo json_encode($timeEntries);
                if (!empty($timeEntries)) {
                    // Update existing time entry
                    $timeEntries->time_in = null;
                    $timeEntries->break_in = null;
                    $timeEntries->break_out = null;
                    $timeEntries->time_out = null;
                    $timeEntries->total_hours = 0;
                    $timeEntries->total_days = 0;
                    $timeEntries->remarks = 'ABS';
                    $timeEntries->status = 'R';
                    $timeEntries->dtr_id = $dtrId;
                    $timeEntries->save();
                } else {
                    // Create new time entry
                    $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($employeeId, $scheduleDate);
                    
                    if (!$schedule) {
                        $results['failed'][] = [
                            'employee_id' => $employeeId,
                            'schedule_date' => $scheduleDate,
                            'error' => 'Schedule not found for this employee and date.',
                        ];
                        continue;
                    }

                    $this->timeEntryRepository->createTimeEntry([
                        'employee_id' => $employeeId,
                        'schedule_id' => $schedule->id,
                        'biometric_id' => $this->biometricRepository->getBiometricIdByEmployeeId($employeeId),
                        'dtr_id' => $dtrId,
                        'time_in' => null,
                        'time_out' => null,
                        'break_in' => null,
                        'break_out' => null,
                        'total_hours' => 0,
                        'total_days' => 0,
                        'remarks' => 'ABS',
                        'status' => 'R',
                        'created_by' => $updatedBy,
                        'updated_by' => $updatedBy,
                    ]);
                }

                // Log the update in the audit trail
                $this->auditTrailService->log(
                    'mark_absent',
                    'dtr_correction',
                    'Marked employee as absent for DTR ID: ' . $dtrId,
                    $oldValues,
                    $updatedDtr->toArray()
                );

                $results['success'][] = [
                    'employee_id' => $employeeId,
                    'schedule_date' => $scheduleDate,
                    'dtr_id' => $dtrId,
                    'message' => $wasAlreadyAbsent 
                        ? 'Employee was already marked as absent. Time entry updated.' 
                        : 'Employee successfully marked as absent.',
                ];

            } catch (\Exception $e) {
                $results['failed'][] = [
                    'employee_id' => $employeeId,
                    'schedule_date' => $scheduleDate,
                    'error' => $e->getMessage(),
                ];
                \Log::error("Error marking employee {$employeeId} as absent on {$scheduleDate}: " . $e->getMessage());
            }
        }

        return $results;
    }
}