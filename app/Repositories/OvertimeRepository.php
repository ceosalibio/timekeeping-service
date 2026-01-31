<?php
namespace App\Repositories;
use App\Models\Overtime;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Helpers\QueryHelper;

class OvertimeRepository
{

    public function getAllFilteredOvertimeAuthority(array $filters = [], ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = Overtime::query();

        $fields = [
            'employee_id' => 'string',
            'date_filed' => 'date',
            'date_overtime' => 'date',
            'time_start' => 'time',
            'time_end' => 'time',
            'total_hours' => 'number',
            'authorization_status' => 'string',
            'reason' => 'string',
            'remarks' => 'string'
        ];

        QueryHelper::applyFilters($query, $filters, $fields);
        $query->where('with_authorization', true);
        $query->orderBy('date_overtime', 'desc');
        if($perPage){;
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }
   
    /**
     * Get all overtime entries with optional filters
     *
     * @param array $filters Associative array of filters
     * @return LengthAwarePaginator Paginated list of overtime entries
     */
    public function getAllFilteredOvertime(array $filters = [], ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = Overtime::query();

        $fields = [
            'employee_id' => 'string',
            'date_filed' => 'date',
            'date_overtime' => 'date',
            'time_start' => 'time',
            'time_end' => 'time',
            'total_hours' => 'number',
            'status' => 'string',
            'reason' => 'string',
            'remarks' => 'string'
        ];

        QueryHelper::applyFilters($query, $filters, $fields);
        $query->orderBy('date_overtime', 'desc');

        if($perPage){
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }

    // find authority by id
    public function findOvertimeAuthorityById(int $id): ?Overtime
    {
        return Overtime::where([['id', $id], ['with_authorization', true]])->first();
    }

    /**
     * Find an overtime entry by its ID
     *
     * @param int $id
     * @return Overtime|null
     */
    public function findOvertimeById(int $id): ?Overtime
    {
        return Overtime::find($id);
    }

    /**
     * Create a new overtime entry
     *
     * @param array $data
     * @return Overtime
     */
    public function createOvertime(array $data): Overtime
    {
        try {
            // Debug logging
            \Log::info('Creating/Updating overtime:', [
                'employee_id' => $data['employee_id'] ?? null,
                'date_overtime' => $data['date_overtime'] ?? null,
                'data' => $data
            ]);

            return Overtime::updateOrCreate(
                [
                    'employee_id' => $data['employee_id'],
                    'date_overtime' => $data['date_overtime']
                ],
                $data
            );
        } catch (\Exception $e) {
            \Log::error('Error creating/updating overtime:', [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Update an existing overtime entry
     *
     * @param int $id
     * @param array $data
     * @return Overtime|null
     */
    public function updateOvertime(int $id, array $data): ?Overtime
    {
        $overtime = Overtime::find($id);
        if ($overtime) {
            $overtime->update($data);
            return $overtime;
        }
        return null;
    }

    /**
     * Delete an overtime entry by its ID
     *
     * @param int $id
     * @return bool
     */
    public function deleteOvertime(int $id): bool
    {
        $overtime = Overtime::find($id);
        if ($overtime) {
            $overtime->delete();
            return true;
        }
        return false;
    }

    // get overtinme by employee id and date_overtime
    public function getOvertimeByEmployeeAndDate(string $employeeId, string $dateOvertime): ?Overtime
    {
        $result = Overtime::where('employee_id', $employeeId)
            ->where('date_overtime', $dateOvertime)
            ->first();

        return $result;
    }

    
}
