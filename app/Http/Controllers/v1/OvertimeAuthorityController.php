<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\OvertimeService;
use App\Traits\APIResponse;

class OvertimeAuthorityController extends Controller
{
    use APIResponse;
    protected OvertimeService $overtimeService;
    public function __construct(OvertimeService $overtimeService)
    {
        $this->overtimeService = $overtimeService;
    }
    /**
     * Retrieves all overtime entries that require authority approval
     * GET /api/v1/filing_authority/overtime?date=2023-10-01&employee_id=123&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered overtime entries requiring authority approval
     */
    public function index(Request $request)
    {
        try {
            $overtimes = $this->overtimeService->getAllOvertimeForAuthority($request->all());
            return $this->sendResponse($overtimes, 'Overtimes for authority retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving overtimes for authority: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves a specific overtime entry by ID that requires authority approval
     * GET /api/v1/filing_authority/overtime/{id}
     * 
     * @param int $id The ID of the overtime entry to retrieve
     * @return \Illuminate\Http\JsonResponse Single overtime entry data requiring authority approval
     */

    public function show($id)
    {
        try {
            $overtime = $this->overtimeService->findOvertimeByIdForAuthority($id);
            if (!$overtime) {
                return $this->sendError('Overtime not found or does not require authority approval', null, 404);
            }
            return $this->sendResponse($overtime, 'Overtime for authority retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving overtime for authority: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {
            $overtime = $this->overtimeService->createOvertimeAuthority($request->all());
            return $this->sendResponse($overtime, 'Overtime created successfully', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error creating overtime: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Update an existing overtime entry
     *
     * @param int $id
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            $overtime = $this->overtimeService->updateOvertimeAuthority($id, $request->all());
            if (!$overtime) {
                return $this->sendError('Overtime not found', null, 404);
            }
            return $this->sendResponse($overtime, 'Overtime updated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error updating overtime: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
    /**
     * Delete an overtime entry by its ID
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */    public function destroy($id)
    {
        try {
            $deleted = $this->overtimeService->deleteOvertimeAuthority($id);
            if (!$deleted) {
                return $this->sendError('Overtime not found', null, 404);
            }
            return $this->sendResponse(null, 'Overtime deleted successfully');
        } catch (\Throwable $th) {
            \Log::error('Error deleting overtime: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }


    // approval function
    public function approval(Request $request)
    {
        try {
            $overtime = $this->overtimeService->approvalOvertimeAuthority($request->all());
            return $this->sendResponse($overtime, 'Overtime approval processed successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error processing overtime approval: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }   
    }
}
