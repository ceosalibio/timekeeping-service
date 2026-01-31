<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\CompensatoryTimeOffService;
use App\Traits\APIResponse;

class CompensatoryTimeOffController extends Controller
{
    use APIResponse;
    protected CompensatoryTimeOffService $compensatoryTimeOffService;

    public function __construct(CompensatoryTimeOffService $compensatoryTimeOffService)
    {
        $this->compensatoryTimeOffService = $compensatoryTimeOffService;
    }

    /**
     * Retrieves all compensatory time off entries from the database with filters
     * GET /api/v1/cto?date=2023-10-01&employee_id=123&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered compensatory time off entries
     */
    public function index(Request $request)
    {
        try {
            $ctos = $this->compensatoryTimeOffService->getAllCompensatoryTimeOffEntries($request->all());
            return $this->sendResponse($ctos, 'Compensatory Time Off entries retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving compensatory time off entries: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves a specific compensatory time off entry by ID
     * GET /api/v1/cto/{id}
     * 
     * @param int $id The ID of the compensatory time off entry to retrieve
     * @return \Illuminate\Http\JsonResponse Single compensatory time off entry data
     */
    public function show($id)
    {
        try {
            $cto = $this->compensatoryTimeOffService->findCTOById($id);
            if (!$cto) {
                return $this->sendError('Compensatory Time Off entry not found', null, 404);
            }
            return $this->sendResponse($cto, 'Compensatory Time Off entry retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving compensatory time off entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
    /**
     * Store a newly created resource in storage.
     * POST /api/v1/cto
     * 
     * @param Request $request Contains data for creating a new compensatory time off entry
     * @return \Illuminate\Http\JsonResponse The created compensatory time off entry
     */
    public function store(Request $request)
    {
        try {
            $cto = $this->compensatoryTimeOffService->createCompensatoryTimeOffEntry($request->all());
            return $this->sendResponse($cto, 'Compensatory Time Off entry created successfully', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error creating compensatory time off entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /*
    *update a compensatory time off entry
    * PUT /api/v1/cto/{id}

    */
    public function update(Request $request, $id)
    {
        try {
            $cto = $this->compensatoryTimeOffService->updateCTO($id, $request->all());
            return $this->sendResponse($cto, 'Compensatory Time Off entry updated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error updating compensatory time off entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Delete a compensatory time off entry
     * DELETE /api/v1/cto/{id}
     * 
     * @param int $id The ID of the compensatory time off entry to delete
     * @return \Illuminate\Http\JsonResponse Success message upon deletion
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->compensatoryTimeOffService->deleteCTO($id);
            if (!$deleted) {
                return $this->sendError('Compensatory Time Off entry not found', null, 404);
            }
            return $this->sendResponse(null, 'Compensatory Time Off entry deleted successfully');
        } catch (\Throwable $th) {
            \Log::error('Error deleting compensatory time off entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Get available compensatory time off hours for an employee
     * GET /api/v1/cto/available-hours?employee_id=123
     * 
     * @param Request $request Contains employee_id query parameter
     * @return \Illuminate\Http\JsonResponse Available compensatory time off hours
     */
    public function availableHours(Request $request)
    {
        try {
            $employeeId = $request->query('employee_id');
            if (!$employeeId) {
                return $this->sendError('employee_id query parameter is required', null, 422);
            }
            $availableHours = $this->compensatoryTimeOffService->getAvailableHours($employeeId);
            return $this->sendResponse($availableHours, 'Available hours retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving available compensatory time off hours: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // approval function here
    public function approval(Request $request)
    {
        try {
            $result = $this->compensatoryTimeOffService->approvalCTO($request->all());
            return $this->sendResponse($result, 'Compensatory Time Off approval processed successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error processing compensatory time off approval: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // operator update function here
    public function operatorUpdate(Request $request)
    {
        try {
            $result = $this->compensatoryTimeOffService->operatorUpdateCTO($request->all());
            return $this->sendResponse($result, 'Compensatory Time Off operator update processed successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error processing compensatory time off operator update: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Get available compensatory time off hours for an employee
     * GET /api/v1/cto/available_hours?employee_id=123
     * 
     * @param Request $request Contains employee_id query parameter
     * @return \Illuminate\Http\JsonResponse Available compensatory time off hours
     */
    public function getAvailableCtoHours(Request $request)
    {
        try {
            $result = $this->compensatoryTimeOffService->getAvailableCtoHours($request->all());
            return $this->sendResponse($result, 'Available compensatory time off hours retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving available compensatory time off hours: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
}
