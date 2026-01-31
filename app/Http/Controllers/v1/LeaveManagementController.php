<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\LeaveManagementService;
use App\Traits\APIResponse;

class LeaveManagementController extends Controller
{
    use APIResponse;
    protected LeaveManagementService $leaveManagementService;

    /**
     * Constructor for LeaveManagementController
     * Injects LeaveManagementService dependency for handling leave management operations
     * 
     * @param LeaveManagementService $leaveManagementService Service class for leave management operations
     */
    public function __construct(LeaveManagementService $leaveManagementService)
    {
        $this->leaveManagementService = $leaveManagementService;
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
            $leaveEntries = $this->leaveManagementService->getAllLeaveManagement($request->all());
            // $leaveEntries = $this->leaveManagementService->getMonthlyLeaveSummaryByEmployee('EMP001', '2025');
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
            $leaveEntry = $this->leaveManagementService->findLeaveEntryById($id);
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
     * Stores a newly created leave entry in storage.
     * POST /api/v1/filing/leave
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     * @throws \Throwable
     */
    public function store(Request $request)
    {
        try {
            $leaveEntry = $this->leaveManagementService->createLeaveManagementEntry($request->all());
            return $this->sendResponse($leaveEntry, 'Leave entry created successfully', 201);
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Updates an existing leave entry
     * PUT /api/v1/filing/leave/{id}
     * 
     * @param Request $request Contains updated leave entry data
     * @param int $id The ID of the leave entry to update
     * @return \Illuminate\Http\JsonResponse Updated leave entry data
     */
    public function update(Request $request, $id)
    {
        try {
            $leaveEntry = $this->leaveManagementService->updateLeaveEntry($id, $request->all());
            return $this->sendResponse($leaveEntry, 'Leave entry updated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);   
        } catch (\Throwable $th) {
            \Log::error('Error updating leave entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Deletes a leave entry by ID
     * DELETE /api/v1/filing/leave/{id}
     * @param int $id The ID of the leave entry to delete
     */

    public function destroy($id)
    {
        try {
            $this->leaveManagementService->deleteLeaveEntry($id);
            return $this->sendResponse(null, 'Leave entry deleted successfully');
        } catch (\Throwable $th) {
            \Log::error('Error deleting leave entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // Retrieves the leave card for a specific employee
    public function getLeaveCardByEmployee(Request $request)
    {
        echo "Fetching leave card for employee...";
        try {
            $leaveEntries = $this->leaveManagementService->getMonthlyLeaveSummaryByEmployee($request->all());
            return $this->sendResponse($leaveEntries, 'Leave entries retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving leave card: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves leave balances for a specific employee
     * GET /api/v1/leave_management/leave_balances?employee_id={employee_id}
     * 
     * @param Request $request Contains query parameters
     * @return \Illuminate\Http\JsonResponse Leave balances data
     */
    public function getLeaveBalancesByEmployee(Request $request)
    {
        // echo "Checking leave balances for employee...";
        try {
            // $employeeId = $request->query('employee_id');
            // if (!$employeeId) {
            //     return $this->sendError('Employee ID is required', null, 422);
            // }

            $leaveBalances = $this->leaveManagementService->getLeaveBalancesByEmployee($request->all());
            return $this->sendResponse($leaveBalances, 'Leave balances retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving leave balances: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
}
