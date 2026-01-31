<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\OvertimeService;
use App\Traits\APIResponse;


class OvertimeController extends Controller
{
   protected OvertimeService $overtimeService;
    use APIResponse;
    public function __construct(OvertimeService $overtimeService)
    {
        $this->overtimeService = $overtimeService;
    }   

    /**
     * Retrieves all overtime entries from the database with filters
     * GET /api/v1/overtime?date=2023-10-01&employee_id=123&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered overtime entries
     */
    public function index(Request $request)
    {
        try {
            $overtimes = $this->overtimeService->getAllOvertime($request->all());
            return $this->sendResponse($overtimes, 'Overtimes retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving overtimes: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
    /**
     * Retrieves a specific overtime entry by ID
     * GET /api/v1/overtime/{id}
     * 
     * @param int $id The ID of the overtime entry to retrieve
     * @return \Illuminate\Http\JsonResponse Single overtime entry data
     */
    public function show($id)
    {
        try {
            $overtime = $this->overtimeService->findOvertimeById($id);
            if (!$overtime) {
                return $this->sendError('Overtime not found', null, 404);
            }
            return $this->sendResponse($overtime, 'Overtime retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving overtime: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
    /**
     * Store a newly created resource in storage.
     * POST /api/v1/overtime
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function store(Request $request)
    {
        try {
            $overtime = $this->overtimeService->createOvertime($request->all());
            return $this->sendResponse($overtime, 'Overtime created successfully', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error creating overtime: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Update the specified resource in storage.
     * PUT /api/v1/overtime/{id}
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function update(Request $request, int $id)
    {
        try {
            $overtime = $this->overtimeService->updateOvertime($id, $request->all());
            return $this->sendResponse($overtime, 'Overtime updated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error updating overtime: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/v1/overtime/{id}
     * @param  int  $id
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function destroy(int $id)
    {
        try {
            $this->overtimeService->deleteOvertime($id);
            return $this->sendResponse(null, 'Overtime deleted successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error deleting overtime: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }


    /**
     * Approve or reject an overtime entry
     * POST /api/v1/approval/overtime
     * 
     * @param Request $request Contains approval data
     * @return \Illuminate\Http\JsonResponse Approval result
     */    public function approval(Request $request)
    {
        try {
            $result = $this->overtimeService->approvalOvertime($request->all());
            return $this->sendResponse($result, 'Overtime approval processed successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error processing overtime approval: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        } 
    }   
    
    
    /**
     * Mark an overtime entry as payable
     * POST /api/v1/payable/overtime
     * 
     * @param Request $request Contains payable data
     * @return \Illuminate\Http\JsonResponse Payable result
     */    public function markAsPayable(Request $request)
    {
        try {
            $result = $this->overtimeService->markOvertimeAsPayable($request->all());
            return $this->sendResponse($result, 'Overtime marked as payable successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error marking overtime as payable: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
}
