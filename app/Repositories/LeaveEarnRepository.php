<?php   
namespace App\Repositories;
use App\Models\LeaveEarning;
use App\Models\LeaveEarnDayMasterList;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Helpers\QueryHelper;
class LeaveEarnRepository
{

    //  get all leave earn where status is locked without filter
    public function getAllLockedLeaveEarn()
    {
        return LeaveEarning::where('status', 'locked')->cursor();
    }
    /**
     * Get filtered and paginated leave earn records.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredLeaveEarn(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = LeaveEarning::query()->with(['employee','leaveType']);

        QueryHelper::applyFilters($query, $filters, [
            'employee_id' => 'string',
            'leave_type_id' => 'number',
            'date_earned' => 'date',
            'remarks' => 'string',
            'status' => 'string',
        ]);

        // Add sorting if needed
        $query->orderBy('date_earned', 'asc');
        
        // Debug logging
        \Log::info('LeaveEarning query:', [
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



    // /**
     //  * Create a new leave earn record.
     //  *
     //  * @param array $data
     //  * @return LeaveEarning
     //  */
    public function createLeaveEarn(array $data): LeaveEarning
    {
        return LeaveEarning::create($data);
    }



    public function updateLeaveEarn(int $id, array $data): bool
    {
        $leaveEarn = LeaveEarning::find($id);
        if ($leaveEarn) {
            return $leaveEarn->update($data);
        }
        return false;
    }

    /**
     * Find a leave earn record by its ID.
     *
     * @param int $id
     * @return LeaveEarning|null
     */
    public function findLeaveEarnById(int $id): ?LeaveEarning
    {
        return LeaveEarning::find($id);
    }

    /**
     * Delete a leave earn record by its ID.
     *
     * @param int $id
     * @return bool
     */
    public function deleteLeaveEarnById(int $id): bool
    {
        $leaveEarn = LeaveEarning::find($id);
        if ($leaveEarn) {
            return $leaveEarn->delete();
        }
        return false;
    }

    // get leave earn by days absent
    public function getLeaveEarnByDaysAbsent(int $daysAbsent)
    {
        $result = LeaveEarnDayMasterList::where('days_absent', $daysAbsent)->first();
        return $result ? $result->earn : 0;
    }

    // check if earn status for the month is locked
    public function isEarnLockedForMonth(string $month,): bool
    {
        $count = LeaveEarning::whereMonth('date_earned', $month)
            ->where('status', 'locked')
            ->count();

        return $count > 0;
    }

}