<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\LeaveService;
use App\Traits\APIResponse;

class LeaveController extends Controller
{
    use APIResponse;
    protected LeaveService $leaveService;

    /**
     * Constructor for LeaveController
     * Injects LeaveService dependency for handling leave operations
     * 
     * @param LeaveService $leaveService Service class for leave operations
     */
    public function __construct(LeaveService $leaveService)
    {
        $this->leaveService = $leaveService;
    }

    /**
     * Retrieves all leave entries from the database with filters
     * GET /api/v1/filing/leave?start_date=2023-10-01&end_date=2023-10-10&employee_id=123&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered leave entries
     */
    public function index(Request $request)
    {
        try {
            $leaveEntries = $this->leaveService->getAllLeaveEntries($request->all());
            return $this->sendResponse($leaveEntries, 'Leave entries retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving leave entries: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves a specific leave entry by ID
     * GET /api/v1/filing/leave/{id}
     * 
     * @param int $id The ID of the leave entry to retrieve
     * @return \Illuminate\Http\JsonResponse Single leave entry data
     */
    public function show($id)
    {
        try {
            $leaveEntry = $this->leaveService->findLeaveEntryById($id);
            if (!$leaveEntry) {
                return $this->sendError('Leave entry not found', null, 404);
            }
            return $this->sendResponse($leaveEntry, 'Leave entry retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving leave entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        } 
    }

    /**
     * Store a newly created leave entry in storage.
     * POST /api/v1/filing/leave
     * 
     * @param Request $request The request object containing leave data
     * @return \Illuminate\Http\JsonResponse The created leave entry
     */    public function store(Request $request)
    {
        try {
            $leaveEntry = $this->leaveService->createLeaveEntry($request->all());
            return $this->sendResponse($leaveEntry, 'Leave entry created successfully', 201);
        } catch (\Throwable $th) {
            \Log::error('Error creating leave entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Updates an existing leave entry
     * PUT /api/v1/filing/leave/{id}
     * @param Request $request The request object containing updated leave data
     * @param int $id The ID of the leave entry to update
     * @return \Illuminate\Http\JsonResponse The updated leave entry
     */
    public function update(Request $request, $id)
    {
        try {
            $leaveEntry = $this->leaveService->updateLeaveEntry($id, $request->all());
            return $this->sendResponse($leaveEntry, 'Leave entry updated successfully');
        } catch (\Throwable $th) {
            \Log::error('Error updating leave entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Deletes a leave entry by ID
     * DELETE /api/v1/filing/leave/{id}
     * @param int $id The ID of the leave entry to delete
     * @return \Illuminate\Http\JsonResponse Success message upon deletion
     */
    public function destroy($id)
    {
        try {
            $this->leaveService->deleteLeaveEntry($id);
            return $this->sendResponse(null, 'Leave entry deleted successfully');
        } catch (\Throwable $th) {
            \Log::error('Error deleting leave entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Approves or rejects a leave entry
     * POST /api/v1/approval/leave
     * 
     * @param Request $request The request object containing approval data
     * @return \Illuminate\Http\JsonResponse The updated leave entry with approval status
     */    public function approvalLeave(Request $request)
    {
        try {
            $leaveEntry = $this->leaveService->approvalLeave($request->all());
            return $this->sendResponse($leaveEntry, 'Leave entry approval status updated successfully');
        } catch (\Throwable $th) {
            \Log::error('Error approving/rejecting leave entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }   
    }
}