<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\TimeEntriesService;
use App\Traits\APIResponse;

class TimeEntriesController extends Controller
{
    use APIResponse;
    protected TimeEntriesService $timeEntriesService;

    /**
     * Constructor for TimeEntriesController
     * Injects TimeEntriesService dependency for handling time entry-related operations
     * 
     * @param TimeEntriesService $timeEntriesService Service class for time entry operations
     */
    public function __construct(TimeEntriesService $timeEntriesService)
    {
        $this->timeEntriesService = $timeEntriesService;
    }

    /**
     * Retrieves all time entries from the database with filters
     * GET /api/v1/time_entries?date=2023-10-01&employee_id=123&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered time entries
     */
    public function index(Request $request)
    {
        try {
            $timeEntries = $this->timeEntriesService->getAllTimeEntries($request->all());
            return $this->sendResponse($timeEntries, 'Time entries retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving time entries: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves a specific time entry by ID
     * GET /api/v1/time_entries/{id}
     * 
     * @param int $id The ID of the time entry to retrieve
     * @return \Illuminate\Http\JsonResponse Single time entry data
     */
    public function show($id)
    {
        try {
            $timeEntry = $this->timeEntriesService->findTimeEntryById($id);
            if (!$timeEntry) {
                return $this->sendError('Time entry not found', null, 404);
            }
            return $this->sendResponse($timeEntry, 'Time entry retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving time entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Creates a new time entry
     * POST /api/v1/time_entries
     * 
     * @param Request $request Contains time entry data
     * @return \Illuminate\Http\JsonResponse Created time entry data
     */
    public function store(Request $request)
    {
        try {
            $timeEntry = $this->timeEntriesService->createTimeEntry($request->all());
            return $this->sendResponse($timeEntry, 'Time entry created successfully', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error creating time entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Updates an existing time entry
     * PUT /api/v1/time_entries/{id}
     * 
     * @param Request $request Contains updated time entry data
     * @param int $id The ID of the time entry to update
     * @return \Illuminate\Http\JsonResponse Updated time entry data
     */
    public function update(Request $request, $id)
    {
        try {
            $timeEntry = $this->timeEntriesService->updateTimeEntry($id, $request->all());
            return $this->sendResponse($timeEntry, 'Time entry updated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error updating time entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Deletes a time entry
     * DELETE /api/v1/time_entries/{id}
     * 
     * @param int $id The ID of the time entry to delete
     * @return \Illuminate\Http\JsonResponse Success message upon deletion
     */
    public function destroy($id)
    {
        try {
            $this->timeEntriesService->deleteTimeEntry($id);
            return $this->sendResponse(null, 'Time entry deleted successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error deleting time entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves attendance summary for employees over a specified month
     * GET /api/v1/attendance/summary?month=2025-01&employee_id=123
     * 
     * @param Request $request Contains query parameters for the summary
     * @return \Illuminate\Http\JsonResponse Attendance summary data
     */
    public function attendanceSummary(Request $request)
    {
        try {
            \Log::info("Received request for attendance summary with parameters: " . json_encode($request->all()));
            
            // Validate required parameters
            $request->validate([
                'month' => 'required|date_format:Y-m',
                'employee_id' => 'sometimes|string',
                'status' => 'sometimes|string',
            ]);
            
            // $summary = $this->timeEntriesService->getAttendanceSummary(
            //     $request->input('month'),
            //     $request->input('employee_id'),
            //     $request->input('status')
            // );

            $summary = $this->timeEntriesService->getAttendanceSummary($request->all());
            
            return $this->sendResponse($summary, 'Attendance summary retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving attendance summary: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }


    // Generates a tardiness report for employees over a specified date range
    public function generateTardinessReport(Request $request)
    {
        try {
            $report = $this->timeEntriesService->generateTardinessReport($request->all());
            return $this->sendResponse($report, 'Tardiness report generated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error generating tardiness report: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // generates an undertime report for employees over a specified date range
    public function generateUndertimeReport(Request $request)
    {
        try {
            $report = $this->timeEntriesService->generateUndertimeReport($request->all());
            return $this->sendResponse($report, 'Undertime report generated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error generating undertime report: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // generates a dtr correction report for employees over a specified date range
    public function generateDtrCorrectionReport(Request $request)
    {
        try {
            $report = $this->timeEntriesService->generateDtrCorrectionReport($request->all());
            return $this->sendResponse($report, 'DTR Correction report generated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error generating DTR correction report: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // generates an absences report for employees over a specified date range
    public function generateAbsencesReport(Request $request)
    {
        echo "Generating absences report...";
        try {
            $report = $this->timeEntriesService->generateAbsencesReport($request->all());
            return $this->sendResponse($report, 'Absences report generated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error generating absences report: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }   
    }

    // generates a perfect attendance report for employees over a specified date range
    public function generatePerfectAttendanceReport(Request $request)
    {
        try {
            $report = $this->timeEntriesService->generatePerfectAttendanceReport($request->all());
            return $this->sendResponse($report, 'Perfect attendance report generated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error generating perfect attendance report: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // generates online employees report for employees over a specified date range  
    public function generateOnlineAttendanceReport(Request $request)
    {
        try {
            $report = $this->timeEntriesService->generateOnlineAttendanceReport($request->all());
            return $this->sendResponse($report, 'Online attendance report generated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error generating online attendance report: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // generates an issue tracker report for employees over a specified date range
    public function generateIssueTrackerReport(Request $request)
    {
        try {
            $report = $this->timeEntriesService->generateIssueTrackerReport($request->all());
            return $this->sendResponse($report, 'Issue tracker report generated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error generating issue tracker report: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // generates a payroll summary report for employees over a specified date range
    public function generatePayrollSummaryReport(Request $request)
    {
        try {
            $report = $this->timeEntriesService->generatePayrollSummaryReport($request->all());
            return $this->sendResponse($report, 'Payroll summary report generated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error generating payroll summary report: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // stores training time entries
    public function storeTrainingEntries(Request $request)
    {
        try {
            $timeEntries = $this->timeEntriesService->storeTrainingEntries($request->all());
            return $this->sendResponse($timeEntries, 'Training time entries stored successfully', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error storing training time entries: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
}
