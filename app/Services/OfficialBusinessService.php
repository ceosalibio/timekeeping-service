<?php
namespace App\Services;
use App\Traits\HasValidationRules;
use App\Repositories\OfficialBusinessRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\TimeEntriesRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Carbon\Carbon;
use App\Services\AuditTrailService;
use App\Helpers\DateHelper;
use Illuminate\Support\Facades\DB;
use App\Models\OfficialBusiness;
use Illuminate\Database\Eloquent\Collection;

class OfficialBusinessService
{
    use HasValidationRules;

    protected OfficialBusinessRepository $officialBusinessRepository;
    protected AuditTrailService $auditTrailService;
    protected ScheduleRepository $scheduleRepository;
    protected TimeEntriesRepository $timeEntriesRepository;

    public function __construct(OfficialBusinessRepository $officialBusinessRepository, AuditTrailService $auditTrailService, ScheduleRepository $scheduleRepository, TimeEntriesRepository $timeEntriesRepository)
    {
        $this->officialBusinessRepository = $officialBusinessRepository;
        $this->auditTrailService = $auditTrailService;
        $this->scheduleRepository = $scheduleRepository;
        $this->timeEntriesRepository = $timeEntriesRepository;
    }

    /**
     * Get filtered and paginated official business records.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator|array
     * @throws InvalidArgumentException
     */
    public function getAllOfficialBusiness(array $filters = []): LengthAwarePaginator|Collection
    {
        $baseRules = [
            'employee_id' => 'nullable|string',
            'date_ob' => 'nullable|date_format:Y-m-d',
            'time_start' => 'nullable|date_format:H:is',
            'time_end' => 'nullable|date_format:H:is',
            'remarks' => 'nullable|string',
            'reason' => 'nullable|string',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:1000',
        ];
        $rules = $this->withOperators($baseRules);
        $validator = Validator::make($filters, $rules);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $filters = $validator->validated();

        $page  = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? null;

        return $this->officialBusinessRepository->getFilteredOfficialBusiness($filters, $limit, $page);
    }

    /**
     * Get an official business record by its ID.
     *
     * @param int $id
     * @return \App\Models\OfficialBusiness|null
     */
    public function findOfficialBusinessById(int $id): ?OfficialBusiness
    {
        return $this->officialBusinessRepository->findOfficialBusinessById($id);
    }

    /**
     * Create or update an official business record.
     *
     * @param array $data
     * @return \App\Models\OfficialBusiness
     * @throws InvalidArgumentException
     */
    public function createOfficialBusiness(array $data)
    {
       $validator = Validator::make($data, [
            'employee_id' => 'required|array',
            'employee_id.*' => 'required|string',
            'date_ob' => 'required|array',
            'date_ob.*' => 'required|date_format:Y-m-d',
            'personal' => 'required|boolean',
            'time_start' => 'required|date_format:H:i:s',
            'time_end' => 'required|date_format:H:i:s|after:time_start',
            'remarks' => 'required|string',
            'reason' => 'required|string',
            'broken_date' => 'required|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Normalize employee IDs and overtime dates using helper
        $employeeIds = DateHelper::normalizeToArray($data['employee_id'] ?? []);
        $rawDates = DateHelper::normalizeToArray($data['date_ob'] ?? []);
        $dates = DateHelper::parseAndFormatDates($rawDates);
        if (empty($dates)) {
            throw new InvalidArgumentException('date_ob must contain at least one date');
        }
        $expandedDates = DateHelper::expandedDates($dates, ($data['broken_date'] ?? true));
        $lastCreated = [];

       // Create official business entry for each employee and each date
        foreach ($employeeIds as $empId) {
            foreach ($expandedDates as $obDate) {

                $officialBusinessData = $data;
                // Ensure we set the specific employee and date for this record
                $officialBusinessData['employee_id'] = $empId;
                $officialBusinessData['date_ob'] = $obDate;
                $officialBusinessData['date_filed'] = Carbon::now()->toDateString();
                // Create the official business entry
                $created = $this->officialBusinessRepository->createOfficialBusiness($officialBusinessData);

                // Log the creation in audit trails
                $this->auditTrailService->log(
                    'created',
                    'official business filing',
                    "Created new official business for employee ID: {$empId} on {$obDate}",
                    null,
                    $created->toArray()
                );

                $lastCreated[] = $created;
            }
        }

        if (!$lastCreated) {
            throw new InvalidArgumentException('Failed to create any overtime entries');
        }

        return $lastCreated;
    }

    /**
     * Update an existing official business record.
     *
     * @param int $id
     * @param array $data
     * @return \App\Models\OfficialBusiness|null
     * @throws InvalidArgumentException
     */    public function updateOfficialBusiness(int $id, array $data): ?OfficialBusiness
    {
        $validator = Validator::make($data, [
            'date_ob' => 'sometimes|date_format:Y-m-d',
            'personal' => 'sometimes|boolean',
            'time_start' => 'sometimes|date_format:H:i:s',
            'time_end' => 'sometimes|date_format:H:i:s|after:time_start',
            'remarks' => 'sometimes|string',
            'reason' => 'sometimes|string',
            'status' => 'sometimes|string|in:pending,approved,rejected'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $data = $validator->validated();

        $officialBusiness = $this->officialBusinessRepository->findOfficialBusinessById($id);
        if (!$officialBusiness) {
            throw new InvalidArgumentException("Official business entry with ID {$id} not found");
        }

        $originalData = $officialBusiness->toArray();

        $updatedOfficialBusiness = $this->officialBusinessRepository->updateOfficialBusiness($id, $data);

        // Log the update in audit trails
        $this->auditTrailService->log(
            'updated',
            'official business filing',
            "Updated official business ID: {$id}",
            $originalData,
            $updatedOfficialBusiness->toArray()
        );

        return $updatedOfficialBusiness;
    }

    /**
     * Delete an official business record by its ID.
     *
     * @param int $id
     * @return void
     * @throws InvalidArgumentException
     */    public function deleteOfficialBusiness(int $id): void
    {
        $officialBusiness = $this->officialBusinessRepository->findOfficialBusinessById($id);
        if (!$officialBusiness) {
            throw new InvalidArgumentException("Official business entry with ID {$id} not found");
        }

        $originalData = $officialBusiness->toArray();

        $this->officialBusinessRepository->deleteOfficialBusiness($id);

        // Log the deletion in audit trails
        $this->auditTrailService->log(
            'deleted',
            'official business filing',
            "Deleted official business ID: {$id}",
            $originalData,
            null
        );
    }

    // approval function can be added here
    public function approvalOfficialBusiness(array $data): array
    {
        $ids = (array) ($data['id'] ?? []);
        $status =  $data['status'] ?? null;

        $validator = Validator::make(
            ['ids' => $ids, 'status' => $status],
            [
                'ids' => 'required|array|min:1',
                'ids.*' => 'integer|exists:official_businesses,id',
                'status' => 'required',
            ]
        );

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $updated = DB::transaction(function () use ($ids, $status, $data) {
            $updated = [];
            foreach ($ids as $id) {
                $officialBusiness = $this->officialBusinessRepository->findOfficialBusinessById($id);
                if (!$officialBusiness) {
                    throw new InvalidArgumentException("Official business entry not found or not under authorization. id={$id}");
                }

                $old = $officialBusiness->toArray();
                $updateData = [
                    'status' => $status,
                    'remarks' => $data['remarks'] ?? $officialBusiness->remarks,
                    'reason' => $data['reason'] ?? $officialBusiness->reason,
                ];

                $updatedOfficialBusiness = $this->officialBusinessRepository->updateOfficialBusiness($id, $updateData);
                if($status === 'approved') {
                    // update official_business_id in time_entries
                    $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($updatedOfficialBusiness->employee_id, $updatedOfficialBusiness->date_ob);
                    if (!$schedule) {
                        throw new InvalidArgumentException('Schedule not found for the given employee and date.');
                    }
                    $timeEntryData = [
                        'employee_id' => $updatedOfficialBusiness->employee_id,
                        'schedule_id' => $schedule->id,
                        // 'time_in' => $updatedOfficialBusiness->date_ob . ' ' . $updatedOfficialBusiness->time_start,
                        // 'time_out' => $updatedOfficialBusiness->date_ob . ' ' . $updatedOfficialBusiness->time_end,
                        "official_business_id" => $updatedOfficialBusiness->id,
                        'created_by' => $data['updated_by'] ?? 'admin',
                        'updated_by' => $data['updated_by'] ?? 'admin',
                    ];
                    $this->timeEntriesRepository->createTimeEntry($timeEntryData);
                }

                $this->auditTrailService->log('updated', 'official business', "Official Business ID {$id} {$status}", $old, $updatedOfficialBusiness ? $updatedOfficialBusiness->toArray() : null);
                $updated[] = $id;
            }
            return $updated;
        });

        return ['success' => true, 'updated' => $updated, 'count' => count($updated)];
    }

}

