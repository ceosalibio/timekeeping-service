<?php
namespace App\Services;
use App\Repositories\LeaveRepository;
use App\Repositories\LeaveManagementRepository;
use App\Repositories\ShiftRepository;
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon;

class LeaveReturnService
{
    protected LeaveRepository $leaveRepository;
    protected LeaveManagementRepository $leaveManagementRepository;
    protected ShiftRepository $shiftRepository;

    public function __construct(
        LeaveRepository $leaveRepository,
        LeaveManagementRepository $leaveManagementRepository,
        ShiftRepository $shiftRepository
    ) {
        $this->leaveRepository = $leaveRepository;
        $this->leaveManagementRepository = $leaveManagementRepository;
        $this->shiftRepository = $shiftRepository;
    }

    // return leave when work is suspended or on holidays
    public function returnLeaveForSuspendedWorkOrHolidays(array $data, string $returnFrom = 'work_suspension', array $dataFrom = []): void
    {
        $dateManaged = $returnFrom == 'holidays' ? $dataFrom['holiday_date'] : $dataFrom['date_suspended'];
        // echo json_encode($data) . "\n";
        foreach ($data as $key => $value) {
            if(isset($value["leave_id"])) {
                if($returnFrom == 'work_suspension' && !$dataFrom["is_whole_day"]){
                    $shiftId = $value["schedule"]["shift_id"];
                    $shift = $this->shiftRepository->findShiftById($shiftId);
                    $shiftTimeOut = $shift ? $shift->time_out : null;
                    $timeSuspended = $dataFrom["time_suspended"];
                    $timeDiff = $this->getTimeDifference($shiftTimeOut, $timeSuspended);
                }
                $leaveTypeId = $this->leaveManagementRepository->getLeaveTypeIdByEmployeeAndDate($value["employee_id"], $dateManaged);
                if ($returnFrom === 'holidays') {
                    $no_of_leaves = 1.0;
                } elseif (!$dataFrom["is_whole_day"]) {
                    $no_of_leaves = $timeDiff;
                } else {
                    $no_of_leaves = 1.0;
                }
                $leaveManagementData = [
                    'employee_id' => $value["employee_id"],
                    'leave_type_id' => $leaveTypeId,
                    'date_managed' => $dateManaged,
                    'operator' => '+',
                    'no_of_leaves' =>  $no_of_leaves,
                    'remarks' => "Return leave due to {$returnFrom} ID {$dataFrom['id']}",
                ];

                $this->leaveManagementRepository->createLeaveManagementFromReturn($leaveManagementData);
            }
        }
    }

    // return leave for voided leaves
    public function returnLeaveForVoidedLeaves(array $leaveEntry): void
    {
        $leaveManagementData = [
            'employee_id' => $leaveEntry['employee_id'],
            'leave_type_id' => $leaveEntry['leave_type_id'],
            'date_managed' => Carbon::now()->toDateString(),
            'no_of_leaves' => $leaveEntry['total_days'],
            'operator' => '+',
            'remarks' => "Return leave for voided leave ID {$leaveEntry['id']}",
        ];

        $this->leaveManagementRepository->createLeaveManagementFromReturn($leaveManagementData);
    }
  

    private function getTimeDifference(string $startTime, string $endTime)
    {
        // Normalize to H:i if H:i:s is provided
            $startTime = substr($startTime, 0, 5);
            $endTime = substr($endTime, 0, 5);

            $startObj = Carbon::createFromFormat('H:i', $startTime);
            $endObj = Carbon::createFromFormat('H:i', $endTime);

            $diffMinutes = $endObj->diffInMinutes($startObj, false);
            $hours = intdiv($diffMinutes, 60);
            $minutes = abs($diffMinutes % 60);
            // echo "Calculated Hours: " . $hours . ", Minutes: " . $minutes . "\n";
            $hoursEquivalent = $this->leaveManagementRepository->getEquivalentEarnHoursLeave($hours);
            $minutesEquivalent = $this->leaveManagementRepository->getEquivalentEarnMinutesLeave($minutes);
            $totalReturnLeave = $hoursEquivalent + $minutesEquivalent;
            return $totalReturnLeave;
    }


}