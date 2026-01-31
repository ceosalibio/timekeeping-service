<?php
namespace App\Repositories;
use App\Models\CompensatoryTimeOffList;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Helpers\QueryHelper;
use Illuminate\Support\Facades\DB;

class CompensatoryTimeOffListRepository
{
    /**
     * Get filtered and paginated compensatory time off lists.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator|Collection
     */
    public function getFilteredCompensatoryTimeOffLists(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = CompensatoryTimeOffList::query();

        $fields = [
            'employee_id' => 'number',
            'operator' => 'string',
            'hours' => 'number',
            'overtime_id' => 'number',
            'cto_id' => 'number',
            'is_adjustment' => 'boolean',
            'reason' => 'string',
            'date_expiry' => 'date',
        ];

        QueryHelper::applyFilters($query, $filters, $fields);
        $query->orderBy('date_expiry', 'desc');
        if($perPage){
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }

    /**
     * Find a compensatory time off list by its ID.
     *
     * @param int $id
     * @return CompensatoryTimeOffList|null
     */
    public function findCompensatoryTimeOffListById(int $id): ?CompensatoryTimeOffList
    {
        return CompensatoryTimeOffList::find($id);
    }

    /**
     * Create a new compensatory time off list entry.
     *
     * @param array $data
     * @return CompensatoryTimeOffList
     */
    public function createCompensatoryTimeOffList(array $data): ?CompensatoryTimeOffList
    {
        $overtimeId = $data['overtime_id'] ?? null;
        $overtimeIdDeduct = $data['overtime_id_deduct'] ?? null;

        if ($overtimeId) {
            $existing = CompensatoryTimeOffList::where('overtime_id', $overtimeId)->first();
            if ($existing) {
                // Do not create duplicate for same overtime_id
                return $existing;
            }
        }
        if ($overtimeIdDeduct) {
            $existingDeduct = CompensatoryTimeOffList::where('overtime_id_deduct', $overtimeIdDeduct)->first();
            if ($existingDeduct) {
                // Do not create duplicate for same overtime_id_deduct
                return $existingDeduct;
            }
        }

        return CompensatoryTimeOffList::create($data);
    }

    /**
     * Update an existing compensatory time off list entry.
     *
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function updateCompensatoryTimeOffList(int $id, array $data): bool
    {
        $ctoList = CompensatoryTimeOffList::find($id);
        if ($ctoList) {
            return $ctoList->update($data);
        }
        return false;
    }

    /**
     * Delete a compensatory time off list entry.
     * @param int $id
     * @return bool
     */ 
    public function deleteCompensatoryTimeOffList(int $id): bool
    {
        $ctoList = CompensatoryTimeOffList::find($id);
        if ($ctoList) {
            return $ctoList->delete();
        }
        return false;
    }

    // update remaining hours and set cto_id when compensatory time off is approved
    public function updateCTOId(int $id, array $data)
    {
        $remainingIds = $data['remaining_id'] ?? null;
        foreach ($remainingIds as $remainingId) {
            $existing = CompensatoryTimeOffList::find($remainingId["id"]);

            if ($existing) {
                $existing->remaining_hours -= $remainingId["hours"];
                $existing->remarks = 'Used in CTO ID: ' . ($id ?? 'N/A');
                $existing->save();
            }
        }
    }

    // public function availableCTOHours(?string $employeeId = null)
    // {
    //     // Sum hours using operator column: '+' adds, '-' subtracts.
    //     // Exclude rows that already have a cto_id and only count non-expired (null expiry or >= today).
    //     $today = now()->format('Y-m-d');

    //     $query = CompensatoryTimeOffList::query()
    //         ->whereNull('cto_id')
    //         ->where(function ($q) use ($today) {
    //             $q->whereNull('date_expiry')->orWhere('date_expiry', '>=', $today);
    //         });

    //     if ($employeeId) {
    //         $query->where('employee_id', $employeeId);
    //     }
    //     // Calculate total hours based on operator
    //     $expr = "SUM(CASE WHEN operator = '+' THEN hours ELSE 0 END) as total";
    //     $total = $query->select(DB::raw($expr))->value('total');

    //     $total = $total ? (float) $total : 0.0;

    //     if ($employeeId) {
    //         return ['employee_id' => $employeeId, 'available_hours' => $total];
    //     }

    //     return $total;
    // }


    // public function availableCTOHours(?string $employeeId = null)
    // {
    //     $today = now()->format('Y-m-d');

    //     $query = CompensatoryTimeOffList::query()
    //         // ->whereNull('cto_id')
    //         ->where(function ($q) use ($today) {
    //             $q->whereNull('date_expiry')
    //             ->orWhere('date_expiry', '>=', $today);
    //         });

    //     if ($employeeId) {
    //         $query->where('employee_id', $employeeId);
    //     }

    //     // ✅ Compute net total (sum '+' minus '-')
    //     $expr = "SUM(CASE WHEN operator = '+' THEN hours WHEN operator = '-' THEN -hours ELSE 0 END) as total";

    //     $total = $query->select(DB::raw($expr))->value('total');
    //     $total = $total ? (float) $total : 0.0;

    //     if ($employeeId) {
    //         return [
    //             'employee_id' => $employeeId,
    //             'available_hours' => $total
    //         ];
    //     }

    //     return $total;
    // }

    public function availableCTOHours(?string $employeeId = null)
    {
        $today = now()->format('Y-m-d');

        $query = CompensatoryTimeOffList::query()
            ->where(function ($q) use ($today) {
                $q->whereNull('date_expiry')
                ->orWhere('date_expiry', '>=', $today);
            });

        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }

        // ✅ Sum all positive remaining_hours only
        $total = $query->where('remaining_hours', '>', 0)
            ->sum('remaining_hours');
        $remaining = $query->where('remaining_hours', '>', 0)
            ->get();
        
        $total = $total ? (float) $total : 0.0;

        if ($employeeId) {
            return [
                'employee_id' => $employeeId,
                'available_hours' => $total,
                'remaining' => $remaining
            ];
        }

        return $total;
    }

    // update remaining hours for compensatory time off base on overtime id or adjustment
    public function updateRemainingCTOHoursByOvertimeId(int $overtimeId, float $remainingHours)
    {
        if ($overtimeId) {
            $ctoList = CompensatoryTimeOffList::where('overtime_id', $overtimeId)->first();
            if ($ctoList) {
                $ctoList->remaining_hours = $remainingHours;
                $ctoList->save();
            }
        }
    }

    
    
}