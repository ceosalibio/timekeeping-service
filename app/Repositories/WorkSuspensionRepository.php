<?php
namespace App\Repositories;
use App\Models\WorkSuspension;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use App\Helpers\QueryHelper;

class WorkSuspensionRepository
{
    /**
     * Get filtered and paginated work suspensions.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredWorkSuspensions(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        // $query = WorkSuspension::query()->with('schedule');
        $query = WorkSuspension::query();
        QueryHelper::applyFilters($query, $filters,[
            'date_suspended' => 'date',
            'description' => 'string',
            'name' => 'string',
            'is_whole_day' => 'boolean',
            'is_final' => 'boolean'

        ]);
        



        // // Date filters
        // if (!empty($filters['start_date'])) {
        //     $query->where('date_suspended', '>=', $filters['start_date']);
        // }

        // if (!empty($filters['end_date'])) {
        //     $query->where('date_suspended', '<=', $filters['end_date']);
        // }

        // // Description filter
        // if (!empty($filters['description'])) {
        //     $query->where('description', 'like', "%{$filters['description']}%");
        // }

        // // Description filter
        // if (!empty($filters['name'])) {
        //     $query->where('name', 'like', "%{$filters['name']}%");
        // }

        // if (!empty($filters['is_whole_day'])) {
        //     $query->where('is_whole_day', filter_var($filters['is_whole_day'], FILTER_VALIDATE_BOOLEAN));
        // }


        // Status filter
        // if (isset($filters['is_active'])) {
        //     $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        // }

        $query->orderBy('date_suspended', 'asc');
        if($perPage){
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }

    /**
     * Find a work suspension by its ID.
     *
     * @param int $id
     * @return WorkSuspension|null
     */
    public function findWorkSuspensionById(int $id): ?WorkSuspension
    {
        return WorkSuspension::find($id);
    }

    /**
     * Create or update a work suspension.
     *
     * @param array $data
     * @return WorkSuspension
     */
    public function createWorkSuspension(array $data): WorkSuspension
    {
        return WorkSuspension::updateOrCreate(
            ['date_suspended' => $data['date_suspended'] ?? null],
            $data
        );
    }

    /**
     * Update a work suspension.
     * @param int $id
     * @param array $data
     * @return WorkSuspension|null
     */
    public function updateWorkSuspension(int $id, array $data): ?WorkSuspension
    {
        $workSuspension = WorkSuspension::find($id);
        if ($workSuspension) {
            $workSuspension->update($data);
            return $workSuspension;
        }
        return null;
    }

    /**
     * Delete a work suspension by its ID.
     *
     * @param int $id
     * @return bool
     */

    public function deleteWorkSuspension(int $id): bool
    {
        $workSuspension = WorkSuspension::find($id);
        if ($workSuspension) {
            return $workSuspension->delete();
        }
        return false;
    }

}
