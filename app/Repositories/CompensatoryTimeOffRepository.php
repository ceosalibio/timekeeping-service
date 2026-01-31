<?php
namespace App\Repositories;
use App\Models\CompensatoryTimeOff;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Helpers\QueryHelper;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CompensatoryTimeOffRepository
{
    /**
     * Get filtered and paginated compensatory time offs.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredCompensatoryTimeOff(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = CompensatoryTimeOff::query();

        $fields = [
            'employee_id' => 'number',
            'date_filed' => 'date',
            'date_cto' => 'date',
            'time_start' => 'time',
            'time_end' => 'time',
            'total_hours' => 'number',
            'status' => 'string',
            'reason' => 'string',
            'remarks' => 'string',
        ];

        QueryHelper::applyFilters($query, $filters, $fields);
        if($perPage){
            return $query->orderBy('date_filed', 'desc')->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }

    /**
     * Find a compensatory time off by its ID.
     *
     * @param int $id
     * @return CompensatoryTimeOff|null
     */
    public function findCompensatoryTimeOffById(int $id): ?CompensatoryTimeOff
    {
        return CompensatoryTimeOff::find($id);
    }

    /**
     * Create a new compensatory time off entry.
     *
     * @param array $data
     * @return CompensatoryTimeOff
     */
    public function createCompensatoryTimeOff(array $data): CompensatoryTimeOff
    {   
        // Normalize remaining_id: store as JSON string (supports single id or array of ids)
        if (array_key_exists('remaining_id', $data)) {
            $remainingIds = $data['remaining_id'];
            if (is_array($remainingIds)) {
                $data['remaining_id'] = json_encode(array_values($remainingIds));
            } else {
                // store scalar as single-element JSON array for consistency
                $data['remaining_id'] = json_encode([$remainingIds]);
            }
        }

        $result = CompensatoryTimeOff::updateOrCreate([
            "remaining_id" => $data["remaining_id"],
            "employee_id" => $data["employee_id"],
            "date_cto" => $data["date_cto"],
            "total_hours" => $data["total_hours"],

        ],$data);

        return $result;
    }

    /**
     * Update an existing compensatory time off entry.
     *
     * @param int $id
     * @param array $data
     * @return CompensatoryTimeOff|null
     */
    public function updateCompensatoryTimeOff(int $id, array $data): ?CompensatoryTimeOff
    {
        $cto = $this->findCompensatoryTimeOffById($id);
        if (!$cto) {
            return null;
        }

        $cto->fill($data);
        $cto->save();

        return $cto;
    }

}

    