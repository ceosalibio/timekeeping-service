<?php
namespace App\Services;
use App\Traits\HasValidationRules;
use App\Repositories\CompensatoryTimeOffRepository;
use App\Repositories\CompensatoryTimeOffListRepository;
use App\Repositories\BiometricRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\TimeEntriesRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\CompensatoryTimeOff;
use App\Models\CompensatoryTimeOffList;
use Carbon\Carbon;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Collection;

class CompensatoryTimeOffService
{
    use HasValidationRules;
    protected CompensatoryTimeOffRepository $compensatoryTimeOffRepository;
    protected CompensatoryTimeOffListRepository $compensatoryTimeOffListRepository;
    protected ScheduleRepository $scheduleRepository;
    protected TimeEntriesRepository $timeEntriesRepository;
    protected AuditTrailService $auditTrailService;
    protected BiometricRepository $biometricRepository;

    public function __construct(CompensatoryTimeOffRepository $compensatoryTimeOffRepository, CompensatoryTimeOffListRepository $compensatoryTimeOffListRepository, ScheduleRepository $scheduleRepository, TimeEntriesRepository $timeEntriesRepository, AuditTrailService $auditTrailService, BiometricRepository $biometricRepository)
    {
        $this->compensatoryTimeOffRepository = $compensatoryTimeOffRepository;
        $this->compensatoryTimeOffListRepository = $compensatoryTimeOffListRepository;
        $this->scheduleRepository = $scheduleRepository;
        $this->timeEntriesRepository = $timeEntriesRepository;
        $this->auditTrailService = $auditTrailService;
        $this->biometricRepository = $biometricRepository;
    }

    /**
     * Get all compensatory time off entries with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllCompensatoryTimeOffEntries(array $params = []): LengthAwarePaginator|Collection
    {
        // Step 1: Define base validation rules
        $baseRules = [
            'employee_id'   => 'nullable|string',
            'date_filed'    => 'nullable|date_format:Y-m-d',
            'date_cto'      => 'nullable|date_format:Y-m-d',
            'time_start'    => 'nullable|date_format:H:i:s',
            'time_end'      => 'nullable|date_format:H:i:s',
            'total_hours'   => 'nullable|numeric',
            'status'        => 'nullable|string',
            'reason'        => 'nullable|string',
            'remarks'       => 'nullable|string',
            'page'          => 'nullable|integer|min:1',
            'limit'         => 'nullable|integer|min:1|max:1000',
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

       
        // Step 5: Pagination defaults
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? null;

        // Step 6: Repository query
        return $this->compensatoryTimeOffRepository->getFilteredCompensatoryTimeOff($filters, $limit, $page);
    }
    /**
     * Process and sanitize filters
     *
     * @param array $params
     * @return array
     */
    protected function processFilters(array $params): array
    {
        return array_filter($params, fn($value) => !is_null($value) && $value !== '');
    }

    /**
     * Find a compensatory time off entry by ID
     *
     * @param int $id
     * @return CompensatoryTimeOff|null
     */
    public function findCTOById(int $id): ?CompensatoryTimeOff
    {
        return $this->compensatoryTimeOffRepository->findCompensatoryTimeOffById($id);
    }

    /*
     * Create a new compensatory time off entry
     *
     * @param array $data
     * @return CompensatoryTimeOffList
     * @throws InvalidArgumentException
     */
    public function createCompensatoryTimeOffEntry(array $data): CompensatoryTimeOff
    {
        $validator = Validator::make($data, [
            'remaining_id' => 'required|array',
            'employee_id' => 'required|string',
            'date_filed' => 'required|string',
            'date_cto' => 'required|date_format:Y-m-d',
            'time_start' => 'required|date_format:H:i:s',
            'time_end' => 'required|date_format:H:i:s',
            'total_hours' => 'required|numeric',
            'reason' => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $availableHours = $this->compensatoryTimeOffListRepository->availableCTOHours($data['employee_id']);
        // echo json_encode($availableHours["available_hours"]);
        if($availableHours["available_hours"] <= 0) {
            throw new InvalidArgumentException("No available CTO hours.");
        }
        if($availableHours["available_hours"] < $data["total_hours"]) {
            throw new InvalidArgumentException("Insufficient available CTO hours. You have {$availableHours["available_hours"]} hours available.");
        }

        $newEntry = $this->compensatoryTimeOffRepository->createCompensatoryTimeOff($data);
        $this->auditTrailService->log('created', 'compensatory_time_off', "New compensatory time off entry created", null, $newEntry ? $newEntry->toArray() : null);
        return $newEntry;
    }






    // approval process
    // approval function (supports single id or array of ids via 'id' field)
    public function approvalCTO(array $data): array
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

        $updated = \DB::transaction(function () use ($ids, $status, $data) {
            $updated = [];
            foreach ($ids as $id) {
                $cto = $this->compensatoryTimeOffRepository->findCompensatoryTimeOffById($id);
                if (!$cto) {
                    throw new InvalidArgumentException("Compensatory Time Off entry not found or not under authorization. id={$id}");
                }

                $old = $cto->toArray();
                $updateData = [
                    'status' => $status,
                    'remarks' => $data['remarks'] ?? $cto->remarks,
                ];

                $updateCto = $this->compensatoryTimeOffRepository->updateCompensatoryTimeOff($id, $updateData);
                // echo json_encode($updateCto);
                if($status === 'approved') {
                    $remaining_ids = json_decode($cto->remaining_id, true);
                    $this->compensatoryTimeOffListRepository->updateCTOId($updateCto->id, ['remaining_id' => $remaining_ids]);
                    // subtract cto hours from available cto list
                    $ctoListData = [
                        'employee_id' => $cto->employee_id,
                        'operator' => "-",
                        'hours' => $cto->total_hours,
                        'cto_id' => $updateCto->id,
                        'overtime_id_deduct' => $updatedOvertime->id ?? null,
                        // 'date_expiry' => Carbon::now()->addYear()->format('Y-m-d'),
                        'remarks' => 'Deduction for approved CTO ID: ' . $id,
                    ];
                    $this->compensatoryTimeOffListRepository->createCompensatoryTimeOffList($ctoListData);
                    // update cto_id in time_entries
                    $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($updateCto->employee_id, $updateCto->date_cto);
                    if (!$schedule) {
                        throw new InvalidArgumentException('Schedule not found for the given employee and date.');
                    }
                    $minimum_working_hours = min($schedule->shift->min_work_hours, $updateCto->total_hours);
                    $total_days = ceil($minimum_working_hours / $schedule->shift->min_work_hours);
                    $timeEntryData = [
                        'employee_id' => $updateCto->employee_id,
                        'schedule_id' => $schedule->id,
                        "cto_id" => $updateCto->id,
                        'total_hours' => $minimum_working_hours,
                        'total_days' => $total_days,
                        'biometric_id' => $this->biometricRepository->getBiometricIdByEmployeeId($updateCto->employee_id),
                        'created_by' => $data['updated_by'] ?? 'admin',
                        'updated_by' => $data['updated_by'] ?? 'admin',
                    ];
                    // echo json_encode($timeEntryData);
                    $this->timeEntriesRepository->createTimeEntry($timeEntryData);
                }
                
                $this->auditTrailService->log('updated', 'overtime', "Overtime ID {$id} {$status}", $old, $updateCto ? $updateCto->toArray() : null);
                $updated[] = $id;
            }
            return $updated;
        });

        return ['success' => true, 'updated' => $updated, 'count' => count($updated)];
    }

    // operator update function
    public function operatorUpdateCTO(array $data): CompensatoryTimeOffList
    {
        $validator = Validator::make($data, [
            'employee_id' => 'required|string',
            'operator' => 'nullable|string',
            'hours' => 'required|numeric',
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $data["is_adjustment"] = true;
        $data["date_expiry"] = Carbon::now()->addYear()->format('Y-m-d');
        
        if($data['operator'] == '+') {
            $data["remaining_hours"] = $data["hours"];
        } else if($data['operator'] == '-') {
            // Deduct from existing CTO hours with positive remaining_hours
            $hoursToDeduct = $data["hours"];
            
            // Get all CTO entries with positive remaining_hours for this employee, ordered by expiry date (FIFO)
            $ctoEntries = CompensatoryTimeOffList::where('employee_id', $data['employee_id'])
                ->where('remaining_hours', '>', 0)
                ->where('is_adjustment', true)
                ->where(function ($q) {
                    $today = Carbon::now()->format('Y-m-d');
                    $q->whereNull('date_expiry')->orWhere('date_expiry', '>=', $today);
                })
                ->orderBy('date_expiry', 'asc')
                ->get();
            
            // Deduct hours from existing entries (FIFO)
            foreach ($ctoEntries as $entry) {
                if ($hoursToDeduct <= 0) break;
                
                if ($entry->remaining_hours >= $hoursToDeduct) {
                    // This entry has enough hours to cover the deduction
                    $entry->remaining_hours -= $hoursToDeduct;
                    $entry->save();
                    $hoursToDeduct = 0;
                } else {
                    // Deduct all remaining hours from this entry
                    $hoursToDeduct -= $entry->remaining_hours;
                    $entry->remaining_hours = 0;
                    $entry->save();
                }
            }
            $data["remaining_hours"] = 0;
        }
        
        $cto = $this->compensatoryTimeOffListRepository->createCompensatoryTimeOffList($data);
    

        $this->auditTrailService->log('created', 'cto', "Operator updated CTO hours and operator {$data['operator']}", null, $cto ? $cto->toArray() : null);
        return $cto;
    }

    // get available cto hours for an employee
    public function getAvailableCtoHours(array $data): array
    {
        $validator = Validator::make($data, [
            'employee_id' => 'required|string',
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $employeeId = $data['employee_id'];
        $availableHours = $this->compensatoryTimeOffListRepository->availableCTOHours($employeeId);
        return $availableHours;
    }
}