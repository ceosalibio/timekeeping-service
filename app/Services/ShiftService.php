<?php
namespace App\Services;
use App\Traits\HasValidationRules;
use App\Repositories\ShiftRepository;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Shift;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon;

class ShiftService
{
    use HasValidationRules;
    protected ShiftRepository $shiftRepository;
    protected AuditTrailService $auditTrailService;

    public function __construct(ShiftRepository $shiftRepository, AuditTrailService $auditTrailService)
    {
        $this->shiftRepository = $shiftRepository;
        $this->auditTrailService = $auditTrailService;
    }

    /**
     * Get all shifts with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator|\Illuminate\Database\Eloquent\Collection
     * @throws InvalidArgumentException
     */
    public function getAllShifts(array $params = []): LengthAwarePaginator|Collection
    {

        // Convert string booleans to actual booleans
        foreach (['is_remote', 'is_traverse', 'is_no_break'] as $key) {
            if (isset($params[$key])) {
                $params[$key] = filter_var($params[$key], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }
        }

        // ✅ Define your base validation rules first
        $baseRules = [
            'time_in' => 'nullable|date_format:H:i:s',
            'time_out' => 'nullable|date_format:H:i:s',
            'is_no_break' => 'nullable|boolean',
            'is_remote' => 'nullable|boolean',
            'is_traverse' => 'nullable|boolean',
            'max_time_in' => 'nullable|date_format:H:i:s',
            'break_in' => 'nullable|date_format:H:i:s',
            'break_out' => 'nullable|date_format:H:i:s',
            'description' => 'nullable|string',
            'min_work_hours' => 'nullable|numeric',
            'color' => 'nullable|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100'
        ];

        $rules = $this->withOperators($baseRules);

        // ✅ Validate input
        $validator = Validator::make($params, $rules);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        // Retrieve validated data
        $filters = $validator->validated();
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? null;
        
        // Debug logging to help diagnose filter issues
        \Log::info('Shift filtering:', [
            'original_params' => $params,
            'processed_filters' => $filters
        ]);

        return $this->shiftRepository->getFilteredShifts($filters, $limit, $page);
    }

    /**
     * Process and sanitize filter parameters
     *
     * @param array $params
     * @return array
     */
    private function processFilters(array $params): array
    {
        // Keep only provided, non-null and non-empty filter params
        return array_filter($params, fn($value) => !is_null($value) && $value !== '');
    }

    /**
     * Find a shift by its ID
     *
     * @param int $id
     * @return Shift|null
     */
    public function findShiftById(int $id): ?Shift
    {
        return $this->shiftRepository->findShiftById($id);
    }

    /**
     * Create a new shift
     *
     * @param array $data
     * @return array Returns [Shift object, string message]
     * @throws InvalidArgumentException
     */
    public function createShift(array $data): array
    {
      
        $this->validateBusinessRules($data);
        
        if (isset($data['is_no_break']) && $data['is_no_break'] === true) {
            $data['break_in'] = null;
            $data['break_out'] = null;
        }
        
        // Detect overnight shift and set is_overnight flag
        if (isset($data['time_in'], $data['time_out'])) {
            $timeIn = Carbon::parse($data['time_in']);
            $timeOut = Carbon::parse($data['time_out']);
            
            // If time_out is before or equal to time_in, it's an overnight shift
            if ($timeOut->format('H:i:s') <= $timeIn->format('H:i:s')) {
                $data['is_overnight'] = true;
                
                \Log::info('Overnight shift detected:', [
                    'time_in' => $data['time_in'],
                    'time_out' => $data['time_out'],
                    'is_overnight' => true
                ]);
            } else {
                $data['is_overnight'] = false;
            }
        }
        
        // Check if min_work_hours exists before calculating total_days
        if (isset($data['min_work_hours'])) {
            $data['total_days'] = $data['min_work_hours'] / 8;
        }

        [$shift, $isNewlyCreated] = $this->shiftRepository->createShift($data);
        
        $message = $isNewlyCreated 
            ? 'Shift schedule created successfully' 
            : 'Shift schedule already exists';

        // Log the event
        if ($isNewlyCreated) {
            $this->auditTrailService->log(
                'created',
                'Shift',
                'Created a new shift with ID: ' . $shift->id,
                null, // No old values for creation
                $data  // New values are the input data
            );
        } else {
            $this->auditTrailService->log(
                'accessed',
                'Shift',
                'Attempted to create a shift that already exists with ID: ' . $shift->id,
                null,
                $data
            );
        }

        return [$shift, $message];
    }

    /**
     * Validate business rules for shift data
     *
     * @param array $data
     * @throws InvalidArgumentException
     */
    private function validateBusinessRules(array $data): void
    {

        // Validate shift times
        if (isset($data['time_in'], $data['time_out'])) {
            try {
                // Parse times without date first
                $timeIn = Carbon::parse($data['time_in']);
                $timeOut = Carbon::parse($data['time_out']);
                
                // Set base date for both times
                $baseDate = Carbon::today();
                $timeIn->setDate($baseDate->year, $baseDate->month, $baseDate->day);
                $timeOut->setDate($baseDate->year, $baseDate->month, $baseDate->day);
                
                // Add a day to time_out if it's before time_in (overnight shift)
                if ($timeOut->format('H:i:s') <= $timeIn->format('H:i:s')) {
                    $timeOut->addDay();
                }

                // Calculate duration
                $durationInHours = $timeIn->diffInHours($timeOut);

                // Debug logging
                \Log::info('Shift time validation:', [
                    'time_in_raw' => $data['time_in'],
                    'time_out_raw' => $data['time_out'],
                    'time_in_parsed' => $timeIn->format('Y-m-d H:i'),
                    'time_out_parsed' => $timeOut->format('Y-m-d H:i'),
                    'duration' => $durationInHours,
                    'is_overnight' => $timeOut->format('H:i') <= $timeIn->format('H:i')
                ]);

                // Store the calculated times for break validation
                $this->shiftTimeIn = $timeIn;
                $this->shiftTimeOut = $timeOut;

                if ($durationInHours <= 0) {
                    throw new InvalidArgumentException('Invalid shift duration');
                }

                if ($durationInHours > 24) {
                    throw new InvalidArgumentException('Shift duration cannot exceed 24 hours');
                }
            } catch (\Exception $e) {
                \Log::error('Time validation error:', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                throw new InvalidArgumentException('Invalid time format provided');
            }
        }

        // Validate break times
        if (!empty($data['is_no_break']) && $data['is_no_break'] === false) {
            if (empty($data['break_in']) || empty($data['break_out'])) {
                throw new InvalidArgumentException('Break times are required when break is enabled');
            }

            $breakIn = strtotime($data['break_in']);
            $breakOut = strtotime($data['break_out']);
            $timeIn = strtotime($data['time_in']);
            $timeOut = strtotime($data['time_out']);

            if ($breakIn < $timeIn || $breakOut > $timeOut) {
                throw new InvalidArgumentException('Break times must be within shift hours');
            }

            if ($breakOut <= $breakIn) {
                throw new InvalidArgumentException('Break out must be after break in');
            }
        }

        // Check if min_work_hours exists and is valid
        if (!isset($data['min_work_hours'])) {
            throw new InvalidArgumentException('Minimum working hours is required');
        }
        
        if (!is_numeric($data['min_work_hours']) || (float)$data['min_work_hours'] <= 0) {
            throw new InvalidArgumentException('Minimum working hours must be a positive number');
        }
        
        // Validate min_work_hours against shift duration
        if (isset($data['time_in'], $data['time_out'])) {
            try {
                $timeIn = Carbon::parse($data['time_in']);
                $timeOut = Carbon::parse($data['time_out']);
                
                // Set base date for both times
                $baseDate = Carbon::today();
                $timeIn->setDate($baseDate->year, $baseDate->month, $baseDate->day);
                $timeOut->setDate($baseDate->year, $baseDate->month, $baseDate->day);
                
                // Add a day to time_out if it's before time_in (overnight shift)
                if ($timeOut->format('H:i:s') <= $timeIn->format('H:i:s')) {
                    $timeOut->addDay();
                }
                
                // Calculate actual duration accounting for breaks
                $durationInHours = $timeIn->diffInHours($timeOut);
                $breakDuration = 0;
                
                if (isset($data['break_in'], $data['break_out']) && 
                    (!isset($data['is_no_break']) || $data['is_no_break'] === false)) {
                    $breakIn = Carbon::parse($data['break_in']);
                    $breakOut = Carbon::parse($data['break_out']);
                    $breakDuration = $breakIn->diffInMinutes($breakOut) / 60;
                }
                
                $actualWorkingHours = $durationInHours - $breakDuration;
                
                if ((float)$data['min_work_hours'] > $actualWorkingHours) {
                    throw new InvalidArgumentException('Minimum working hours (' . $data['min_work_hours'] . 
                        ') cannot exceed actual working hours (' . $actualWorkingHours . ')');
                }
            } catch (\Exception $e) {
                if (!$e instanceof InvalidArgumentException) {
                    \Log::error('Min working hours validation error:', [
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    throw new InvalidArgumentException('Error validating minimum working hours');
                }
                throw $e;
            }
        }
    }

    /**
     * Update an existing shift
     *
     * @param int $id
     * @param array $data
     * @return Shift|null
     * @throws InvalidArgumentException
     */
    public function updateShift(int $id, array $data): ?Shift
    {
        $this->validateBusinessRules($data);
    
        // Get the current shift data before update
        $oldShift = $this->shiftRepository->findShiftById($id);
        $oldValues = $oldShift->toArray();
        
        // Detect overnight shift and set is_overnight flag
        if (isset($data['time_in'], $data['time_out'])) {
            $timeIn = Carbon::parse($data['time_in']);
            $timeOut = Carbon::parse($data['time_out']);
            
            // If time_out is before or equal to time_in, it's an overnight shift
            if ($timeOut->format('H:i:s') <= $timeIn->format('H:i:s')) {
                $data['is_overnight'] = true;
                
                \Log::info('Overnight shift detected during update:', [
                    'shift_id' => $id,
                    'time_in' => $data['time_in'],
                    'time_out' => $data['time_out'],
                    'is_overnight' => true
                ]);
            } else {
                $data['is_overnight'] = false;
            }
        }
        
        // Update the shift
        $updatedShift = $this->shiftRepository->updateShift($id, $data);
        
        // Log the update in audit trail
        $this->auditTrailService->log(
            'updated',
            'Shift',
            'Updated shift with ID: ' . $id,
            $oldValues,
            $updatedShift->toArray()
        );

        return $updatedShift;
    }

    /**
     * Delete a shift
     *
     * @param int $id
     * @return bool
     */
    public function deleteShift(int $id): bool
    {
        // Get the current shift data before deletion
        $shift = $this->shiftRepository->findShiftById($id);
        $oldValues = $shift->toArray();
        
        // Delete the shift
        $result = $this->shiftRepository->deleteShift($id);
        
        if ($result) {
            // Log the deletion in audit trail
            $this->auditTrailService->log(
                'deleted',
                'Shift',
                'Deleted shift with ID: ' . $id,
                $oldValues,
                null // No new values for deletion
            );
        }

        return $result;
    }
}