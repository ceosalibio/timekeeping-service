<?php
namespace App\Services;
use App\Traits\HasValidationRules;
use App\Repositories\ScheduleRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Schedule;
use Carbon\Carbon;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Collection;


class ScheduleService
{
    use HasValidationRules;
    protected ScheduleRepository $scheduleRepository;
    protected AuditTrailService $auditTrailService;

    public function __construct(ScheduleRepository $scheduleRepository, AuditTrailService $auditTrailService   )
    {
        $this->scheduleRepository = $scheduleRepository;
        $this->auditTrailService = $auditTrailService;
    }

    /**
     * Get all schedules with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllSchedules(array $params = []): LengthAwarePaginator|Collection
    {
        // Step 1: Define your base validation rules (no operators yet)
        $baseRules = [
            'employee_id'    => 'nullable|string',
            'schedule_date'  => 'nullable|date_format:Y-m-d',
            'schedule_from'  => 'nullable|date_format:Y-m-d',
            'schedule_to'    => 'nullable|date_format:Y-m-d',
            'shift_id'       => 'nullable|integer|exists:shifts,id',
            'description'    => 'nullable|string',
            'page'           => 'nullable|integer|min:1',
            'limit'          => 'nullable|integer|min:1|max:1000',
        ];

        // Step 2: Merge in operator validation using your trait
        $rules = $this->withOperators($baseRules);

        // Step 3: Validate parameters
        $validator = Validator::make($params, $rules);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Retrieve validated data
        $filters = $validator->validated();

        // Step 5: Pagination defaults
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? null;

        // Optional: Logging to debug filters and operators
        \Log::info('Schedule filtering:', [
            'original_params' => $params,
            'validated' => $validator->validated(),
            'filters' => $filters
        ]);

        // Step 6: Fetch filtered schedules
        return $this->scheduleRepository->getFilteredSchedules($filters, $limit, $page);
    }
    /**
     * Find schedule by ID
     *
     * @param int $id
     * @return Schedule|null
     */
    public function findScheduleById(int $id): ?Schedule
    {
        return $this->scheduleRepository->findScheduleById($id);
    }

     /**
     * Create bulk schedules for multiple employees
     *
     * @param array $data
     * @return array
     * @throws InvalidArgumentException
     */
    public function createSchedule(array $data): array
    {
        $validator = Validator::make($data, [
            'employee_ids' => 'required|array',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'monday_shift_id' => 'required|exists:shifts,id',
            'tuesday_shift_id' => 'required|exists:shifts,id',
            'wednesday_shift_id' => 'required|exists:shifts,id',
            'thursday_shift_id' => 'required|exists:shifts,id',
            'friday_shift_id' => 'required|exists:shifts,id',
            'saturday_shift_id' => 'required|exists:shifts,id',
            'sunday_shift_id' => 'required|exists:shifts,id',
            'existing_schedule_option' => 'sometimes|required|in:add_update,remove,ignore',
            'days_options' => 'sometimes|array',
            'days_options.*.day' => 'required_with:days_options|integer|between:1,7',
            'days_options.*.action' => 'required_with:days_options|in:add_update,remove,ignore',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $startDate = Carbon::parse($data['start_date']);
        $endDate = Carbon::parse($data['end_date']);
        
        // Map days to shift_ids
        $dayShiftMap = [
            1 => $data['monday_shift_id'],
            2 => $data['tuesday_shift_id'],
            3 => $data['wednesday_shift_id'],
            4 => $data['thursday_shift_id'],
            5 => $data['friday_shift_id'],
            6 => $data['saturday_shift_id'],
            7 => $data['sunday_shift_id'],
        ];
        
        // Default option for existing schedules
        $defaultOption = $data['existing_schedule_option'] ?? 'add_update';
        
        // Individual day options (overrides the default option)
        $dayOptions = [];
        if (!empty($data['days_options'])) {
            foreach ($data['days_options'] as $dayOption) {
                $dayOptions[$dayOption['day']] = $dayOption['action'];
            }
        }

        $scheduleData = [];
        $daysToRemove = [];
        $daysToIgnore = [];

        // Prepare all schedule data
        foreach ($data['employee_ids'] as $employeeId) {
            $currentDate = clone $startDate;
            while ($currentDate <= $endDate) {
                $dayOfWeek = $currentDate->dayOfWeek ?: 7; // Convert 0 (Sunday) to 7
                $dateStr = $currentDate->format('Y-m-d');
                
                // Determine action for this specific day
                $dayAction = $dayOptions[$dayOfWeek] ?? $defaultOption;
                
                if ($dayAction === 'remove') {
                    // Collect days to remove
                    $daysToRemove[] = [
                        'employee_id' => $employeeId,
                        'date' => $dateStr
                    ];
                } else if ($dayAction === 'ignore') {
                    // Collect days to ignore
                    $daysToIgnore[] = [
                        'employee_id' => $employeeId,
                        'date' => $dateStr
                    ];
                } else {
                    // Default: add/update
                    $scheduleData[] = [
                        'employee_id' => $employeeId,
                        'shift_id' => $dayShiftMap[$dayOfWeek],
                        'schedule_date' => $dateStr,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                $currentDate->addDay();
            }
        }

        // Let repository handle the bulk operations with the specified actions
        $result = $this->scheduleRepository->createSchedule(
            $scheduleData, 
            $daysToRemove, 
            $daysToIgnore
        );
        
        // Create a comprehensive response that includes all processed data
        $response = [
            'created_updated' => $result['created'],
            'created_count' => $result['created_count'],
            'updated_count' => $result['updated_count'],
            'removed' => $daysToRemove, // Include actual data for removed items
            'removed_count' => $result['removed_count'],
            'ignored' => $daysToIgnore, // Include actual data for ignored items
            'ignored_count' => $result['ignored_count'],
            'summary' => [
                'total_processed' => $result['created_count'] + $result['updated_count'] + $result['removed_count'] + $result['ignored_count'],
                'employee_count' => count($data['employee_ids']),
                'date_range' => [
                    'start' => $data['start_date'],
                    'end' => $data['end_date']
                ]
            ]
        ];
        
        $this->auditTrailService->log(
            'created',
            'schedule',
            'Bulk schedule creation/update with options',
            null,
            $response['summary']
        );
        
        return $response;
    }


    public function updateSchedule(int $id, array $data): ?Schedule
    {
        $validator = Validator::make($data, [
            'employee_id' => 'sometimes|required|string',
            'shift_id' => 'sometimes|required|integer|exists:shifts,id',
            'schedule_date' => 'sometimes|required|date',
            'description' => 'sometimes|nullable|string',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $oldSchedule = $this->scheduleRepository->findScheduleById($id);
        if (!$oldSchedule) {
            throw new InvalidArgumentException('Schedule not found');
        }
        $result = $this->scheduleRepository->updateSchedule($id, $data);


        $this->auditTrailService->log(
            'updated',
            'schedule',
            'Updated schedule with ID: ' . $id,
            $oldSchedule->toArray(),
            $result ? $result->toArray() : null
        );

        return $result;
    }

    /**
     * Delete schedule by ID
     *
     * @param int $id
     * @return bool
     */ 
    public function deleteSchedule(int $id): bool
    {
        $oldSchedule = $this->scheduleRepository->findScheduleById($id);
        if (!$oldSchedule) {
            throw new InvalidArgumentException('Schedule not found');
        }

        $result = $this->scheduleRepository->deleteSchedule($id);
        
        $this->auditTrailService->log(
            'deleted',
            'schedule',
            'Deleted schedule with ID: ' . $id,
            $oldSchedule->toArray(),
            null
        );
        return $result;
    }


    public function createUpdateSingleSchedule(array $data) :?Schedule
    {
        // Validate and process the incoming data
        $validator = Validator::make($data, [
            'employee_id' => 'required|string',
            'shift_id' => 'required|integer|exists:shifts,id',
            'schedule_date' => 'required|date',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $result = $this->scheduleRepository->createUpdateSingleSchedule($data);

        $this->auditTrailService->log(
            'created/updated',
            'schedule',
            'Created/Updated single schedule for employee ID: ' . $data['employee_id'] . ' on date: ' . $data['schedule_date'],
            null,
            $result ? $result->toArray() : null
        );

        return $result;
    }

}
