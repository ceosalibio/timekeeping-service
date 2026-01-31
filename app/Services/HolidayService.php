<?php
namespace App\Services;
use App\Traits\HasValidationRules;
use App\Repositories\HolidayRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use App\Services\AuditTrailService;
use App\Models\Holiday;
use Illuminate\Database\Eloquent\Collection;

class HolidayService
{
    use HasValidationRules;
    protected HolidayRepository $holidayRepository;
    protected AuditTrailService $auditTrailService;

    public function __construct(HolidayRepository $holidayRepository, AuditTrailService $auditTrailService)
    {
        $this->holidayRepository = $holidayRepository;
        $this->auditTrailService = $auditTrailService;
    }

    /**
     * Get all holidays with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllHolidays(array $params = []): LengthAwarePaginator|Collection
    {
        // Step 1: Define base validation rules (no operators yet)
        $baseRules = [
            'holiday_date' => 'nullable|date_format:Y-m-d',
            'name'         => 'nullable|string|max:255',
            'type'         => 'nullable|string|in:regular,special,non-working',
            'page'         => 'nullable|integer|min:1',
            'limit'        => 'nullable|integer|min:1|max:1000',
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

        // Step 6: Logging for debugging filters and operators
        \Log::info('Holiday filtering:', [
            'original_params' => $params,
            'validated' => $validator->validated(),
            'filters' => $filters,
        ]);

        // Step 7: Fetch filtered holidays
        return $this->holidayRepository->getFilteredHolidays($filters, $limit, $page);
    }

    /**
     * Find a holiday by its ID
     *
     * @param int $id
     * @return Holiday|null
     */
    public function findHolidayById(int $id): ?Holiday
    {
        return $this->holidayRepository->findHolidayById($id);
    }

    /**
     * Create a new holiday
     *
     * @param array $data
     * @return Holiday
     * @throws InvalidArgumentException
     */
    public function createHoliday(array $data): Holiday
    {
        // Debug logging
        \Log::info('Creating holiday with data:', $data);

        $validator = Validator::make($data, [
            'holiday_date' => 'required|date_format:Y-m-d',
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'is_active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $newHoliday = $this->holidayRepository->createHoliday($data);
        $this->auditTrailService->log(
            'created',
            'holiday',
            'Created new holiday',
            null,
            $newHoliday->toArray()
        );

        return $newHoliday;
    }

    /**
     * Update an existing holiday
     *
     * @param int $id
     * @param array $data
     * @return Holiday|null
     * @throws InvalidArgumentException
     */
    public function updateHoliday(int $id, array $data): ?Holiday
    {
        $validator = Validator::make($data, [
            'holiday_date' => 'nullable|date_format:Y-m-d|unique:holidays,holiday_date,' . $id,
            'name' => 'nullable|string|max:255',
            'type' => 'nullable|string|in:regular,special',
            // 'is_active' => 'nullable|boolean'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $oldHoliday = $this->holidayRepository->findHolidayById($id);
        if (!$oldHoliday) {
            throw new InvalidArgumentException('Holiday not found');
        }
        $result = $this->holidayRepository->updateHoliday($id, $data);
        $this->auditTrailService->log(
            'updated',
            'holiday',
            'Updated holiday with ID: ' . $id,
            $oldHoliday->toArray(),
            $result ? $result->toArray() : null
        );

        return $result;
    }
    /**
     * Delete a holiday by its ID
     *
     * @param int $id
     * @return bool
     */ 

    public function deleteHoliday(int $id): bool
    {
        // Get the current holiday data before deletion
        $holiday = $this->holidayRepository->findHolidayById($id);
        $oldValues = $holiday->toArray();
        
        // Delete the holiday
        $result = $this->holidayRepository->deleteHoliday($id);
        
        if ($result) {
            // Log the deletion in audit trail
            $this->auditTrailService->log(
                'deleted',
                'holiday',
                'Deleted holiday with ID: ' . $id,
                $oldValues,
                null
            );
        }

        return $result;
    }
}