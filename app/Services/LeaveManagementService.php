<?php
namespace App\Services;
use App\Models\LeaveManagement;
use App\Repositories\LeaveManagementRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;
use Carbon\Carbon;
use App\Services\AuditTrailService;
use App\Traits\HasValidationRules;
use App\Helpers\DateHelper;
use Illuminate\Database\Eloquent\Collection;

class LeaveManagementService
{
    use HasValidationRules;

    protected LeaveManagementRepository $leaveManagementRepository;
    protected AuditTrailService $auditTrailService;

    public function __construct(LeaveManagementRepository $leaveManagementRepository, AuditTrailService $auditTrailService)
    {
        $this->leaveManagementRepository = $leaveManagementRepository;
        $this->auditTrailService = $auditTrailService;
    }

        

    /**
     * Get filtered and paginated leave management records.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllLeaveManagement(array $filters = []): LengthAwarePaginator|Collection
    {
        $baseRules = [
            'employee_id' => 'nullable|string',
            'leave_type_id' => 'nullable|integer',
            'date_managed' => 'nullable|date_format:Y-m-d',
            'remarks' => 'nullable|string',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:1000',
        ];
        $rules = $this->withOperators($baseRules);
        $validator = \Validator::make($filters, $rules);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $filters = $validator->validated();

        // Step 5: Pagination defaults
        $page  = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? null;

        return $this->leaveManagementRepository->getFilteredLeaveManagement($filters, $limit, $page);
    }

    /**
     * Create a new leave management entry.
     *
     * @param array $data
     * @return LeaveManagement
     * @throws InvalidArgumentException
     */
    public function createLeaveManagementEntry(array $data)
    {
        $validator = \Validator::make($data, [
            'employee_id' => 'required|array',
            'employee_id.*' => 'required|string',
            'leave_type_id' => 'required|integer|exists:leave_types,id',
            'date_managed' => 'nullable|date_format:Y-m-d',
            'operator' => 'required|string|in:+,-',
            'no_of_leaves' => 'required|numeric|min:0.5',
            'remarks' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $employeeIds = DateHelper::normalizeToArray($data['employee_id'] ?? []);
        $lastCreated = [];
        foreach ($employeeIds as $empId) {
            if (empty($empId)) {
                throw new InvalidArgumentException("Employee ID cannot be empty.");
            }
            $leaveData = $data;
            $leaveData['employee_id'] = $empId;
            $leaveData['date_managed'] = $data['date_managed'] ?? Carbon::now()->format('Y-m-d');


            $created = $this->leaveManagementRepository->createLeaveManagementEntry($leaveData);
            $this->auditTrailService->log(
                    'created',
                    'leave_management',
                    "Created new leave management entry for employee ID: {$empId}",
                    null,
                    $created->toArray()
                );
            $lastCreated[] = $created;
        }

        return $lastCreated;
    }



    // get monthly leave summary by employee and year
    public function getMonthlyLeaveSummaryByEmployee(array $data)
    {
        $validator = \Validator::make($data,
            [
                'employee_id' => 'required|string',
                'year' => 'required|integer|min:2000|max:' . (date('Y') + 1),
            ]
        );
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $employeeId = $data['employee_id'];
        $year = $data['year'];
        $leaveTypes = $this->leaveManagementRepository->getAllLeaveTypes();
        $previousYear = $year - 1;

        // previous summary (same as before)...
        $previousRecords = $this->leaveManagementRepository->getLeaveRecordsByEmployeeAndYear($employeeId, $previousYear);
        $previousSummary = [];
        foreach ($leaveTypes as $lt) {
            $previousSummary[$lt->type] = ['leave_name' => $lt->name, 'used' => 0, 'remaining' => 0, 'earn' => 0];
        }
        foreach ($previousRecords as $r) {
            $t = $r->leaveType->type ?? null;
            if (!$t) continue;
            $v = (float) $r->no_of_leaves;
            if ($r->operator === '+') $previousSummary[$t]['remaining'] += $v;
            elseif ($r->operator === '-') {
                $previousSummary[$t]['used'] += $v;
                $previousSummary[$t]['remaining'] -= $v;
            }
        }

        $records = $this->leaveManagementRepository->getLeaveRecordsByEmployeeAndYear($employeeId, $year);

        // Get leave without pay records from leaves table
        $leaveWithoutPayRecords = \App\Models\Leave::where('employee_id', $employeeId)
            ->where('is_with_pay', false)
            ->where('status', 'approved')
            ->whereYear('date_leave', $year)
            ->get();

        // carry-over starts from previous year's remaining
        $carryOver = collect($leaveTypes)->mapWithKeys(fn($lt) => [
            $lt->type => max(0, $previousSummary[$lt->type]['remaining'])
        ])->toArray();

        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $month = str_pad($m, 2, '0', STR_PAD_LEFT);
            $monthRecords = $records->filter(fn($r) => date('m', strtotime($r->date_managed)) === $month);
            
            // Count leave without pay for this month
            $leaveWithoutPayCount = $leaveWithoutPayRecords->filter(function($leave) use ($month) {
                return date('m', strtotime($leave->date_leave)) === $month;
            })->sum('total_days');
            
            $monthData = [
                'month' => $month,
                // 'leave_without_pay' => $leaveWithoutPayCount
            ];

            foreach ($leaveTypes as $lt) {
                $type = $lt->type;
                $earn = 0;
                $used = 0;

                foreach ($monthRecords as $rec) {
                    if (($rec->leaveType->type ?? null) !== $type) continue;
                    $val = (float) $rec->no_of_leaves;

                    // ONLY count earn if earn_id is present
                    if ($rec->operator === '+' && $rec->earn_id) {
                        $earn += $val;
                        // only these earn records affect running remaining
                        $carryOver[$type] = ($carryOver[$type] ?? 0) + $val;
                    }
                    // ONLY count used if earn_id is NOT present
                    else if ($rec->operator === '+' && !$rec->earn_id) {
        
                        $carryOver[$type] = ($carryOver[$type] ?? 0) + $val;
                    }

                    // always count used and always reduce running remaining
                    if ($rec->operator === '-') {
                        $used += $val;
                        $carryOver[$type] = ($carryOver[$type] ?? 0) - $val;
                    }
                }

                // Count leave without pay for this leave type and month
                $leaveWithoutPayForType = $leaveWithoutPayRecords->filter(function($leave) use ($month, $lt) {
                    return date('m', strtotime($leave->date_leave)) === $month 
                        && $leave->leave_type_id == $lt->id;
                })->sum('total_days');

                // ensure non-negative remaining
                $carryOver[$type] = max(0, $carryOver[$type] ?? 0);

                $monthData[$type] = [
                    'leave_name' => $lt->name,
                    'used' => $used,
                    'earn' => $earn,
                    'remaining' => $carryOver[$type],
                    'leave_without_pay' => $leaveWithoutPayForType,
                ];
            }

            $result[] = $monthData;
        }

        return [
            'previous_year' => $previousYear,
            'previous_summary' => $previousSummary,
            'data' => $result,
        ];
    }



    /**
     * Get remaining leave balance for every leave type by employee ID(s).
     * Supports single or multiple employee IDs.
     *
     * @param array $data ['employee_id' => string|array]
     * @return array
     * @throws InvalidArgumentException
     */
    public function getLeaveBalancesByEmployee(array $data)
    {
        // Normalize employee_id to array if it's a string
        if (isset($data['employee_id'])) {
            if (is_string($data['employee_id'])) {
                // Handle JSON string format like '["EMP001", "EMP002"]'
                $decoded = json_decode($data['employee_id'], true);
                if (is_array($decoded)) {
                    $data['employee_id'] = $decoded;
                } else {
                    // Handle single value or comma-separated values
                    $data['employee_id'] = array_map('trim', explode(',', $data['employee_id']));
                }
            }
        }

        $validator = \Validator::make($data, [
            'employee_id' => 'required|array',
            'employee_id.*' => 'required|string',
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $employeeIds = $data['employee_id'];
        $leaveTypes = $this->leaveManagementRepository->getAllLeaveTypes();
        $allResults = [];

        foreach ($employeeIds as $employeeId) {
            $records = $this->leaveManagementRepository->getLeaveRecordsByEmployee($employeeId);
            $balances = [];
            
            // Initialize balances for all leave types
            foreach ($leaveTypes as $lt) {
                $balances[$lt->id] = 0;
            }
            
            // Calculate balances from records
            foreach ($records as $r) {
                $typeId = $r->leave_type_id;
                $val = (float) $r->no_of_leaves;
                if ($r->operator === '+') {
                    $balances[$typeId] += $val;
                } elseif ($r->operator === '-') {
                    $balances[$typeId] -= $val;
                }
            }
            
            // Ensure non-negative balances
            foreach ($balances as $id => $bal) {
                $balances[$id] = max(0, $bal);
            }

            // Format result for this employee
            $employeeBalances = [];
            foreach ($leaveTypes as $lt) {
                $employeeBalances[] = [
                    'leave_type_id' => $lt->id,
                    'leave_type' => $lt->type,
                    'leave_name' => $lt->name,
                    'leave_description' => $lt->description,
                    'balance' => $balances[$lt->id],
                ];
            }

            $allResults[] = [
                'employee_id' => $employeeId,
                'leave_balances' => $employeeBalances,
            ];
        }

        return $allResults;
    }


}
