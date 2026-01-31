<?php
namespace App\Repositories;
use App\Models\AccomplishmentReport;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AccomplishmentReportRepository
{
    /**
     * Get filtered and paginated accomplishment reports.
     *
     * @param array $filters
     * @param int $perPage
     * @param int $page
     * @return LengthAwarePaginator
     */
    public function getFilteredAccomplishmentReports(array $filters, ?int $perPage, int $page = 1): LengthAwarePaginator|Collection
    {
        $query = AccomplishmentReport::query();

        // Date filters
        if (!empty($filters['start_date'])) {
            $query->where('schedule_date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->where('schedule_date', '<=', $filters['end_date']);
        }
        if (!empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        // Time Entry filter
        if (!empty($filters['time_entry_id'])) {
            $query->where('time_entry_id', $filters['time_entry_id']);
        }
        // Paginate results
        if($perPage){
            return $query->paginate($perPage, ['*'], 'page', $page);
        }else{
            return $query->get();
        }
    }

    /**
     * Find an accomplishment report by its ID.
     *
     * @param int $id
     * @return AccomplishmentReport|null
     */
    public function findReportById(int $id): ?AccomplishmentReport
    {
        return AccomplishmentReport::find($id);
    }

    /**
     * Create or update an accomplishment report.
     *
     * @param array $data
     * @return AccomplishmentReport
     */
    public function createReport(array $data): AccomplishmentReport
    {
        return DB::transaction(function () use ($data) {
            $report = AccomplishmentReport::create($data);
            return $report;
        });
    }
    public function update(int $id, array $data): AccomplishmentReport
    {
       $report = AccomplishmentReport::findOrFail($id);
       $report->update($data);
     return $report;
    }

    /**
     * Delete an accomplishment report by its ID.
     *
     * @param int $id
     * @return bool
     */
    public function deleteReport(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $report = AccomplishmentReport::find($id);
            if ($report) {
                $report->delete();
                return true;
            }
            return false;
        });
    }
}
