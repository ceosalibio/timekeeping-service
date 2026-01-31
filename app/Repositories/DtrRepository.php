<?php
namespace App\Repositories;
use App\Models\DtrCorrection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Helpers\QueryHelper;
use App\Repositories\TimeEntriesRepository;
use App\Repositories\ScheduleRepository;

class DtrRepository 
{
   protected TimeEntriesRepository $timeEntriesRepository;
   protected ScheduleRepository $scheduleRepository;
    public function __construct(TimeEntriesRepository $timeEntriesRepository, ScheduleRepository $scheduleRepository)
    {
        $this->timeEntriesRepository = $timeEntriesRepository;
        $this->scheduleRepository = $scheduleRepository;
    }
    /**
     * Get all DTR corrections with optional filters
     *
     * @param array $filters Associative array of filters
     * @return LengthAwarePaginator Paginated list of DTR corrections
     */
    public function getDtrCorrections(array $filters = [], int $page = 1, ?int $perPage): LengthAwarePaginator|Collection
    {
        $query = DtrCorrection::with(['employee','attachments']);

        $fields = [
            'employee_id' => 'string',
            'date_correction' => 'date',
            'schedule_date' => 'date',
            'time_in' => 'datetime',
            'break_in' => 'time',
            'break_out' => 'time',
            'time_out' => 'datetime',
            'remarks' => 'string',
            'reason' => 'string',
            'status' => 'string'
        ];

        QueryHelper::applyFilters($query, $filters, $fields);

        $query->whereHas('employee', function (Builder $q) use ($filters) {
            if (!empty($filters['employee_name'])) {
                $q->where('employee_name', 'like', '%' . $filters['employee_name'] . '%');
            }
        });
        // Apply filters
        // if (isset($filters['employee_id'])) {
        //     $query->where('employee_id', $filters['employee_id']);
        // }
        // if (isset($filters['date_correction'])) {
        //     $query->whereDate('date_correction', $filters['date_correction']);
        // }
        // if (isset($filters['schedule_date'])) {
        //     $query->whereDate('schedule_date', $filters['schedule_date']);
        // }
        // if (isset($filters['time_in'])) {
        //     $query->where('time_in', '>=', $filters['time_in']);
        // }
        // if (isset($filters['break_in'])) {
        //     $query->where('break_in', '>=', $filters['break_in']);
        // }
        // if (isset($filters['break_out'])) {
        //     $query->whereTime('break_out', '<=', $filters['break_out']);
        // }
        // if (isset($filters['time_out'])) {
        //     $query->whereTime('time_out', '<=', $filters['time_out']);
        // }
        // if (isset($filters['remarks'])) {
        //     $query->where('remarks', 'like', '%' . $filters['remarks'] . '%');
        // }
        // if (isset($filters['reason'])) {
        //     $query->where('reason', 'like', '%' . $filters['reason'] . '%');
        // }
        // if (isset($filters['status'])) {
        //     $query->where('status', 'like', '%' . $filters['status'] . '%');
        // }

        // Paginate results
         $query->orderBy('created_at', 'desc');
        if($perPage){
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }

    /**
     * Create a new DTR correction entry
     *
     * @param array $data Data for the new DTR correction
     * @return DtrCorrection The created DTR correction entry
     */
    public function createDtrCorrection(array $data): DtrCorrection
    {
        return DtrCorrection::updateOrCreate(
            [
                'employee_id' => $data['employee_id'],
                'schedule_date' => $data['schedule_date'],
            ],
            $data
        );
    }

    /**
     * Update an existing DTR correction entry
     *
     * @param int $id ID of the DTR correction to update
     * @param array $data Data to update
     * @return DtrCorrection|null The updated DTR correction entry or null if not found
     */

    public function updateDtrCorrection(int $id, array $data): ?DtrCorrection
    {
        // echo "Updating DTR Correction ID: $id\n";
        $dtrCorrection = DtrCorrection::find($id);
        if ($dtrCorrection) {
            $dtrCorrection->update($data);
        }
        return $dtrCorrection;
    }

    /**
     * Find a DTR correction entry by its ID
     *
     * @param int $id
     * @return DtrCorrection|null
     */
    public function findDtrById(int $id)
    {
        $data = DtrCorrection::with(['employee', 'attachments'])->find($id);
        $timeEntry = $this->timeEntriesRepository->getTimeEntryByScheduleAndEmployee($data->schedule_date, $data->employee_id);
        if($timeEntry) {
            $data->time_actual_entry = [
                'time_in' => $timeEntry->time_in,
                'break_in' => $timeEntry->break_in,
                'break_out' => $timeEntry->break_out,
                'time_out' => $timeEntry->time_out,
            ];
        } else {
            $data->time_entry = null;
        }
        return $data;
    }

    /** Delete a DTR correction entry by its ID
     *
     * @param int $id
     * @return bool True if deletion was successful, false otherwise
     */

    public function deleteDtrCorrection(int $id): bool
    {
        $dtrCorrection = DtrCorrection::find($id);
        if ($dtrCorrection) {
            return $dtrCorrection->delete();
        }
        return false;
    }

    /* get dtr by employee and month */
    public function getDtrByEmployeeAndMonth($employeeId, $month)
    {
       return $this->scheduleRepository->getSchedulesByEmployeeAndMonth($employeeId, $month);

    }

    /**
     * Find a DTR correction by employee ID and schedule date
     */
    public function findDtrByEmployeeAndDate($data): ?DtrCorrection
    {
        return DtrCorrection::where('employee_id',$data["employee_id"])
            ->whereDate('schedule_date', $data["schedule_date"])
            ->first();
    }

    // get dtr correction by month (this will use in leave earn service)
    public function getDtrCorrectionsAbsentByMonth($employeeId, $month)
    {
        return DtrCorrection::whereMonth('schedule_date', $month)
            ->where('employee_id', $employeeId)
            ->where('is_absent', true)
            ->count();
    }

    

}