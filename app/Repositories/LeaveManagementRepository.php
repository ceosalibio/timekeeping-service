<?php
namespace App\Repositories;
use App\Models\LeaveManagement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Helpers\QueryHelper;
use App\Models\LeaveType;
use App\Moldels\LeaveEarnDayMasterList;
use App\Models\LeaveEarnHourMasterList;
use App\Models\LeaveEarnMinuteMasterList;
class LeaveManagementRepository
{
    /**
     * Get filtered and paginated leave management records.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredLeaveManagement(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = LeaveManagement::query()->with(['employee', 'leaveType']);

        $fields = [
            'employee_id' => 'string',
            'hours' => 'number',
            'operator' => 'string',
            'date_created' => 'date'
        ];

        QueryHelper::applyFilters($query, $filters, $fields);

        $query->orderBy('created_at', 'desc');
        if($perPage){
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }
    /**
     * Find a leave management record by its ID.
     *
     * @param int $id
     * @return LeaveManagement|null
     */
    public function findLeaveManagementById(int $id): ?LeaveManagement
    {
        return LeaveManagement::find($id);
    }

    /**
     * Create a new leave management entry.
     *
     * @param array $data
     * @return LeaveManagement
     */

    public function createLeaveManagementEntry(array $data): ?LeaveManagement
    {
        return LeaveManagement::create($data);

        // return LeaveManagement::updateOrCreate(
        //     [
        //         'employee_id' => $data['employee_id'],
        //         'leave_type_id' => $data['leave_type_id'],
        //         'date_managed' => $data['date_managed'],
        //     ],
        //     $data
        // );
    }
    /**
     * Update an existing leave management entry.
     *
     * @param int $id
     * @param array $data
     * @return LeaveManagement|null
     */
    public function updateLeaveManagementEntry(int $id, array $data): ?LeaveManagement
        {
            $leaveManagement = LeaveManagement::find($id);
            if ($leaveManagement) {
                $leaveManagement->update($data);
            }
            return $leaveManagement;
        }

        // get leave records by employee
        public function getLeaveRecordsByEmployee($employeeId)
        {
            return LeaveManagement::with('leaveType')
                ->where('employee_id', $employeeId)
                ->get();
        }

        // get leave records by employee and year
        public function getLeaveRecordsByEmployeeAndYear($employeeId, $year)
        {
            return LeaveManagement::with('leaveType')
                ->where('employee_id', $employeeId)
                ->whereYear('date_managed', $year)
                ->get();
        }
        // get all leave types
        public function getAllLeaveTypes()
        {
            return LeaveType::all();
        }

        // get all available leave types
    public function getAvailableLeaveTypesByEmployee(string $employeeId, int $leave_type_id)
    {
        $data = LeaveManagement::where('employee_id', $employeeId)
            ->with('leaveType')
            ->where('status', 'active')
            ->get();

        // Group by leave_type_id and compute totals
        $grouped = $data->groupBy('leave_type_id')->map(function ($items) {
            $total = 0;
            foreach ($items as $item) {
                $no_of_leaves = (float) $item->no_of_leaves;
                $total += $item->operator === '+' ? $no_of_leaves : -$no_of_leaves;
            }

            return [
                'leave_type_id' => $items->first()->leave_type_id,
                'available' => $total,
                'leave_type' => $items->first()->leaveType, // include details
            ];
        });


        // 🔍 Check if requested leave_type_id exists and has available balance
        $selectedLeave = $grouped->firstWhere('leave_type_id', $leave_type_id);
        // echo json_encode($selectedLeave);
        if (!$selectedLeave || $selectedLeave['available'] <= 0) {
            // Get all other available leave types with > 0 balance
            $availableTypes = $grouped->filter(fn($item) => $item['available'] > 0)
                ->values()
                ->map(fn($item) => [
                    'leave_type_id' => $item['leave_type_id'],
                    'name' => $item['leave_type']->name ?? null,
                    'available' => $item['available'],
                ]);

            return [
                'success' => false,
                'message' => 'Selected leave type not available. You may apply for the following available leave types.',
                'available_leave_types' => $availableTypes,
            ];
        }

        // ✅ If available, return success with that leave type
        return [
            'success' => true,
            'message' => 'Leave type is available.',
            'data' => $selectedLeave,
        ];
    }



    // get equivalent earn days leave
    public function getEquivalentEarnDaysLeave($days)
    {
        return LeaveEarnDayMasterList::where('days', $days)->first();      
    }

    // get equivalent earn hours leave
    public function getEquivalentEarnHoursLeave($hours)
    {
        if($hours == 0) {
            return 0;
        }
        $result = LeaveEarnHourMasterList::where('hours', $hours)->first();      
        return $result ? $result->equivalent_days : 0;
    }

    // get equivalent earn minutes leave
    public function getEquivalentEarnMinutesLeave($minutes)
    {
        if($minutes == 0) {
            return 0;
        }
        $result = LeaveEarnMinuteMasterList::where('minutes', $minutes)->first();
        return $result ? $result->equivalent_days : 0;
    }

    // create leave management entry from leave return and earn
    public function createLeaveManagementFromReturn(array $data)
    {
        return LeaveManagement::create($data);
    }

    //  get leave_type_id by employee_id and date_managed
    public function getLeaveTypeIdByEmployeeAndDate($employeeId, $dateManaged)
    {
        $result = LeaveManagement::where('employee_id', $employeeId)
            ->where('date_managed', $dateManaged)
            ->first();
        return $result ? $result->leave_type_id : null;
    }

    // get leaver_type_id by id
    public function getLeaveTypeIdById(int $id)
    {
        return LeaveType::find($id);
    }





}