<?php
namespace App\Services;
use App\Traits\HasValidationRules;
use App\Repositories\OvertimeRepository;
use App\Repositories\BiometricRepository;
use App\Repositories\CompensatoryTimeOffListRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\TimeEntriesRepository;
use App\Repositories\ShiftRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Overtime;
use Carbon\Carbon;
use App\Helpers\DateHelper;
use Illuminate\Support\Facades\DB;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Collection;

class OvertimeService extends BaseService
{
    use HasValidationRules;
    protected OvertimeRepository $overtimeRepository;
    protected AuditTrailService $auditTrailService;
    protected CompensatoryTimeOffListRepository $compensatoryTimeOffListRepository;
    protected ScheduleRepository $scheduleRepository;
    protected TimeEntriesRepository $timeEntriesRepository;
    protected BiometricRepository $biometricRepository;
    protected ShiftRepository $shiftRepository;

    public function __construct(OvertimeRepository $overtimeRepository, AuditTrailService $auditTrailService, CompensatoryTimeOffListRepository $compensatoryTimeOffListRepository, ScheduleRepository $scheduleRepository, TimeEntriesRepository $timeEntriesRepository, BiometricRepository $biometricRepository, ShiftRepository $shiftRepository)
    {
        $this->overtimeRepository = $overtimeRepository;
        $this->auditTrailService = $auditTrailService;
        $this->compensatoryTimeOffListRepository = $compensatoryTimeOffListRepository;
        $this->scheduleRepository = $scheduleRepository;
        $this->timeEntriesRepository = $timeEntriesRepository;
        $this->biometricRepository = $biometricRepository;
        $this->shiftRepository = $shiftRepository;
    }

    // For Filing Authority to get all Overtime with filters
    public function getAllOvertimeForAuthority(array $params = []): LengthAwarePaginator|Collection
    {
        // Step 1: Define base validation rules
        $baseRules = [
            'employee_id'           => 'nullable|string',
            'date_filed'            => 'nullable|date_format:Y-m-d',
            'date_overtime'         => 'nullable|date_format:Y-m-d',
            'time_start'            => 'nullable|date_format:H:i:s',
            'time_end'              => 'nullable|date_format:H:i:s',
            'total_hours'           => 'nullable|numeric|min:0',
            'authorization_status'  => 'nullable|string',
            'reason'                => 'nullable|string',
            'page'                  => 'nullable|integer|min:1',
            'limit'                 => 'nullable|integer|min:1|max:1000',
        ];

        // Step 2: Merge operator validation dynamically
        $rules = $this->withOperators($baseRules);

        // Step 3: Validate parameters
        $validator = Validator::make($params, $rules);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Step 4: Extract validated data
        $filters = $validator->validated();

        // Step 6: Pagination defaults
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? null;

        // Step 7: Repository query
        return $this->overtimeRepository->getAllFilteredOvertimeAuthority($filters, $limit, $page);
    }
    // For Filing Authority to find Overtime by ID
    public function findOvertimeByIdForAuthority(int $id): ?Overtime
    {
        return $this->overtimeRepository->findOvertimeAuthorityById($id);
    }

    // For Filing Authority create
    public function createOvertimeAuthority(array $data): Overtime
    {
        // Basic validation for required fields
        $validator = Validator::make($data, [
            'employee_id' => 'required|array',
            'employee_id.*' => 'required|string',
            'date_filed' => 'required|date_format:Y-m-d',
            'date_overtime' => 'required|array',
            'date_overtime.*' => 'required|date_format:Y-m-d',
            'time_start' => 'required|date_format:H:i:s',
            'time_end' => 'required|date_format:H:i:s|after:time_start',
            'total_hours' => 'required|numeric|min:0',
            'reason' => 'nullable|string',
            'broken_date' => 'required|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Normalize employee IDs and overtime dates using helper
        $employeeIds = DateHelper::normalizeToArray($data['employee_id'] ?? []);
        $rawDates = DateHelper::normalizeToArray($data['date_overtime'] ?? []);
        $dates = DateHelper::parseAndFormatDates($rawDates);
        if (empty($dates)) {
            throw new InvalidArgumentException('date_overtime must contain at least one date');
        }
        $expandedDates = DateHelper::expandedDates($dates, ($data['broken_date'] ?? true));

        $lastCreated = null;

        // Create overtime entry for each employee and each date
        foreach ($employeeIds as $empId) {
            foreach ($expandedDates as $otDate) {

                $overtimeData = $data;
                // Ensure we set the specific employee and date for this record
                $overtimeData['employee_id'] = $empId;
                $overtimeData['date_overtime'] = $otDate;
                $overtimeData['with_authorization'] = true;
                $overtimeData['authorization_status'] = 'pending';
                // Create the overtime entry
                $created = $this->overtimeRepository->createOvertime($overtimeData);

                // Log the creation in audit trails
                $this->auditTrailService->log(
                    'created',
                    'overtime',
                    "Created new overtime for employee ID: {$empId} on {$otDate}",
                    null,
                    $created->toArray()
                );

                $lastCreated = $created;
            }
        }

        if (!$lastCreated) {
            throw new InvalidArgumentException('Failed to create any overtime entries');
        }

        return $lastCreated;
    }

    // update and delete can be added here for authority if needed
    public function updateOvertimeAuthority(int $id, array $data): ?Overtime
    {
        $existingOvertime = $this->overtimeRepository->findOvertimeAuthorityById($id);
        if (!$existingOvertime) {
            throw new InvalidArgumentException('Overtime entry not found.');
        }

        // Validate input data
        $validator = Validator::make($data, [
            'employee_id' => 'nullable|string',
            'date_filed' => 'nullable|date_format:Y-m-d',
            'date_overtime' => 'nullable|date_format:Y-m-d',
            'time_start' => 'nullable|date_format:H:i:s',
            'time_end' => 'nullable|date_format:H:i:s|after:time_start',
            'total_hours' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string',
            'with_authorization' => 'nullable|boolean',
            'authorization_status' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $oldValues = $existingOvertime->toArray();

        // Update the overtime entry
        $updatedOvertime = $this->overtimeRepository->updateOvertime($id, $data);

        // Log the update in audit trails
        $this->auditTrailService->log(
            'updated',
            'overtime',
            'Updated overtime entry with ID: ' . $id,
            $oldValues,
            $updatedOvertime ? $updatedOvertime->toArray() : null
        );

        return $updatedOvertime;
    }

    // delete can be added here for authority if needed
    public function deleteOvertimeAuthority(int $id): bool
    {
        $existingOvertime = $this->overtimeRepository->findOvertimeAuthorityById($id);
        if (!$existingOvertime) {
            throw new InvalidArgumentException('Overtime entry not found.');
        }

        // Log the deletion in audit trails
        $this->auditTrailService->log(
            'deleted',
            'overtime',
            'Deleted overtime entry with ID: ' . $id,
            $existingOvertime->toArray(),
            null
        );

        return $this->overtimeRepository->deleteOvertime($id);
    }

    // approval function (supports single id or array of ids via 'id' field)
    public function approvalOvertimeAuthority(array $data): array
    {
        $ids = (array) ($data['id'] ?? []);
        $authStatus = $data['authorization_status'] ?? $data['status'] ?? null;

        $validator = Validator::make(
            ['ids' => $ids, 'authorization_status' => $authStatus],
            [
                'ids' => 'required|array|min:1',
                'ids.*' => 'integer|exists:overtimes,id',
                'authorization_status' => 'required|string|in:approved,rejected',
            ]
        );
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $updated = DB::transaction(function () use ($ids, $authStatus, $data) {
            $updated = [];
            foreach ($ids as $id) {
                $overtime = $this->overtimeRepository->findOvertimeAuthorityById($id);
                if (!$overtime) {
                    throw new InvalidArgumentException("Overtime entry not found or not under authorization. id={$id}");
                }

                $old = $overtime->toArray();
                $updateData = [
                    'authorization_status' => $authStatus,
                    'remarks' => $data['remarks'] ?? $overtime->remarks,
                ];

                $updatedOvertime = $this->overtimeRepository->updateOvertime($id, $updateData);
                $this->auditTrailService->log('updated', 'overtime', "Overtime ID {$id} {$authStatus}", $old, $updatedOvertime ? $updatedOvertime->toArray() : null);
                $updated[] = $id;
            }
            return $updated;
        });

        return ['success' => true, 'updated' => $updated, 'count' => count($updated)];
    }



    /************************************end of overtime authority */

    // -----------------------------start of regular overtime functions



    /**
     * Get all overtime entries with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllOvertime(array $params = []): LengthAwarePaginator|Collection
    {

      
        // Step 1: Define base validation rules
        $baseRules = [
            'employee_id'           => 'nullable|string',
            'date_filed'            => 'nullable|date_format:Y-m-d',
            'date_overtime'         => 'nullable|date_format:Y-m-d',
            'time_start'            => 'nullable|date_format:H:i:s',
            'time_end'              => 'nullable|date_format:H:i:s',
            'total_hours'           => 'nullable|numeric|min:0',
            'status'                => 'nullable|string',
            'reason'                => 'nullable|string',
            'page'                  => 'nullable|integer|min:1',
            'limit'                 => 'nullable|integer|min:1|max:1000',
        ];

        // Step 2: Merge operator validation dynamically
        $rules = $this->withOperators($baseRules);

        // Step 3: Validate parameters
        $validator = Validator::make($params, $rules);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Step 4: Extract validated data
        $filters = $validator->validated();
        

        // Step 65: Pagination defaults
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? null;

        // Step 7: Repository query
        return $this->overtimeRepository->getAllFilteredOvertime($filters, $limit, $page);
    }

    /**
     * Find an overtime entry by its ID
     *
     * @param int $id
     * @return Overtime|null
     */
    public function findOvertimeById(int $id): ?Overtime
    {
        return $this->overtimeRepository->findOvertimeById($id);
    }

    /**
     * Create a new overtime entry
     *
     * @param array $data
     * @return Overtime
     * @throws InvalidArgumentException
     */ 
    public function createOvertime(array $data): Overtime
    {
                // Basic validation for required fields
        $validator = Validator::make($data, [
            'employee_id' => 'required|array',
            'employee_id.*' => 'required|string',
            'date_filed' => 'required|date_format:Y-m-d',
            'date_overtime' => 'required|array',
            'date_overtime.*' => 'required|date_format:Y-m-d',
            'time_start' => 'required|date_format:H:i:s',
            'time_end' => 'required|date_format:H:i:s|after:time_start',
            'total_hours' => 'required|numeric|min:0',
            'reason' => 'nullable|string',
            'broken_date' => 'required|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Normalize employee IDs and overtime dates using helper
        $employeeIds = DateHelper::normalizeToArray($data['employee_id'] ?? []);
        $rawDates = DateHelper::normalizeToArray($data['date_overtime'] ?? []);
        $dates = DateHelper::parseAndFormatDates($rawDates);
        if (empty($dates)) {
            throw new InvalidArgumentException('date_overtime must contain at least one date');
        }
        $expandedDates = DateHelper::expandedDates($dates, ($data['broken_date'] ?? true));

        $lastCreated = null;

        // Create overtime entry for each employee and each date
        foreach ($employeeIds as $empId) {
            foreach ($expandedDates as $otDate) {

                $existingOvertime = $this->overtimeRepository->getOvertimeByEmployeeAndDate($empId, $otDate);

                $overtimeData = $data;
                // Ensure we set the specific employee and date for this record
                $overtimeData['employee_id'] = $empId;
                $overtimeData['date_overtime'] = $otDate;
                if(empty($existingOvertime)) {
                    $overtimeData['with_authorization'] = false;
                }

                $created = $this->overtimeRepository->createOvertime($overtimeData);

                // Log the creation in audit trails
                $this->auditTrailService->log(
                    'created',
                    'overtime filing',
                    "Created new overtime for employee ID: {$empId} on {$otDate}",
                    null,
                    $created->toArray()
                );

                $lastCreated = $created;
            }
        }

        if (!$lastCreated) {
            throw new InvalidArgumentException('Failed to create any overtime entries');
        }

        return $lastCreated;
    }

    /**
     * Update an existing overtime entry
     *
     * @param int $id
     * @param array $data
     * @return Overtime|null
     * @throws InvalidArgumentException
     */
    public function updateOvertime(int $id, array $data): ?Overtime
    {
        $existingOvertime = $this->overtimeRepository->findOvertimeById($id);
        if (!$existingOvertime) {
            throw new InvalidArgumentException('Overtime entry not found.');
        }

        // Validate input data
        $validator = Validator::make($data, [
            'employee_id' => 'nullable|string',
            'overtime_date' => 'nullable|date_format:Y-m-d',
            'time_in' => 'nullable|date_format:H:i:s',
            'time_out' => 'nullable|date_format:H:i:s|after:time_in',
            'total_hours' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string',
            'approval_status' => 'nullable|string',
            'approved_by' => 'nullable|string|exists:users,id',
            // 'is_approved' => 'nullable|boolean',
            // 'is_rejected' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $oldValues = $existingOvertime->toArray();

        // Update the overtime entry
        $updatedOvertime = $this->overtimeRepository->updateOvertime($id, $data);

        // Log the update in audit trails
        $this->auditTrailService->log(
            'updated',
            'overtime',
            'Updated overtime entry with ID: ' . $id,
            $oldValues,
            $updatedOvertime ? $updatedOvertime->toArray() : null
        );

        return $updatedOvertime;
    }

    /**
     * Delete an overtime entry by its ID
     *
     * @param int $id
     * @return bool
     */
    public function deleteOvertime(int $id): bool
    {
        $existingOvertime = $this->overtimeRepository->findOvertimeById($id);
        if (!$existingOvertime) {
            throw new InvalidArgumentException('Overtime entry not found.');
        }

        // Log the deletion in audit trails
        $this->auditTrailService->log(
            'deleted',
            'overtime',
            'Deleted overtime entry with ID: ' . $id,
            $existingOvertime->toArray(),
            null
        );

        return $this->overtimeRepository->deleteOvertime($id);
    }

    // approval function (supports single id or array of ids via 'id' field)
    public function approvalOvertime(array $data): array
    {
        $ids = (array) ($data['id'] ?? []);
        $status =  $data['status'] ?? null;

        $validator = Validator::make(
            ['ids' => $ids, 'status' => $status],
            [
                'ids' => 'required|array|min:1',
                'ids.*' => 'integer|exists:overtimes,id',
                'status' => 'required',
            ]
        );
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $updated = DB::transaction(function () use ($ids, $status, $data) {
            $updated = [];
            foreach ($ids as $id) {
                $overtime = $this->overtimeRepository->findOvertimeById($id);
                if (!$overtime) {
                    throw new InvalidArgumentException("Overtime entry not found or not under authorization. id={$id}");
                }

                $old = $overtime->toArray();
                $updateData = [
                    'status' => $status,
                    'remarks' => $data['remarks'] ?? $overtime->remarks,
                ];

                $updatedOvertime = $this->overtimeRepository->updateOvertime($id, $updateData);
                if($status === 'approved') {
                    $ctoListData = [
                        'employee_id' => $updatedOvertime->employee_id,
                        'operator' => "+",
                        'hours' => $updatedOvertime->total_hours,
                        'remaining_hours' => $updatedOvertime->total_hours,
                        'overtime_id' => $updatedOvertime->id,
                        'date_expiry' => Carbon::now()->addYear()->format('Y-m-d'),
                        // 'remarks' => 'Compensatory Time Off from approved overtime ID: ' . $overtime->id,
                    ];
                    $this->compensatoryTimeOffListRepository->createCompensatoryTimeOffList($ctoListData);
                    // update overtime_id in time_entries
                    $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($updatedOvertime->employee_id, $updatedOvertime->date_overtime);
                    if (!$schedule) {
                        // Detect if it's an overnight shift
                        $timeIn = Carbon::parse($updatedOvertime->time_start);
                        $timeOut = Carbon::parse($updatedOvertime->time_end);
                        $isOvernight = $timeOut->format('H:i:s') <= $timeIn->format('H:i:s');
                        
                        $noShiftData = [
                            'shift_name' => 'No Schedule from Overtime Payable',
                            'time_in' => $updatedOvertime->time_start,
                            'time_out' => $updatedOvertime->time_end,
                            'max_time_in' => $updatedOvertime->time_start,
                            'min_work_hours' => $updatedOvertime->total_hours,
                            'is_overnight' => $isOvernight,
                            'description' => 'Auto-generated no schedule shift for overtime payable',
                            'created_by' => $data['updated_by'] ?? 'admin',
                            'updated_by' => $data['updated_by'] ?? 'admin',
                        ];
                        $noShift = $this->shiftRepository->createNoScheduleShift($noShiftData);

                        $noScheduleData = [
                            'shift_id' => $noShift->id,
                            'employee_id' => $updatedOvertime->employee_id,
                            'schedule_date' => $updatedOvertime->date_overtime,
                            'remarks' => 'No Schedule created from Overtime Payable',
                        ];
                        $noSchedule = $this->scheduleRepository->createNoSchedule($noScheduleData);
                    }
                    $timeEntryData = [
                        'employee_id' => $updatedOvertime->employee_id,
                        'biometric_id' => $this->biometricRepository->getBiometricIdByEmployeeId($updatedOvertime->employee_id),
                        'schedule_id' => $schedule ? $schedule->id : $noSchedule->id,
                        "overtime_id" => $updatedOvertime->id,
                        'created_by' => $data['updated_by'] ?? 'admin',
                        'updated_by' => $data['updated_by'] ?? 'admin',
                    ];
                    
                    // Only add status if there's no schedule
                    if (!$schedule) {
                        $timeEntryData['status'] = 'N';
                    }
                    
                    $this->timeEntriesRepository->createTimeEntry($timeEntryData);
                }
                
                $this->auditTrailService->log('updated', 'overtime', "Overtime ID {$id} {$status}", $old, $updatedOvertime ? $updatedOvertime->toArray() : null);
                $updated[] = $id;
            }
            return $updated;
        });

        return ['success' => true, 'updated' => $updated, 'count' => count($updated)];
    }

    // mark as payable function (supports array of objects with id and hours)
    public function markOvertimeAsPayable(array $data): array
    {
        // Validate that 'data' array exists and is properly formatted
        $validator = Validator::make($data, [
            'data' => 'required|array|min:1',
            'data.*.id' => 'required|integer|exists:overtimes,id',
            'data.*.hours' => 'required|numeric|min:0',
            'updated_by' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $overtimeData = $data['data'];
        $updatedBy = $data['updated_by'] ?? 'admin';

        $results = [
            'success' => [],
            'failed' => [],
            'total' => count($overtimeData),
        ];

        DB::transaction(function () use ($overtimeData, $updatedBy, &$results, $data) {
            foreach ($overtimeData as $item) {
                $id = $item['id'];
                $payableHours = $item['hours'];

                try {
                    $overtime = $this->overtimeRepository->findOvertimeById($id);
                    
                    if (!$overtime) {
                        $results['failed'][] = [
                            'id' => $id,
                            'error' => 'Overtime entry not found.',
                        ];
                        continue;
                    }

                    if (!$overtime->status || $overtime->status !== 'approved') {
                        $results['failed'][] = [
                            'id' => $id,
                            'error' => 'Only approved overtime can be marked as payable.',
                        ];
                        continue;
                    }

                    // if ($overtime->is_payable) {
                    //     $results['failed'][] = [
                    //         'id' => $id,
                    //         'error' => 'Overtime entry is already marked as payable.',
                    //     ];
                    //     continue;
                    // }

                    // Validate that payable hours don't exceed total hours
                    if ($payableHours > $overtime->total_hours) {
                        $results['failed'][] = [
                            'id' => $id,
                            'error' => "Payable hours ({$payableHours}) cannot exceed total hours ({$overtime->total_hours}).",
                        ];
                        continue;
                    }

                    $old = $overtime->toArray();
                    
                    // Update overtime with payable hours
                    $updateData = [
                        'is_payable' => true,
                        'payable_hours' => (float)$payableHours,
                    ];

                    $updatedOvertime = $this->overtimeRepository->updateOvertime($id, $updateData);
                    
                    if (!$updatedOvertime) {
                        $results['failed'][] = [
                            'id' => $id,
                            'error' => 'Failed to update overtime entry.',
                        ];
                        continue;
                    }

                    // Calculate remaining hours (total - payable)
                    $remainingHours = $overtime->total_hours - $payableHours;

                    // Deduct payable hours from CTO
                    $ctoDeductData = [
                        'employee_id' => $updatedOvertime->employee_id,
                        'operator' => "-",
                        'hours' => $payableHours,
                        'overtime_id_deduct' => $updatedOvertime->id,
                        'date_expiry' => Carbon::now()->addYear()->format('Y-m-d'),
                        'remarks' => 'Deduction for payable overtime ID: ' . $updatedOvertime->id,
                    ];
                    $this->compensatoryTimeOffListRepository->createCompensatoryTimeOffList($ctoDeductData);
                    $this->compensatoryTimeOffListRepository->updateRemainingCTOHoursByOvertimeId($updatedOvertime->id, $remainingHours);
                    // If there are remaining hours, add them back to CTO
                    // if ($remainingHours > 0) {
                    //     $ctoAddData = [
                    //         'employee_id' => $updatedOvertime->employee_id,
                    //         'operator' => "+",
                    //         'hours' => $remainingHours,
                    //         'overtime_id' => $updatedOvertime->id,
                    //         'date_expiry' => Carbon::now()->addYear()->format('Y-m-d'),
                    //         'remarks' => 'Remaining CTO hours from overtime ID: ' . $updatedOvertime->id,
                    //     ];
                    //     $this->compensatoryTimeOffListRepository->createCompensatoryTimeOffList($ctoAddData);
                    // }

                    // Update time entries
                    $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($updatedOvertime->employee_id, $updatedOvertime->date_overtime);
                    
                    if (!$schedule) {
                        // Detect if it's an overnight shift
                        $timeIn = Carbon::parse($updatedOvertime->time_start);
                        $timeOut = Carbon::parse($updatedOvertime->time_end);
                        $isOvernight = $timeOut->format('H:i:s') <= $timeIn->format('H:i:s');
                        
                        $noShiftData = [
                            'shift_name' => 'No Schedule from Overtime Payable',
                            'time_in' => $updatedOvertime->time_start,
                            'time_out' => $updatedOvertime->time_end,
                            'max_time_in' => $updatedOvertime->time_start,
                            'min_work_hours' => $updatedOvertime->total_hours,
                            'is_overnight' => $isOvernight,
                            'description' => 'Auto-generated no schedule shift for overtime payable',
                            'created_by' => $updatedBy,
                            'updated_by' => $updatedBy,
                        ];
                        $noShift = $this->shiftRepository->createNoScheduleShift($noShiftData);

                        $noScheduleData = [
                            'shift_id' => $noShift->id,
                            'employee_id' => $updatedOvertime->employee_id,
                            'schedule_date' => $updatedOvertime->date_overtime,
                            'remarks' => 'No Schedule created from Overtime Payable',
                        ];
                        $noSchedule = $this->scheduleRepository->createNoSchedule($noScheduleData);
                    }
                    
                    $timeEntryData = [
                        'employee_id' => $updatedOvertime->employee_id,
                        'biometric_id' => $this->biometricRepository->getBiometricIdByEmployeeId($updatedOvertime->employee_id),
                        'schedule_id' => $schedule ? $schedule->id : $noSchedule->id,
                        "overtime_id" => $updatedOvertime->id,
                        'created_by' => $updatedBy,
                        'updated_by' => $updatedBy,
                    ];
                    
                    // Only add status if there's no schedule
                    if (!$schedule) {
                        $timeEntryData['status'] = 'N';
                    }
                    
                    $this->timeEntriesRepository->createTimeEntry($timeEntryData);

                    // Log the update
                    $this->auditTrailService->log(
                        'updated', 
                        'overtime', 
                        "Overtime ID {$id} marked as payable with {$payableHours} hours", 
                        $old, 
                        $updatedOvertime->toArray()
                    );

                    $results['success'][] = [
                        'id' => $id,
                        'employee_id' => $updatedOvertime->employee_id,
                        'total_hours' => $overtime->total_hours,
                        'payable_hours' => $payableHours,
                        'remaining_hours' => $remainingHours,
                        'message' => 'Overtime successfully marked as payable.',
                    ];

                } catch (\Exception $e) {
                    $results['failed'][] = [
                        'id' => $id,
                        'error' => $e->getMessage(),
                    ];
                    \Log::error("Error marking overtime ID {$id} as payable: " . $e->getMessage());
                }
            }
        });

        return $results;
    }

}


   