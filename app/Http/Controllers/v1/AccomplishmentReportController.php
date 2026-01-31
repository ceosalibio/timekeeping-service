<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Traits\APIResponse;
use App\Services\AccomplishmentReportService;

class AccomplishmentReportController extends Controller
{
    use APIResponse;
    protected AccomplishmentReportService $accomplishmentReportService;

    public function __construct(AccomplishmentReportService $accomplishmentReportService)
    {
        $this->accomplishmentReportService = $accomplishmentReportService;
    }

    /**
     * Retrieves all accomplishment reports from the database with filters
     * GET /api/v1/accomplishment-reports?employee_id=123&schedule_date=2023-10-01&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered accomplishment reports
     */
    public function index(Request $request)
    {
        try {
            $reports = $this->accomplishmentReportService->getAllAccomplishmentReports($request->all());
            return $this->sendResponse($reports, 'Accomplishment Reports retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving accomplishment reports: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves a specific accomplishment report by ID
     * GET /api/v1/accomplishment-reports/{id}
     * 
     * @param int $id The ID of the accomplishment report to retrieve
     * @return \Illuminate\Http\JsonResponse Single accomplishment report data
     */
    public function show($id)
    {
        try {
            $report = $this->accomplishmentReportService->findReportById($id);
            if (!$report) {
                return $this->sendError('Accomplishment Report not found', null, 404);
            }
            return $this->sendResponse($report, 'Accomplishment Report retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving accomplishment report: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Creates a new accomplishment report
     * POST /api/v1/accomplishment-reports
     * 
     * @param Request $request Contains data for the new accomplishment report
     * @return \Illuminate\Http\JsonResponse Created accomplishment report data
     */
    public function store(Request $request)
    {
        try {
            $data = $this->accomplishmentReportService->createReport($request->all());
            return $this->sendResponse($data, 'Accomplishment Report created successfully', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error creating accomplishment report: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Updates an existing accomplishment report
     * PUT /api/v1/accomplishment-reports/{id}
     * 
     * @param Request $request Contains updated data for the accomplishment report
     * @param int $id The ID of the accomplishment report to update
     * @return \Illuminate\Http\JsonResponse Updated accomplishment report data
     */    public function update(Request $request, int $id)
    {
        try {
            $report = $this->accomplishmentReportService->updateReport($id, $request->all());
            if (!$report) {
                return $this->sendError('Accomplishment Report not found', null, 404);
            }
            return $this->sendResponse($report, 'Accomplishment Report updated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error updating accomplishment report: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Deletes an accomplishment report
     * DELETE /api/v1/accomplishment-reports/{id}
     * 
     * @param int $id The ID of the accomplishment report to delete
     * @return \Illuminate\Http\JsonResponse Success message upon deletion
     */    public function destroy($id)
    {
        try {
            $deleted = $this->accomplishmentReportService->deleteReport($id);
            if (!$deleted) {
                return $this->sendError('Accomplishment Report not found', null, 404);
            }
            return $this->sendResponse(null, 'Accomplishment Report deleted successfully');
        } catch (\Throwable $th) {
            \Log::error('Error deleting accomplishment report: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
}
