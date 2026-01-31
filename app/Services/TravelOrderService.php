<?php
namespace App\Services;
use App\Models\TravelOrder;
use App\Traits\HasValidationRules;
use App\Repositories\TravelOrderRepository;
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

class TravelOrderService extends BaseService
{
    use HasValidationRules;
    protected TravelOrderRepository $travelOrderRepository;
    protected ScheduleRepository $scheduleRepository;
    protected TimeEntriesRepository $timeEntriesRepository;
    protected AuditTrailService $auditTrailService;
    protected ShiftRepository $shiftRepository;

    public function __construct(
        TravelOrderRepository $travelOrderRepository,
        ScheduleRepository $scheduleRepository,
        TimeEntriesRepository $timeEntriesRepository,
        AuditTrailService $auditTrailService,
        ShiftRepository $shiftRepository
    ) {
        $this->travelOrderRepository = $travelOrderRepository;
        $this->scheduleRepository = $scheduleRepository;
        $this->timeEntriesRepository = $timeEntriesRepository;
        $this->auditTrailService = $auditTrailService;
        $this->shiftRepository = $shiftRepository;
    }

    /**
     * Get filtered and paginated travel orders.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
        public function getFilteredTravelOrdersAuthority(array $params = []): LengthAwarePaginator|Collection
    {
        $baseRules = [
            'employee_id'           => 'nullable|string',
            'date_filed'            => 'nullable|date_format:Y-m-d',
            'date_issue'            => 'nullable|date_format:Y-m-d',
            'date_travel'           => 'nullable|date_format:Y-m-d',
            'travel_order_no'       => 'nullable|string',
            'destination'           => 'nullable|string',
            'purpose'               => 'nullable|string',
            'remarks'               => 'nullable|string',
            'reason'                => 'nullable|string',
            'authorization_status'  => 'nullable|string',
            'page'                  => 'nullable|integer|min:1',
            'limit'                 => 'nullable|integer|min:1|max:1000',
        ];

        $rules = $this->withOperators($baseRules);
        $validator = Validator::make($params, $rules);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $filters = $validator->validated();
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? null;

        return $this->travelOrderRepository->getFilteredTravelOrderAuthority($filters, $limit, $page);
    }

    /**
     * Get filtered and paginated travel orders w/ or without authorization.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredTravelOrders(array $params = []): LengthAwarePaginator|Collection
    {
        $baseRules = [
            'employee_id'           => 'nullable|string',
            'date_filed'            => 'nullable|date_format:Y-m-d',
            'date_issue'            => 'nullable|date_format:Y-m-d',
            'date_travel'           => 'nullable|date_format:Y-m-d',
            'travel_order_no'       => 'nullable|string',
            'destination'           => 'nullable|string',
            'purpose'               => 'nullable|string',
            'remarks'               => 'nullable|string',
            'reason'                => 'nullable|string',
            'status'                => 'nullable|string',
            'page'                  => 'nullable|integer|min:1',
            'limit'                 => 'nullable|integer|min:1|max:1000',
        ];

        $rules = $this->withOperators($baseRules);
        $validator = Validator::make($params, $rules);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $filters = $validator->validated();
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? null;

        return $this->travelOrderRepository->getFilteredTravelOrder($filters, $limit, $page);
    }

    /**
     * Find a travel order by its ID.
     *
     * @param int $id
     * @return TravelOrder|null
     */    public function findTravelOrderById(int $id): ?TravelOrder
    {
        return $this->travelOrderRepository->findTravelOrderById($id);
    }

    /**
     * Create a new travel order entry.
     *
     * @param array $data
     * @return TravelOrder
     */
    public function createTravelOrder(array $data, $isAuthorized = false)
    {
        $validator = Validator::make($data, [
            'employee_id'   => 'required|array',
            'employee_id.*' => 'required|string',
            'date_travel'   => 'required|array',
            'date_travel.*' => 'required|date_format:Y-m-d',
            'date_issue'    => 'required|date_format:Y-m-d',
            'travel_order_no' => 'required|string',
            'destination'   => 'required|string',
            'purpose'       => 'nullable|string',
            'remarks'       => 'nullable|string',
            'broken_date'   => 'required|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Normalize employee IDs and travel dates using helper
        $employeeIds = DateHelper::normalizeToArray($data['employee_id'] ?? []);
        $rawDates = DateHelper::normalizeToArray($data['date_travel'] ?? []);
        $dates = DateHelper::parseAndFormatDates($rawDates);
        if (empty($dates)) {
            throw new InvalidArgumentException('date_travel must contain at least one date');
        }
        $expandedDates = DateHelper::expandedDates($dates, ($data['broken_date'] ?? true));

        $lastCreated = [];

        // Create travel order entry for each employee and each date
        foreach ($employeeIds as $empId) {
            foreach ($expandedDates as $travelDate) {

                $travelOrderData = $data;
                // Ensure we set the specific employee and date for this record
                $travelOrderData['employee_id'] = $empId;
                $travelOrderData['date_travel'] = $travelDate;
                $travelOrderData['with_authorization'] = $isAuthorized;
                $travelOrderData["date_filed"] = Carbon::now()->format('Y-m-d');
                // Create the travel order entry
                $created = $this->travelOrderRepository->createTravelOrder($travelOrderData);

                // Log the creation in audit trails
                $this->auditTrailService->log(
                    'created',
                    'travel order filing',
                    "Created new travel order for employee ID: {$empId} on {$travelDate}",
                    null,
                    $created->toArray()
                );

                $lastCreated[] = $created;
            }
        }

        if (empty($lastCreated)) {
            throw new InvalidArgumentException('Failed to create any travel order entries');
        }

        return $lastCreated;
    }

    /**
     * Update an existing travel order entry.
     *
     * @param int $id
     * @param array $data
     * @return TravelOrder|null
     */
    public function updateTravelOrder(int $id, array $data): ?TravelOrder
    {
        $existingTravelOrder = $this->travelOrderRepository->updateTravelOrder($id, $data);
        if (!$existingTravelOrder) {
            throw new InvalidArgumentException('Failed to update travel order');
        }
        $validator = Validator::make($data, [
            'employee_id'   => 'sometimes|string',
            'date_filed'    => 'sometimes|date_format:Y-m-d',
            'date_travel'   => 'sometimes|date_format:Y-m-d',
            'date_issue'    => 'sometimes|date_format:Y-m-d',
            'travel_order_no' => 'sometimes|string',
            'destination'   => 'sometimes|string',
            'purpose'       => 'nullable|string',
            'remarks'       => 'nullable|string',
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $oldValues = $existingTravelOrder->toArray();
        // update the travel order entry
        $updatedTravelOrder = $this->travelOrderRepository->updateTravelOrder($id, $data);
        if (!$updatedTravelOrder) {
            throw new InvalidArgumentException('Failed to update travel order');
        }
        // Log the update in audit trails
        $this->auditTrailService->log(
            'updated',
            'travel order filing',
            "Updated travel order ID: {$id}",
            $oldValues,
            $updatedTravelOrder->toArray()
        );
        return $updatedTravelOrder;
    }

    /**
     * Delete a travel order entry by its ID.
     * @param int $id
     * @return bool
     */
    public function deleteTravelOrder(int $id): bool
    {
        $existingTravelOrder = $this->travelOrderRepository->findTravelOrderById($id);
        if (!$existingTravelOrder) {
            throw new InvalidArgumentException('Travel order not found');
        }
        if ($existingTravelOrder->status === 'approved') {
            throw new InvalidArgumentException('Cannot delete travel order with status approved');
        }
        $oldValues = $existingTravelOrder->toArray();
        $deleted = $this->travelOrderRepository->deleteTravelOrder($id);
        if ($deleted) {
            // Log the deletion in audit trails
            $this->auditTrailService->log(
                'deleted',
                'travel order filing',
                "Deleted travel order ID: {$id}",
                $oldValues,
                null
            );
        }
        return $deleted;
    }

    /**
     * Process approval for travel order authority.
     *
     * @param array $data
     * @return array
     */    
    public function approvalTravelOrderAuthority(array $data): array
    {
        $ids = (array) ($data['id'] ?? []);
        $authStatus = $data['authorization_status'] ?? $data['status'] ?? null;

        $validator = Validator::make(
            ['ids' => $ids, 'authorization_status' => $authStatus],
            [
                'ids' => 'required|array|min:1',
                'ids.*' => 'integer|exists:travel_orders,id',
                'authorization_status' => 'required|string|in:approved,disapproved,pending',
            ]
        );
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $updated = DB::transaction(function () use ($ids, $authStatus, $data) {
            $updated = [];
            foreach ($ids as $id) {
                $travelOrder = $this->travelOrderRepository->findTravelOrderById($id);
                if (!$travelOrder) {
                    throw new InvalidArgumentException("Travel order not found or not under authorization. id={$id}");
                }

                $old = $travelOrder->toArray();
                $updateData = [
                    'authorization_status' => $authStatus,
                    'remarks' => $data['remarks'] ?? $travelOrder->remarks,
                ];

                $updatedTravelOrder = $this->travelOrderRepository->updateTravelOrder($id, $updateData);
                
                $this->auditTrailService->log('updated', 'travel order authority', "Travel Order ID {$id} {$authStatus}", $old, $updatedTravelOrder ? $updatedTravelOrder->toArray() : null);
                $updated[] = $id;
            }
            return $updated;
        });

        return ['success' => true, 'updated' => $updated, 'count' => count($updated)];
    }


    /**
     * Process approval for travel order authority.
     *
     * @param array $data
     * @return array
     */    
    public function approvalTravelOrder(array $data): array
    {
        $ids = (array) ($data['id'] ?? []);
        $authStatus = $data['authorization_status'] ?? $data['status'] ?? null;

        $validator = Validator::make(
            ['ids' => $ids, 'status' => $authStatus],
            [
                'ids' => 'required|array|min:1',
                'ids.*' => 'integer|exists:travel_orders,id',
                'status' => 'required|string|in:approved,disapproved,pending',
            ]
        );
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $updated = DB::transaction(function () use ($ids, $authStatus, $data) {
            $updated = [];
            foreach ($ids as $id) {
                $travelOrder = $this->travelOrderRepository->findTravelOrderById($id);
                if (!$travelOrder) {
                    throw new InvalidArgumentException("Travel order not found or not under authorization. id={$id}");
                }

                $old = $travelOrder->toArray();
                $updateData = [
                    'status' => $authStatus,
                    'remarks' => $data['remarks'] ?? $travelOrder->remarks,
                ];

                $updatedTravelOrder = $this->travelOrderRepository->updateTravelOrder($id, $updateData);
                if($authStatus === 'approved') {
                    // update travel_order_id in time_entries
                    $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($updatedTravelOrder->employee_id, $updatedTravelOrder->date_travel);
                    if (!$schedule) {
                        $noShiftData = [
                            'shift_name' => 'No Schedule from Travel Order',
                            'time_in' => null,
                            'time_out' => null,
                            'max_time_in' => null,
                            'min_work_hours' => 0,
                            'is_overnight' => false,
                            'description' => 'Auto-generated no schedule shift for travel order',
                            'created_by' => $data['updated_by'] ?? 'admin',
                            'updated_by' => $data['updated_by'] ?? 'admin',
                        ];
                        $noShift = $this->shiftRepository->createNoScheduleShift($noShiftData);

                        $noScheduleData = [
                            'shift_id' => $noShift->id,
                            'employee_id' => $updatedTravelOrder->employee_id,
                            'schedule_date' => $updatedTravelOrder->date_travel,
                            'remarks' => 'No Schedule created from Travel Order',
                        ];
                        $noSchedule = $this->scheduleRepository->createNoSchedule($noScheduleData);
                    }
                    $timeEntryData = [
                        'employee_id' => $updatedTravelOrder->employee_id,
                        'schedule_id' => $schedule ? $schedule->id : $noSchedule->id,
                        "travel_order_id" => $updatedTravelOrder->id,
                        'created_by' => $data['updated_by'] ?? 'admin',
                        'updated_by' => $data['updated_by'] ?? 'admin',
                    ];
                    $this->timeEntriesRepository->createTimeEntry($timeEntryData);
                }
                $this->auditTrailService->log('updated', 'travel order', "Travel Order ID {$id} {$authStatus}", $old, $updatedTravelOrder ? $updatedTravelOrder->toArray() : null);
                $updated[] = $id;
            }
            return $updated;
        });

        return ['success' => true, 'updated' => $updated, 'count' => count($updated)];
    }
}
