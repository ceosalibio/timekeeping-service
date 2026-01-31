<?php 
namespace App\Services;
use App\Traits\HasValidationRules;
use App\Repositories\ScheduleRepository;
use App\Repositories\TimeEntriesRepository;
use App\Repositories\BiometricRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\TimeEntries;
use Carbon\Carbon;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Collection;

class WFHService
{
    use HasValidationRules;
    protected TimeEntriesRepository $timeEntriesRepository;
    protected AuditTrailService $auditTrailService;
    protected ScheduleRepository $scheduleRepository;
    protected BiometricRepository $biometricRepository;

    public function __construct(TimeEntriesRepository $timeEntriesRepository, AuditTrailService $auditTrailService, ScheduleRepository $scheduleRepository, BiometricRepository $biometricRepository)
    {
        $this->timeEntriesRepository = $timeEntriesRepository;
        $this->auditTrailService = $auditTrailService;
        $this->scheduleRepository = $scheduleRepository;
        $this->biometricRepository = $biometricRepository;
    }

    /**
     * Get all WFH entries with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllWFHEntries(array $params = []): LengthAwarePaginator|Collection
    {
        // Step 1: Define base validation rules (no operators yet)
        $baseRules = [
            'employee_id'   => 'nullable|string',
            'time_in'       => 'nullable|date_format:Y-m-d H:i:s',
            'time_out'      => 'nullable|date_format:Y-m-d H:i:s',
            'shift_id'      => 'nullable|integer|exists:shifts,id',
            'schedule_id'   => 'nullable|integer|exists:schedules,id',
            'schedule_date' => 'nullable|date_format:Y-m-d',
            'break_in'      => 'nullable|date_format:H:i:s',
            'break_out'     => 'nullable|date_format:H:i:s',
            'page'          => 'nullable|integer|min:1',
            'limit'         => 'nullable|integer|min:1|max:1000',
        ];

        // Step 2: Merge in operator validation using your trait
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
        $filters['is_remote'] = true; // Ensure we only get WFH entries

        // Step 6: Logging for debugging filters and operators
        \Log::info('WFH Entry filtering:', [
            'original_params' => $params,
            'validated' => $validator->validated(),
            'filters' => $filters,
        ]);

        // Step 7: Fetch filtered work-from-home entries
        return $this->timeEntriesRepository->getFilteredTimeEntries($filters, $limit, $page);
    }


    /**
     * Find a time entry by its ID
     *
     * @param int $id
     * @return TimeEntries|null
     */
    public function findTimeEntryById(int $id): ?TimeEntries
    {
        return $this->timeEntriesRepository->findTimeEntryById($id);
    }

    public function createTimeEntry(array $data): TimeEntries
    {
        $validator = Validator::make($data, [
            'employee_id' => 'required|string',
            'time_in' => 'nullable|boolean',
            'time_out' => 'nullable|boolean',
            'schedule_date' => 'required|date_format:Y-m-d',
            'break_in' => 'nullable|boolean',
            'break_out' => 'nullable|boolean',
            'is_remote' => 'sometimes|boolean',
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Ensure employee_id is linked to a biometric_id
        $biometricId = $this->biometricRepository->getBiometricIdByEmployeeId($data['employee_id']);
        if (!$biometricId) {
            throw new InvalidArgumentException("The provided employee_id is not linked to any biometric_id.");
        }

        // Get schedule for the employee and date
        $schedule = $this->scheduleRepository->getSchedulesByEmployeeAndDateTimeIn($data['employee_id'], $data['schedule_date']);
        
        // Check if schedule exists
        if (!$schedule) {
            throw new InvalidArgumentException("No schedule found for employee {$data['employee_id']} on date {$data['schedule_date']}");
        }
        
        // Check if the shift allows remote work
        if (!$schedule->shift || !$schedule->shift->is_remote) {
            throw new InvalidArgumentException("The schedule for the given date is not marked as remote work.");
        }
     
        // if((!empty($data["break_in"]) || !empty($data["break_out"])) && $schedule->shift->is_no_break) {
        //     throw new InvalidArgumentException("The shift for the given date does not have a break_in time.");
        // }

        $currentTime = now();
        // Prepare data for time entry creation
        $data['biometric_id'] = $biometricId; // Set biometric_id from employee_id
        // Always set schedule_id from the found schedule
        $data['schedule_id'] = $schedule->id;
        
        
        // Process time_in if provided
        if(!empty($data["time_in"])) {
            $data['time_in'] = $currentTime->format('Y-m-d H:i:s');
        } 

        // Process break_in if provided
        if(!empty($data["break_in"])) {
            $data['break_in'] = $currentTime->format('H:i:s');
        }

        // Process break_out if provided
        if(!empty($data["break_out"])) {
            $data['break_out'] = $currentTime->format('H:i:s');
        }

        // Process time_out if provided
        if(!empty($data["time_out"])) {
            $data['time_out'] = $currentTime->format('Y-m-d H:i:s');
        } 
        
        // Remove schedule_date as it's not needed for time entry creation
        unset($data['schedule_date']);
        
        \Log::info('Creating WFH time entry with data:', $data);
        
        try {
            $timeEntry = $this->timeEntriesRepository->createTimeEntry($data);
            $this->timeEntriesRepository->updateTotalHoursAndDays($timeEntry->id);
            $this->auditTrailService->log(
                'created',
                'time_entry',
                'Created time entry with ID: ' . $timeEntry->id,
                null,
                $timeEntry->toArray()
            );


            
            \Log::info('WFH time entry created successfully', ['id' => $timeEntry->id]);
        } catch (\Exception $e) {
            \Log::error('Failed to create WFH time entry: ' . $e->getMessage(), [
                'data' => $data,
                'exception' => get_class($e),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
        
        unset($data['time_in'], $data['time_out'], $data['break_in'], $data['break_out'], $data['is_remote']);
        $data["time"] = $currentTime->format('Y-m-d H:i:s');
        $data["sync_status"] = 1;  // Synced
        $data["device_name"] = 'WFH';
        $biometric = $this->biometricRepository->createBiometric($data);
        $this->auditTrailService->log(
            'created',
            'biometric',
            'Created biometric entry with ID: ' . $biometric->id,
            null,
            $biometric->toArray()
        );

        return $timeEntry;
    }

  

    /**
     * Update a time entry
     *
     * @param int $id
     * @param array $data
     * @return TimeEntries
     * @throws InvalidArgumentException
     */    public function updateTimeEntry(int $id, array $data): TimeEntries
    {
        $validator = Validator::make($data, [
            'employee_id' => 'nullable|string',
            'time_in' => 'nullable|date_format:Y-m-d H:i:s',
            'time_out' => 'nullable|date_format:Y-m-d H:i:s',
            'shift_id' => 'nullable|integer|exists:shifts,id',
            'schedule_id' => 'nullable|integer|exists:schedules,id',
            'schedule_date' => 'nullable|date_format:Y-m-d',
            'break_in' => 'nullable|date_format:H:i:s',
            'break_out' => 'nullable|date_format:H:i:s',
            'is_remote' => 'sometimes|boolean',
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $timeEntry = $this->timeEntriesRepository->findTimeEntryById($id);
        if (!$timeEntry) {
            throw new InvalidArgumentException("Time entry with ID {$id} not found.");
        }

        $updatedEntry = $this->timeEntriesRepository->updateTimeEntry($id, $data);
        $this->auditTrailService->log('update', 'time_entries', $id, auth()->user()->employee_id ?? null, "Updated time entry ID {$id}");

        return $updatedEntry;
    }

}

    

   
