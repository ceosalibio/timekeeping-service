<?php
namespace App\Repositories;
use App\Models\Leave;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Helpers\QueryHelper;

class LeaveRepository
{
    /**
     * Get filtered and paginated leaves.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredLeaves(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = Leave::query()->with(['employee', 'leaveType']);

        $fields = [
            'employee_id' => 'string',
            'date_leave' => 'date',
            'leave_type_id' => 'integer',
            'date_filed' => 'date',
            'status' => 'string',
            'reason' => 'string',
            'remarks' => 'string'
        ];

        QueryHelper::applyFilters($query, $filters, $fields);

        $query->orderBy('date_leave', 'desc');
        if($perPage){
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }

    /**
     * Find a leave by its ID.
     *
     * @param int $id
     * @return Leave|null
     */
    public function findLeaveById(int $id): ?Leave
    {
        return Leave::find($id);
    }

    /**
     * Create a new leave entry.
     *
     * @param array $data
     * @return Leave
     */ 
    public function createLeaveEntry(array $data): Leave
    {
        // check if leave_id_group status is approved, if approved do not create new entry
        $existingLeave = Leave::where('leave_id_group', $data['leave_id_group'])
            ->where('status', 'approved')
            ->first();

        if ($existingLeave) {
            // If an approved leave exists, do not create a new entry
            return false;
        }

        return Leave::updateOrCreate([
            'employee_id' => $data['employee_id'],
            'date_leave' => $data['date_leave']  // Add date_leave to make each date unique
        ],
        $data);

    }

    /**
     * Update an existing leave entry.
     *
     * @param int $id
     * @param array $data
     * @return Leave|null
     */
public function updateLeaveEntry(string $id, array $data)
{
    unset($data['broken_date']);

    // 1️⃣ Get all existing leave dates for this group
    $existingDates = Leave::where('leave_id_group', $id)
        ->pluck('date_leave')
        ->toArray();

    // 2️⃣ Extract all new leave dates from the incoming data
    $newDates = collect($data)->pluck('date_leave')->toArray();

    // 3️⃣ Find which to delete and which to add
    $datesToDelete = array_diff($existingDates, $newDates);
    $datesToAdd    = array_diff($newDates, $existingDates);

    // 4️⃣ Delete leaves not in the new set
    if (!empty($datesToDelete)) {
        Leave::where('leave_id_group', $id)
            ->whereIn('date_leave', $datesToDelete)
            ->delete();
    }

    // 5️⃣ Update or add new ones
    $result = [];
    foreach ($data as $value) {
        unset($value['broken_date']);

        $existing = Leave::where('leave_id_group', $id)
            ->where('date_leave', $value['date_leave'])
            ->first();

        if ($existing) {
            // Update existing record and return the updated model
            $existing->update($value);
            $result[] = $existing->fresh(); // Get the refreshed model
        } else {
            // Create new record
            $value['leave_id_group'] = $id;
            $result[] = Leave::create($value);
        }
    }
    // echo json_encode($result);
    return $result;
}

    /**
     * Delete a leave entry by its ID.
     *
     * @param int $id
     * @return bool
     */
    public function deleteLeaveEntry(int $id): bool
    {
        $leave = Leave::find($id);
        if ($leave) {
            return $leave->delete();
        }
        return false;
    }

    // get leaves by leave_id_group
    /**
     * Get leaves by leave_id_group.
     *
     * @param string $leaveIdGroup
     * @return Collection
     */
    public function getLeavesByGroupId(string $leaveIdGroup)
    {
        $result = Leave::where('leave_id_group', $leaveIdGroup)->first();
        return $result  ?? null;
    }

    /**
     * Get all leaves by leave_id_group.
     *
     * @param string $leaveIdGroup
     * @return Collection
     */
    public function getAllLeavesByGroupId(string $leaveIdGroup): Collection
    {
        return Leave::where('leave_id_group', $leaveIdGroup)->get();
    }
}