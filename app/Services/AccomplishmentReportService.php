<?php
namespace App\Services;
use App\Repositories\AccomplishmentReportRepository;
use App\Repositories\TimeEntriesRepository;
use App\Models\AccomplishmentReport;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;   
use Illuminate\Support\Facades\Validator;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Collection;

class AccomplishmentReportService
{
    protected AccomplishmentReportRepository $accomplishmentReportRepository;
    protected TimeEntriesRepository $timeEntryRepository;
    protected AuditTrailService $auditTrailService;

    public function __construct(AccomplishmentReportRepository $accomplishmentReportRepository, TimeEntriesRepository $timeEntryRepository, AuditTrailService $auditTrailService)
    {
        $this->accomplishmentReportRepository = $accomplishmentReportRepository;
        $this->timeEntryRepository = $timeEntryRepository;
        $this->auditTrailService = $auditTrailService;
    }

    /**
     * Get all accomplishment reports with filters
     *
     * @param array $params Query parameters for filtering
     * @return LengthAwarePaginator
     * @throws InvalidArgumentException
     */
    public function getAllAccomplishmentReports(array $params = []): LengthAwarePaginator|Collection
    {
        $validator = Validator::make($params, [
            'employee_id' => 'nullable|string',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d',
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }
        $filters = $this->processFilters($params);
        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? null;

        return $this->accomplishmentReportRepository->getFilteredAccomplishmentReports($filters, $limit, $page);
    }

    /**
     * Process and sanitize filters
     *
     * @param array $params
     * @return array
     */
    protected function processFilters(array $params): array
    {
        return array_filter($params, fn($value) => !is_null($value) && $value !== '');
    }

    /**
     * Find an accomplishment report by ID
     *
     * @param int $id Accomplishment report ID
     * @return AccomplishmentReport|null Accomplishment report or null if not found
     */
    public function findReportById(int $id): ?AccomplishmentReport
    {
        return $this->accomplishmentReportRepository->findReportById($id);
    }
    /**
     * Create multiple accomplishment reports
     *
     * @param array $data Array of report data items
     * @return array Newly created reports
     * @throws InvalidArgumentException
     */
    public function createReport(array $data): array
    {
        $results = [];
        
        foreach ($data as $reportData) {
            $validator = Validator::make($reportData, [
                'employee_id' => 'required|string',
                'schedule_date' => 'required|date_format:Y-m-d',
                'report' => 'required|string|max:255',
                'duration' => 'nullable|date_format:H:i:s',
            ]);
            
            if ($validator->fails()) {
                throw new InvalidArgumentException($validator->errors()->first());
            }
            
            // Get time entry for this employee and schedule date
            $timeEntry = $this->timeEntryRepository->getTimeEntryByScheduleAndEmployee(
                $reportData['schedule_date'], 
                $reportData['employee_id']
            );
            
            if ($timeEntry) {
                $reportData['time_entry_id'] = $timeEntry->id;
            }
            
            $result = $this->accomplishmentReportRepository->createReport($reportData);
            $results[] = $result;
            
            // Log the creation
            $this->auditTrailService->log(
                'created',
                'AccomplishmentReport',
                'Created an accomplishment report for employee: ' . $reportData['employee_id'] . 
                (isset($timeEntry) ? ' with time entry ID: ' . $timeEntry->id : ' without time entry'),
                null,
                $result->toArray() ?? []
            );
            
            // Update time entry if it exists
            if ($timeEntry) {
                $updateTimeEntry = $this->timeEntryRepository->updateTimeEntry($timeEntry->id, ['accomplishment_report' => true]);
                $this->auditTrailService->log(
                    'updated',
                    'TimeEntry',
                    'Updated time entry ID: ' . $timeEntry->id . ' to set accomplishment_report to true',
                    null,
                    $updateTimeEntry->toArray() ?? []
                );
            }
        }
        
        return $results;
    }

    /**
     * Update an accomplishment report
     * @param int $id Accomplishment report ID
     * @param array $data Accomplishment report data
     * @return AccomplishmentReport Updated accomplishment report
     */
    public function updateReport(int $id, array $data): AccomplishmentReport
    {
        $validator = Validator::make($data, [
            'employee_id' => 'sometimes|integer|exists:employees,id',
            'duration' => 'sometimes|date_format:H:i:s',
            'schedule_date' => 'sometimes|date_format:Y-m-d',
            'report' => 'sometimes|string|max:255',
        ]);
        if ($validator->fails()) {
            throw new InvalidArgumentException($validator->errors()->first());
        }

        $oldReport = $this->findReportById($id);
        if (!$oldReport) {
            throw new InvalidArgumentException("Report not found");
        }

        $result = $this->accomplishmentReportRepository->update($id, $data);

        $this->auditTrailService->log(
            'updated',
            'AccomplishmentReport',
            'Updated an accomplishment report with ID: ' . $id,
            $oldReport->toArray() ?? [],
            $result->toArray() ?? []
        );

        return $result;
    }

    /**
     * Delete an accomplishment report by ID
     *
     * @param int $id Accomplishment report ID
     * @return bool True if deletion was successful, false otherwise
     * @throws InvalidArgumentException
     */
    public function deleteReport(int $id): bool
    {
        $report = $this->findReportById($id);
        if (!$report) {
            throw new InvalidArgumentException("Report not found");
        }
        $this->auditTrailService->log(
            'deleted',
            'AccomplishmentReport',
            'Deleted an accomplishment report with ID: ' . $id,
            $report->toArray() ?? [],
            null
        );
        return $this->accomplishmentReportRepository->deleteReport($id);
    }
}