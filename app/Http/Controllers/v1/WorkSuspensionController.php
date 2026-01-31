<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\WorkSuspensionService;
use App\Traits\APIResponse;

class WorkSuspensionController extends Controller
{
    use APIResponse;
    protected WorkSuspensionService $workSuspensionService;

    /**
     * Constructor for WorkSuspensionController
     * Injects WorkSuspensionService dependency for handling work suspension-related operations
     * 
     * @param WorkSuspensionService $workSuspensionService Service class for work suspension operations
     */
    public function __construct(WorkSuspensionService $workSuspensionService)
    {
        $this->workSuspensionService = $workSuspensionService;
    }

    /**
     * Retrieves all work suspensions from the database with filters
     * GET /api/v1/work_suspensions?start_date=2023-09-27&end_date=2023-10-27&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered work suspensions
     */
    public function index(Request $request)
    {
        try {
            $workSuspensions = $this->workSuspensionService->getAllWorkSuspensions($request->all());
            return $this->sendResponse($workSuspensions, 'Work suspensions retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving work suspensions: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves a specific work suspension by ID
     * GET /api/v1/work_suspensions/{id}
     * 
     * @param int $id The ID of the work suspension to retrieve
     * @return \Illuminate\Http\JsonResponse Single work suspension data
     */
    public function show($id)
    {
        try {
            $workSuspension = $this->workSuspensionService->findWorkSuspensionById($id);
            if (!$workSuspension) {
                return $this->sendError('Work suspension not found', null, 404);
            }
            return $this->sendResponse($workSuspension, 'Work suspension retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving work suspension: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/v1/work_suspensions
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function store(Request $request)
    {
        try {
            $workSuspension = $this->workSuspensionService->createWorkSuspension($request->all());
            return $this->sendResponse($workSuspension, 'Work suspension created successfully', 201);
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Update the specified resource in storage.
     * PUT /api/v1/work_suspensions/{id}
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function update(Request $request, int $id)
    {
        try {
            $workSuspension = $this->workSuspensionService->updateWorkSuspension($id, $request->all());
            return $this->sendResponse($workSuspension, 'Work suspension updated successfully');
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));  
        }
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/v1/work_suspensions/{id}
     * @param  int  $id
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function destroy(int $id)
    {
        try {
            $this->workSuspensionService->deleteWorkSuspension($id);
            return $this->sendResponse(null, 'Work suspension deleted successfully');
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Approve work suspension entries
     * POST /api/v1/work_suspensions/approval
     * @param Request $request Contains work suspension approval data
     * @return \Illuminate\Http\JsonResponse Approved work suspension data
     */
    public function approval(Request $request)
    {
        try {
            $workSuspension = $this->workSuspensionService->approvalWorkSuspension($request->all());
            return $this->sendResponse($workSuspension, 'Work suspension approved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error approving work suspension: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }

    }   
}
