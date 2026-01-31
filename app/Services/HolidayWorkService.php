<?php
namespace App\Services;
use App\Models\HolidayWork;
use App\Repositories\HolidayWorkRepository;
use App\Repositories\TimeEntriesRepository;
use App\Repositories\BiometricRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\HolidayRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;
use Illuminate\Support\Facades\Validator;
use App\Services\AuditTrailService;
use App\Services\LeaveReturnService;
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon;

class HolidayWorkService
{
    protected HolidayWorkRepository $holidayWorkRepository;
    protected TimeEntriesRepository $timeEntriesRepository;
    protected AuditTrailService $auditTrailService;
    protected LeaveReturnService $leaveReturnService;
    protected BiometricRepository $biometricRepository;
    protected ScheduleRepository $scheduleRepository;
    protected HolidayRepository $holidayRepository;

    public function __construct(HolidayWorkRepository $holidayWorkRepository,TimeEntriesRepository $timeEntriesRepository, AuditTrailService $auditTrailService, LeaveReturnService $leaveReturnService, BiometricRepository $biometricRepository, ScheduleRepository $scheduleRepository, HolidayRepository $holidayRepository)
    {
        $this->holidayWorkRepository = $holidayWorkRepository;
        $this->timeEntriesRepository = $timeEntriesRepository;
        $this->auditTrailService = $auditTrailService;
        $this->leaveReturnService = $leaveReturnService;
        $this->biometricRepository = $biometricRepository;
        $this->scheduleRepository = $scheduleRepository;
        $this->holidayRepository = $holidayRepository;
    }

    /**
     * Get all holiday work entries with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllHolidayWorks(array $params = []): LengthAwarePaginator|Collection
    {
        $validator = Validator::make($params, [
            'employee_id' => 'nullable|string',
            'date_filed' => 'nullable|date_format:Y-m-d',
            'holiday_date' => 'nullable|date_format:Y-m-d',
            'reason' => 'nullable|string',
            'status' => 'nullable|string|in:pending,approved,rejected',
            'operator' => 'nullable|string',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:1000',
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $filters = $this->processFilters($params);
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? null;

        return $this->holidayWorkRepository->getFilteredHolidayWorks($filters, $limit, $page);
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
     * Create a new holiday work entry
     *
     * @param array $data
     * @param string $createdBy
     * @return HolidayWork|array
     * @throws InvalidArgumentException
     */

    public function createHolidayWork(array $data, string $createdBy)
    {
         $holidayData = $this->holidayRepository->getHolidayByDate($data['holiday_date']);
        // echo json_encode($holidayData);
         if (!$holidayData) {
            throw new InvalidArgumentException("No holiday found for the given holiday_date: " . $data['holiday_date']);
        }

        // Check if we're creating for multiple employees (using 'employees' array)
        if (isset($data['employees']) && is_array($data['employees']) && count($data['employees']) > 0) {
            return $this->createMultipleHolidayWorks($data, $createdBy, $holidayData);
        }
        
        // Check if employee_id is an array (multiple employees)
        if (isset($data['employee_id']) && is_array($data['employee_id']) && count($data['employee_id']) > 0) {
            // Convert to 'employees' format
            $data['employees'] = $data['employee_id'];
            unset($data['employee_id']);
            return $this->createMultipleHolidayWorks($data, $createdBy, $holidayData);
        }
       

        // Single employee validation
        $validator = Validator::make($data, [
            'employee_id' => 'required|string',
            'holiday_date' => 'required|date_format:Y-m-d',
            'date_filed' => 'required|date_format:Y-m-d',
            'reason' => 'nullable|string',
            'remarks' => 'nullable|string',
            'approver' => 'nullable|string',
            'status' => 'nullable|string|in:pending,approved,rejected',
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $data['created_by'] = $createdBy;
        $data['updated_by'] = $createdBy;
        if (!isset($data['status'])) {
            $data['status'] = 'pending';
        }

        $employeeId = $data['employee_id'];
        $holidayWork = $this->holidayWorkRepository->createHolidayWork($data);
        
        $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($employeeId, $data['holiday_date']);
        $timeEntryData = [
            'employee_id' => $employeeId,
            'holiday_id' => $holidayData->id,
            'schedule_id' => $schedule->id ?? null,
            'biometric_id' => $this->biometricRepository->getBiometricIdByEmployeeId($employeeId),
        ];
        $this->timeEntriesRepository->createTimeEntry($timeEntryData);
        
        // update in time entries
        $timeEntry = $this->timeEntriesRepository->updateHoliday($holidayData->id, [
            ...$data,
            'employee_id' => $employeeId,
        ]);
        
        $this->auditTrailService->log(
            'created',
            'holiday_work',
            'created employee work on holiday',
             null,
              $holidayWork->toArray()
            );

        return $holidayWork;
    }

    /**
     * Update an existing holiday work entry
     *
     * @param int $id
     * @param array $data
     * @param string $updatedBy
     * @return bool
     * @throws InvalidArgumentException
     */
    public function updateHolidayWork(int $id, array $data)
    {
        $validator = Validator::make($data, [
            'employee_id' => 'nullable|string',
            'holiday_date' => 'nullable|date_format:Y-m-d',
            'date_filed' => 'nullable|date_format:Y-m-d',
            'reason' => 'nullable|string',
            'remarks' => 'nullable|string',
            'approver' => 'nullable|string',
            'status' => 'nullable|string|in:pending,approved,rejected',
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $data['updated_by'] = $updatedBy ?? 'admin';

        return $this->holidayWorkRepository->updateHolidayWork($id, $data);
    }

    /**
     * Find a holiday work entry by its ID
     *
     * @param int $id
     * @return HolidayWork|null
     */
    public function findHolidayWorkById(int $id): ?HolidayWork
    {
        return $this->holidayWorkRepository->findHolidayWorkById($id);
    }

    /**
     * Delete a holiday work entry by its ID
     *
     * @param int $id
     * @return bool
     */
    public function deleteHolidayWork(int $id): bool
    {
        return $this->holidayWorkRepository->deleteHolidayWork($id);
    }   
    
    /**
     * Create holiday work entries for multiple employees
     *
     * @param array $data
     * @param string $createdBy
     * @return array
     * @throws InvalidArgumentException
     */
    protected function createMultipleHolidayWorks(array $data, string $createdBy,  $holidayData): array
    {
        // echo json_encode($holidayData);
        $validator = Validator::make($data, [
            'employees' => 'required|array|min:1',
            'employees.*' => 'required|string',
            'holiday_date' => 'required|date_format:Y-m-d',
            'date_filed' => 'required|date_format:Y-m-d',
            'reason' => 'nullable|string',
            'remarks' => 'nullable|string',
            'approver' => 'nullable|string',
            'status' => 'nullable|string|in:pending,approved,rejected',
        ]);
        
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $createdEntries = [];
        $baseData = [
            'holiday_date' => $data['holiday_date'],
            'date_filed' => $data['date_filed'],
            'reason' => $data['reason'] ?? null,
            'remarks' => $data['remarks'] ?? null,
            'approver' => $data['approver'] ?? null,
            'status' => $data['status'] ?? 'pending',
            'created_by' => $createdBy,
            'updated_by' => $createdBy
        ];

        foreach ($data['employees'] as $employeeId) {
            $entryData = array_merge($baseData, ['employee_id' => $employeeId]);
            // echo json_encode($entryData);

            $holidayWork = $this->holidayWorkRepository->createHolidayWork($entryData);

           
            $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($employeeId, $data['holiday_date']);
            // echo json_encode($holidayData->id);
            $timeEntryData = [
                'employee_id' => $employeeId,
                'holiday_id' => $holidayData->id,
                'schedule_id' => $schedule->id ?? null,
                'biometric_id' => $this->biometricRepository->getBiometricIdByEmployeeId($employeeId),
            ];
            // echo json_encode($timeEntryData);
            $this->timeEntriesRepository->createTimeEntry($timeEntryData);
            //  // Pass employee_id inside $data so repository can filter correctly
            $timeEntry = $this->timeEntriesRepository->updateHoliday($holidayData->id, [
                ...$data,
                'employee_id' => $employeeId,
            ]);

            $this->auditTrailService->log(
                'created',
                'holiday_work',
                "created holiday work for employee {$employeeId}",
                null,
                $holidayWork->toArray()
            );
            $this->leaveReturnService->returnLeaveForSuspendedWorkOrHolidays(
                $timeEntry->toArray(),
                'holidays',
                $holidayWork->toArray()
            );

            $createdEntries[] = $holidayWork;
        }

        return $createdEntries;
    }
}