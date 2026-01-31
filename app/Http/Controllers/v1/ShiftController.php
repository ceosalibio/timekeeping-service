<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ShiftService;
use App\Traits\APIResponse;
use App\Http\Requests\StoreShiftRequest;

class ShiftController extends Controller
{   
    use APIResponse;
    protected ShiftService $shiftService;

    /**
     * Constructor for ShiftController
     * Injects ShiftService dependency for handling shift-related operations
     * 
     * @param ShiftService $shiftService Service class for shift operations
     */
    public function __construct(ShiftService $shiftService)
    {
        $this->shiftService = $shiftService;
    }

    /**
     * Retrieves all shifts from the database with filters
     * GET /api/v1/shifts?time_in=09:00&time_out=17:00&page=1&limit=10
     * 
     * @param Request $request Contains query parameters
     * @return \Illuminate\Http\JsonResponse List of filtered shifts
     */

    public function index(Request $request)
    {

        try {
            $shifts = $this->shiftService->getAllShifts($request->all());
            return $this->sendResponse($shifts, 'Shifts retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves a specific shift by ID
     * GET /api/v1/shifts/{id}
     * 
     * @param int $id The ID of the shift to retrieve
     * @return \Illuminate\Http\JsonResponse Single shift data
     */
    public function show($id)
    {
        try {
            $shift = $this->shiftService->findShiftById($id);
            return $this->sendResponse($shift, 'Shift retrieved successfully');
        } catch (\Throwable $th) {
            \Log::error('Error retrieving shift: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Creates a new shift record
     * POST /api/v1/shifts
     * 
     * @param Request $request Contains shift data to be stored
     * @return \Illuminate\Http\JsonResponse Newly created shift data
     */

    public function store(Request $request)
    {
        try {
            [$shift, $message] = $this->shiftService->createShift($request->all());
            $statusCode = $message === 'Shift schedule already exists' ? 200 : 201;
            return $this->sendResponse($shift, $message, $statusCode);
        } catch (\Throwable $th) {
            \Log::error('Error creating shift: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Updates an existing shift record
     * PUT/PATCH /api/v1/shifts/{id}
     * 
     * @param Request $request Contains updated shift data
     * @param int $id The ID of the shift to update
     * @return \Illuminate\Http\JsonResponse Updated shift data
     */
    public function update(Request $request, $id)
    {
        try {
            $shift = $this->shiftService->updateShift($id, $request->all());
            return $this->sendResponse($shift, 'Shift updated successfully');
        } catch (\Throwable $th) {
            \Log::error('Error updating shift: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
   
    /**
     * Deletes a shift record
     * DELETE /api/v1/shifts/{id}
     * 
     * @param int $id The ID of the shift to delete
     * @return \Illuminate\Http\JsonResponse Success message
     */
    public function destroy($id)
    {
        try {
            $this->shiftService->deleteShift($id);
            return $this->sendResponse(null, 'Shift deleted successfully');
        } catch (\Throwable $th) {
            \Log::error('Error deleting shift: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
}

?>