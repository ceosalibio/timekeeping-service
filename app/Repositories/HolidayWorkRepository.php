<?php
namespace App\Repositories;
use App\Models\HolidayWork;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Helpers\QueryHelper;

class HolidayWorkRepository
{
    /**
     * Get filtered and paginated holiday works.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator|Collection
     */
    public function getFilteredHolidayWorks(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = HolidayWork::query()->with(['employee', 'holiday']);
        $fields = [
            'employee_id' => 'string',
            'date_filed' => 'date',
            'holiday_date' => 'date',
            'reason' => 'string',
            'status' => 'string'
        ];

        QueryHelper::applyFilters($query, $filters, $fields);


        $query->orderBy('created_at', 'desc');
        if($perPage){;
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }


    /**
     * Create a new holiday work entry.
     *
     * @param array $data
     * @return HolidayWork
     */
    public function createHolidayWork(array $data): HolidayWork
    {
        // echo json_encode($data);
        return HolidayWork::updateOrCreate([
            'employee_id' => $data['employee_id'],
            'holiday_date' => $data['holiday_date'],
        ], $data);
    }
    /**
     * Update an existing holiday work entry.
     *
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function updateHolidayWork(int $id, array $data): HolidayWork
    {
        $holidayWork = HolidayWork::find($id);
        if ($holidayWork) {
            $holidayWork->update($data);
            return $holidayWork;
        }
        return null;
    }
    /**
     * Find a holiday work entry by its ID.
     *
     * @param int $id
     * @return HolidayWork|null
     */
    public function findHolidayWorkById(int $id): ?HolidayWork
    {
        return HolidayWork::with(['employee', 'holiday'])->find($id);
    }   

    /**
     * Delete a holiday work entry by its ID.
     *
     * @param int $id
     * @return bool
     */
    public function deleteHolidayWork(int $id): bool
    {
        $holidayWork = HolidayWork::find($id);
        if ($holidayWork) {
            return $holidayWork->delete();
        }
        return false;
    }

    
}