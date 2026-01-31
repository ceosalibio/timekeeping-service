<?php
namespace App\Services;
use App\Traits\HasValidationRules;
use App\Repositories\WorkSuspensionRepository;
use App\Repositories\TimeEntriesRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\WorkSuspension;
use Carbon\Carbon;
use App\Services\AuditTrailService;
use App\Services\LeaveReturnService;
use Illuminate\Database\Eloquent\Collection;

class WorkSuspensionService 
{
    use HasValidationRules;
    protected WorkSuspensionRepository $workSuspensionRepository;
    protected AuditTrailService $auditTrailService;
    protected TimeEntriesRepository $timeEntriesRepository;
    protected LeaveReturnService $leaveReturnService;

    public function __construct(WorkSuspensionRepository $workSuspensionRepository, AuditTrailService $auditTrailService, TimeEntriesRepository $timeEntriesRepository, LeaveReturnService $leaveReturnService)
    {
        $this->workSuspensionRepository = $workSuspensionRepository;
        $this->auditTrailService = $auditTrailService;
        $this->timeEntriesRepository = $timeEntriesRepository;
        $this->leaveReturnService = $leaveReturnService;
    }

    /**
     * Get all schedules with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllWorkSuspensions(array $params = []): LengthAwarePaginator|Collection
    {
        // Step 1: Convert string booleans to actual booleans
        if (isset($params['is_whole_day'])) {
            $params['is_whole_day'] = filter_var($params['is_whole_day'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        if (isset($params['is_final'])) {
            $params['is_final'] = filter_var($params['is_final'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        // Step 2: Define base validation rules (no operators yet)
        $baseRules = [
            'employee_id'     => 'nullable|string',
            'date_suspended'  => 'nullable|date_format:Y-m-d',
            'name'            => 'nullable|string|max:255',
            'description'     => 'nullable|string',
            'is_whole_day'    => 'nullable|boolean',
            'is_final'        => 'nullable|boolean',
            'page'            => 'nullable|integer|min:1',
            'limit'           => 'nullable|integer|min:1|max:1000',
        ];

        // Step 3: Merge in operator validation using your trait
        $rules = $this->withOperators($baseRules);

        // Step 4: Validate parameters
        $validator = Validator::make($params, $rules);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Step 5: Retrieve validated filters
        $filters = $validator->validated();

        // Step 6: Pagination defaults
        $page  = $params['page'] ?? 1;
        $limit = $params['limit'] ??null;

        // Step 7: Log for debugging filters and operators
        \Log::info('Work Suspension filtering:', [
            'original_params' => $params,
            'validated' => $validator->validated(),
            'filters' => $filters,
        ]);

        // Step 8: Fetch filtered work suspensions
        return $this->workSuspensionRepository->getFilteredWorkSuspensions($filters, $limit, $page);
    }


    /**
     * Find a holiday by its ID
     *
     * @param int $id
     * @return Schedule|null
     */
    public function findWorkSuspensionById(int $id): ?WorkSuspension
    {
        return $this->workSuspensionRepository->findWorkSuspensionById($id);
    }

    /**
     * Create a new holiday
     *
     * @param array $data
     * @return WorkSuspension
     * @throws InvalidArgumentException
     */
    public function createWorkSuspension(array $data): WorkSuspension
    {
        \Log::info('Creating work suspension with data:', $data);

        $validator = Validator::make($data, [
            'date_suspended' => 'required|date_format:Y-m-d',
            'time_suspended' => 'nullable|date_format:H:i:s',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'is_whole_day' => 'nullable|boolean',
            'is_final' => 'nullable|boolean',
            
            // 'is_active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        \Log::info('Creating/Updating work suspension: ' . json_encode(['data' => $data, 'date_suspended' => $data['date_suspended']]));

        $result = $this->workSuspensionRepository->createWorkSuspension($data);
        if((isset($data["is_final"]))) {
            // \Log::info("Updating time entries for work suspension ID: " . $id . " with is_final = " . ($data["is_final"] ? 'true' : 'false'));
            $affectedRows = $this->timeEntriesRepository->updateWorkSuspension($result->id, $data);
            $this->auditTrailService->log(
                'updated',
                'time_entries',
                'Updated work suspension column in time entries for work suspension ID: ' . $result->id . '. Affected rows: ' . $affectedRows,
                null,
                ['affected_rows' => $affectedRows, 'work_suspension_id' =>$result->id, 'date_suspended' => $data['date_suspended'] ?? null]
            );
        }
        $this->auditTrailService->log(
            'created',
            'work_suspension',
            'Created new work suspension',
            null,
            $result->toArray()
         );
        return $result;
    }
    /**
     * Update an existing work suspension
     *
     * @param int $id
     * @param array $data
     * @return WorkSuspension
     * @throws InvalidArgumentException
     */
    public function updateWorkSuspension(int $id, array $data): WorkSuspension
    {
       
        $validator = Validator::make($data, [
            'date_suspended' => 'nullable|date_format:Y-m-d',
            'time_suspended' => 'nullable|date_format:H:i:s',
            'name' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:255',
            'is_whole_day' => 'nullable|boolean',
            'is_final' => 'nullable|boolean',
            // 'is_active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $oldWorkSuspension = $this->workSuspensionRepository->findWorkSuspensionById($id);
        if (!$oldWorkSuspension) {
            throw new InvalidArgumentException('Work suspension not found');
        }

        if((isset($data["is_final"]))) {
            \Log::info("Updating time entries for work suspension ID: " . $id . " with is_final = " . ($data["is_final"] ? 'true' : 'false'));
            $affectedRows = $this->timeEntriesRepository->updateWorkSuspension($id, $data);
           
            $this->auditTrailService->log(
                'updated',
                'time_entries',
                'Updated work suspension column in time entries for work suspension ID: ' . $id . '. Affected rows: ' . $affectedRows,
                null,
                ['affected_rows' => $affectedRows, 'work_suspension_id' => $id, 'date_suspended' => $data['date_suspended'] ?? null]
            );
        }

        $result = $this->workSuspensionRepository->updateWorkSuspension($id, $data);
         // Return leave for suspended work or holidays
            $this->leaveReturnService->returnLeaveForSuspendedWorkOrHolidays($affectedRows->toArray(), 'work_suspension', $result->toArray());
        $this->auditTrailService->log(
           'updated',
            'work_suspension',
            'Updated work suspension with ID: ' . $id,
            $oldWorkSuspension->toArray(),
            $result ? $result->toArray() : null
        );
        return $result;
    }

    /**
     * Delete holiday by ID
     *
     * @param int $id
     * @return bool
     */
    public function deleteWorkSuspension(int $id): bool
    {
        $oldWorkSuspension = $this->workSuspensionRepository->findWorkSuspensionById($id);
        if (!$oldWorkSuspension) {
            throw new InvalidArgumentException('Work suspension not found');
        }
        $result = $this->workSuspensionRepository->deleteWorkSuspension($id);
        if ($result) {
            $this->auditTrailService->log(
                'deleted',
                'work_suspension',
                'Deleted work suspension with ID: ' . $id,
                $oldWorkSuspension->toArray(),
                null
            );
        }
        return $result;
    }


    /**
     * Approve work suspension entries
     * POST /api/v1/work_suspension/approval
     * @param array $data Contains work suspension approval data
     * @return WorkSuspension Approved work suspension data
     * @throws InvalidArgumentException
     */    
    public function approvalWorkSuspension(array $data): WorkSuspension
    {   
        $validator = Validator::make($data, [
            'id' => 'required|integer',
            'approved_by' => 'nullable|string|max:255',
            'is_final'  => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $workSuspension = $this->workSuspensionRepository->findWorkSuspensionById($data['id']);
        if (!$workSuspension) {
            throw new InvalidArgumentException('Work suspension not found');
        }

        if ($workSuspension->is_final) {
            throw new InvalidArgumentException('Work suspension is already finalized');
        }

        $workSuspension->updated_by = $data['approved_by'] ?? 'admin';
        // $workSuspension->approval_date = Carbon::parse($data['approval_date'])->toDateString();
        // $workSuspension->remarks = $data['remarks'] ?? null;
        $workSuspension->is_final =  $data['is_final'];

        $workSuspension->save();
        // if ($workSuspension->is_final) {
        //     $this->timeEntriesRepository->markTimeEntriesAsSuspended($workSuspension->id);
        // }


        $this->auditTrailService->log(
            'approved',
            'work_suspension',
            'Approved work suspension with ID: ' . $data['id'],
            null,
            $workSuspension->toArray()
        );

        return $workSuspension;
    }
}