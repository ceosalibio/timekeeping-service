<?php
namespace App\Repositories;
use App\Models\OfficialBusiness;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use App\Helpers\QueryHelper;
use Carbon\Carbon;
class OfficialBusinessRepository
{
    /**
     * Get filtered and paginated official business entries.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredOfficialBusiness(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = OfficialBusiness::query()->with(['employee']);

        $fields = [
            'employee_id' => 'string',
            'date_filed' => 'date',
            'date_ob' => 'date',
            'time_start' => 'time',
            'time_end' => 'time',
            'reason' => 'string',
            'status' => 'string',
            'remarks' => 'string'
        ];

        QueryHelper::applyFilters($query, $filters, $fields);

        $query->orderBy('date_ob', 'asc');
        if($perPage){;
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }

    /**
     * Find an official business entry by its ID.
     *
     * @param int $id
     * @return OfficialBusiness|null
     */
    public function findOfficialBusinessById(int $id): ?OfficialBusiness
    {
        return OfficialBusiness::query()->with(['employee'])->find($id);
    }

    /**
     * Create a new official business entry.
     *
     * @param array $data
     * @return OfficialBusiness
     */
    public function createOfficialBusiness(array $data): OfficialBusiness
    {
        $officialBusiness = OfficialBusiness::updateOrCreate([
            'employee_id' => $data['employee_id'],
            'date_ob' => $data['date_ob'],
        ], $data);
        return $officialBusiness;
    }

    /**
     * Update an existing official business entry.
     *
     * @param int $id
     * @param array $data
     * @return OfficialBusiness|null
     */
    public function updateOfficialBusiness(int $id, array $data): ?OfficialBusiness
    {
        $officialBusiness = $this->findOfficialBusinessById($id);
        if ($officialBusiness) {
            $officialBusiness->update($data);
            return $officialBusiness;
        }
        return null;
    }

    /**
     * Delete an official business entry by its ID.
     *
     * @param int $id
     * @return bool
     */
    public function deleteOfficialBusiness(int $id): bool
    {
        $officialBusiness = $this->findOfficialBusinessById($id);
        if ($officialBusiness) {
            return $officialBusiness->delete();
        }
        return false;
    }
}