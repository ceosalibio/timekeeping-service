<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\LeaveEarnService;
use App\Traits\APIResponse;

class LeaveEarnController extends Controller
{
    use APIResponse;
    protected LeaveEarnService $leaveEarnService;

    /**
     * Constructor for LeaveEarnController
     * Injects LeaveEarnService dependency for handling leave earn operations
     * 
     * @param LeaveEarnService $leaveEarnService Service class for leave earn operations
     */
    public function __construct(LeaveEarnService $leaveEarnService)
    {
        $this->leaveEarnService = $leaveEarnService;
    }

    /**
     * Retrieves all leave earn entries from the database with filters
     * GET /api/v1/filing/leave_earn?start_date=2023-10-01&end_date=2023-10-10&employee_id=123&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered leave earn entries
     */
    public function index(Request $request)
    {
        try {
            $leaveEarnEntries = $this->leaveEarnService->getAllLeaveEarn($request->all());
            return $this->sendResponse($leaveEarnEntries, 'Leave earn entries retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving leave earn entries: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves a specific leave earn entry by ID
     * GET /api/v1/filing/leave_earn/{id}
     * 
     * @param int $id The ID of the leave earn entry to retrieve
     * @return \Illuminate\Http\JsonResponse Single leave earn entry data
     */
    public function show($id)
    {
        try {
            $leaveEarnEntry = $this->leaveEarnService->findLeaveEarnById($id);
            if (!$leaveEarnEntry) {
                return $this->sendError('Leave earn entry not found', null, 404);
            }
            return $this->sendResponse($leaveEarnEntry, 'Leave earn entry retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving leave earn entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /** Store a newly created resource in storage.
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // return response()->json(['message' => 'Received Leave Earn creation request']);

        try {
            \Log::info('Received Leave Earn creation request'); 
            // Get base data from the request
            $data = $request->all();
            // Call the service to create the leave earn entry
            $leaveEarnEntry = $this->leaveEarnService->createLeaveEarn($data);
            return $this->sendResponse($leaveEarnEntry, 'Leave earn entry created successfully', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error creating leave earn entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Updates an existing leave earn entry
     * PUT /api/v1/filing/leave_earn/{id}
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        try {
            $leaveEarnEntry = $this->leaveEarnService->updateLeaveEarn($id, $request->all());
            return $this->sendResponse($leaveEarnEntry, 'Leave earn entry updated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error updating leave earn entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Deletes a leave earn entry
     * DELETE /api/v1/filing/leave_earn/{id}
     *
     * @param int $id The ID of the leave earn entry to delete
     * @return \Illuminate\Http\JsonResponse Success message upon deletion
     */
    public function destroy($id)
    {
        try {
            $this->leaveEarnService->deleteLeaveEarn($id);
            return $this->sendResponse(null, 'Leave earn entry deleted successfully');
        } catch (\Throwable $th) {
            \Log::error('Error deleting leave earn entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // Adjustment method
    public function adjustment(Request $request)
    {
        try {
            $data = $request->all();
            $adjustedLeaveEarn = $this->leaveEarnService->adjustLeaveEarn($data);
            return $this->sendResponse($adjustedLeaveEarn, 'Leave earn entry adjusted successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error adjusting leave earn entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    
    }
}
