<?php
namespace App\Services;
use App\Repositories\LeaveEarnRepository;
use App\Repositories\LeaveManagementRepository;
use App\Repositories\DtrRepository;
use App\Repositories\TimeEntriesRepository;
use InvalidArgumentException;
use App\Traits\HasValidationRules;
use Illuminate\Support\Facades\Validator;
use App\Helpers\QueryHelper;
use Carbon\Carbon;
use App\Helpers\DateHelper;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Collection;
use App\Models\User;

class LeaveEarnService
{
    use HasValidationRules;

    protected LeaveEarnRepository $leaveEarnRepository;
    protected AuditTrailService $auditTrailService;
    protected LeaveManagementRepository $leaveManagementRepository;
    protected DtrRepository $dtrRepository;
    protected TimeEntriesRepository $timeEntriesRepository;

    public function __construct(LeaveEarnRepository $leaveEarnRepository, AuditTrailService $auditTrailService, LeaveManagementRepository $leaveManagementRepository, DtrRepository $dtrRepository, TimeEntriesRepository $timeEntriesRepository)
    {
        $this->leaveEarnRepository = $leaveEarnRepository;
        $this->auditTrailService = $auditTrailService;
        $this->leaveManagementRepository = $leaveManagementRepository;
        $this->dtrRepository = $dtrRepository;
        $this->timeEntriesRepository = $timeEntriesRepository;
    }

    public function getAccumulatedLockedEarnByMonth()
    {
        $records = $this->leaveEarnRepository->getAllLockedLeaveEarn();
        // Sort records by employee, leave_type, and date_earned
        $sorted = $records->sortBy(function($rec) {
            return $rec->employee_id . '-' . $rec->leave_type_id . '-' . Carbon::parse($rec->date_earned)->format('Y-m');
        });
        // echo json_encode($sorted);  

        $cumulative = [];
        foreach ($sorted as $rec) {
            $employeeId = $rec->employee_id;
            $leaveTypeId = $rec->leave_type_id;
            $month = Carbon::parse($rec->date_earned)->format('Y-m');
            $key = $employeeId . '-' . $leaveTypeId;

            if (!isset($cumulative[$key])) {
                $cumulative[$key] = 0;
            }
            if ($rec->operator === '+') {
                $cumulative[$key] += (float)$rec->earn;
            } elseif ($rec->operator === '-') {
                $cumulative[$key] -= (float)$rec->earn;
            }
            $leaveTypeData = $this->leaveManagementRepository->getLeaveTypeIdById($leaveTypeId);
            $result[$employeeId][$leaveTypeId][$month] = [
                'employee_id' => $employeeId,
                'leave_type_id' => $leaveTypeId,
                'leave_type' => $leaveTypeData->type ?? null,
                'leave_name' => $leaveTypeData->name ?? null,
                'leave_description' => $leaveTypeData->description ?? null,
                'month' => $month,
                'earn_leave' => $cumulative[$key],
            ];
        }
        // Flatten result to array
        $flat = [];
        foreach ($result ?? [] as $emp) {
            foreach ($emp as $lt) {
                foreach ($lt as $row) {
                    $flat[] = $row;
                }
            }
        }
        return $flat;
    }

    /**
     * Get filtered and paginated leave earn records.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllLeaveEarn(array $filters = [])
    {

        $allLockedLeaveEarn = $this->getAccumulatedLockedEarnByMonth();  
        $baseRules = [
            'employee_id' => 'nullable|string',
            'leave_type_id' => 'nullable|integer',
            'date_earn' => 'nullable|date_format:Y-m-d',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
        ];
        $rules = $this->withOperators($baseRules);
        $validator = Validator::make($filters, $rules);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $filters = $validator->validated();

        // Filtering
        $filtered = array_filter($allLockedLeaveEarn, function($row) use ($filters) {
            if (isset($filters['employee_id']) && $filters['employee_id'] !== $row['employee_id']) return false;
            if (isset($filters['leave_type_id']) && $filters['leave_type_id'] != $row['leave_type_id']) return false;
            if (isset($filters['date_earn']) && $filters['date_earn'] !== $row['month'].'-01') return false;
            // Date range filter
            $rowDate = $row['month'].'-01';
            if (isset($filters['date_from']) && $rowDate < $filters['date_from']) return false;
            if (isset($filters['date_to']) && $rowDate > $filters['date_to']) return false;
            return true;
        });

        // Pagination
        $page  = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? null;
        $offset = ($page - 1) * $limit;
        $paginated = array_slice(array_values($filtered), $offset, $limit);

        // Return paginated result and meta
        return [
            'data' => $paginated,
            'total' => count($filtered),
            'page' => $page,
            'limit' => $limit,
        ];
    }

    /**
     * Create a new leave earn entry.
     *
     * @param array $data
     * @return \App\Models\LeaveEarn
     * @throws InvalidArgumentException
     */
    public function createLeaveEarn(array $data)
    {
        // Check if specific employee_ids are provided
        $hasEmployeeIds = isset($data['employee_id']) && !empty($data['employee_id']);
        
        // Only check for problematic time entries if no specific employee_ids are provided
        if (!$hasEmployeeIds) {
            $isWithProblematicTimeEntry = $this->hasProblematicTimeEntry(Carbon::parse($data['date_earn'])->format('Y-m'));
            if($isWithProblematicTimeEntry) {
                throw new InvalidArgumentException("Cannot create leave earn entry due to problematic time entries in the specified month.");
            }
            $users = User::all();
        } else {
            // Get specific users if employee_ids are provided
            $employeeIds = is_array($data['employee_id']) ? $data['employee_id'] : [$data['employee_id']];
            $users = User::whereIn('employee_id', $employeeIds)->get();
        }
        $leaveTypes = $this->leaveManagementRepository->getAllLeaveTypes();
            $result = [];
            foreach ($users as $user) {
                $result[] = [
                    'employee_id' => $user->employee_id,
                ];
            $validator = \Validator::make($data, [
                'date_earn' => 'required|date_format:Y-m-d',
            ]);
            if ($validator->fails()) {
                throw new InvalidArgumentException($validator->errors()->first());
            }
        }
        // check if earn is already locked for the month
        $isEarnLocked = $this->leaveEarnRepository->isEarnLockedForMonth(Carbon::parse($data['date_earn'])->month);
        if($isEarnLocked) {
            throw new InvalidArgumentException("Leave earn already locked for the month of ". Carbon::parse($data['date_earn'])->format('F Y'));
        }
        // continue creating leave earn entries if not locked
        $finalResult = [];
        foreach ($result as $key => $value) {
            $dtr = $this->dtrRepository->getDtrCorrectionsAbsentByMonth($value['employee_id'], Carbon::parse($data['date_earn'])->month);
            $leaveEarned = $this->leaveEarnRepository->getLeaveEarnByDaysAbsent($dtr);
            foreach ($leaveTypes as $leaveType) {
                if($leaveType->id == 1 || $leaveType->id == 2) {
                    $value['leave_type_id'] = $leaveType->id;
                    // $value['leave_type'] = $leaveType->type;
                    // $value['leave_name'] = $leaveType->name;
                    $value["earn"] = $leaveType->id == 1 ? $leaveEarned : 1.25;
                    $value["operator"] = "+";
                    $value["date_earned"] = $data['date_earn'];
                    $value["status"] = "locked";
                    // check if earn is already locked for the month
                    
                
                    
                    $created = $this->leaveEarnRepository->createLeaveEarn($value);
                    $this->auditTrailService->log(
                        'created',
                        'leave_earn',
                        "Created new leave earn entry for employee ID: {$value['employee_id']}, Leave Type ID: {$leaveType->id}",
                        null,
                        $created->toArray()
                    );
                    $leaveManagementData = [
                        'employee_id' => $value['employee_id'],
                        'leave_type_id' => $leaveType->id,
                        'operator' => "+",
                        'no_of_leaves' => $leaveEarned,
                        'remarks' => "Leave earned for the month",
                        'date_managed' => $data['date_earn'],
                        'earn_id' => $created->id
                    ];
                    $leaveManagement = $this->leaveManagementRepository->createLeaveManagementFromReturn($leaveManagementData);
                    $this->auditTrailService->log(
                        'created',
                        'leave_management',
                        "Created new leave management entry for employee ID: {$leaveManagementData['employee_id']}, Leave Type ID: {$leaveManagementData['leave_type_id']}",
                        null,
                        $leaveManagement->toArray()
                    );
                    $finalResult[] = $created;
                }
            }
        }
        return $finalResult;
    }

    // check if there is problematic time entry by month
    private function hasProblematicTimeEntry( string $month): bool
    {
        $timeEntries = $this->timeEntriesRepository->getTimeEntriesByMonth($month);
        return $timeEntries->contains(function ($entry) {
            return strpos($entry->status, 'P') !== false;
        });
    }

    //  adjustment function to create leave earn adjustment entries
    public function adjustLeaveEarn(array $data)
    {
        $validator = \Validator::make($data, [
            'employee_id' => 'required|string',
            'leave_type_id' => 'required|integer',
            'earn' => 'required|numeric',
            'operator' => 'required|in:+,-',
            'date_earned' => 'required|date_format:Y-m-d',
            'remarks' => 'nullable|string',
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $data["status"] = "locked";

        $created = $this->leaveEarnRepository->createLeaveEarn($data);
        $this->auditTrailService->log(
            'created',
            'leave_earn',
            "Created leave earn adjustment for employee ID: {$data['employee_id']}, Leave Type ID: {$data['leave_type_id']}",
            null,
            $created->toArray()
        );

        return $created;
    }


}