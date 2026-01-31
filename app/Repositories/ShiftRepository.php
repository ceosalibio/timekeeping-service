<?php
namespace App\Repositories;
use App\Models\Shift;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Helpers\QueryHelper;

class ShiftRepository
{
    /**
     * Get filtered and paginated shifts.
     *
     * @param array $filters
     * @param int|null $perPage
     * @param int $page
     * @return LengthAwarePaginator|Collection
     */
    public function getFilteredShifts(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = Shift::query();

        QueryHelper::applyFilters($query, $filters, [
            'time_in' => 'time',
            'time_out' => 'time',
            'break_in' => 'time',
            'break_out' => 'time',
            'max_time_in' => 'time',
            'is_no_break' => 'boolean',
            'is_remote' => 'boolean',
            'is_traverse' => 'boolean',
            'description' => 'string',
            'min_work_hours' => 'number',
            'color' => 'string'
        ]);

        // Add sorting if needed
        $query->orderBy('time_in', 'asc');
        
        // Debug logging
        \Log::info('Shift query:', [
            'filters' => $filters,
            'sql' => $query->toSql(),
            'bindings' => $query->getBindings()
        ]);
        if($perPage){;
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
        
    }

    /**
     * Find a shift by its ID.
     *
     * @param int $id
     * @return Shift|null
     */
    public function findShiftById(int $id): ?Shift
    {
        return Shift::find($id);
    }

    /**
     * Create a new shift if it doesn't already exist.
     *
     * @param array $data
     * @return array Returns [Shift object, bool isNewlyCreated]
     */
    public function createShift(array $data): array
    {

        // Check if a shift with the same key attributes already exists
        $existingShift = Shift::where('time_in', $data['time_in'])
            ->where('time_out', $data['time_out'])
            ->where('break_in', $data['break_in'] ?? '')
            ->where('break_out', $data['break_out'] ?? '')
            ->where('description', $data['description'] ?? '')
            ->first();
            
        if ($existingShift) {
            return [$existingShift, false]; // Return existing shift with flag indicating it was not newly created
        }
        
        return [Shift::create($data), true]; // Return new shift with flag indicating it was newly created
    }

    /**
     * Update an existing shift.
     *
     * @param int $id
     * @param array $data
     * @return Shift|null
     */
    public function updateShift(int $id, array $data): ?Shift
    {
        $shift = Shift::find($id);
        if ($shift) {
            $shift->update($data);
        }
        return $shift;
    }

    /**
     * Delete a shift by its ID.
     *
     * @param int $id
     * @return bool
     */
    public function deleteShift(int $id): bool
    {
        $shift = Shift::find($id);
        if ($shift) {
            return (bool) $shift->delete();
        }
        return false;
    }


    // create shift for no schedule
    public function createNoScheduleShift(array $data): Shift
    {
        return Shift::create($data);
    }
}