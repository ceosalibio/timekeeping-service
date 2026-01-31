<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\OfficialBusinessService;
use App\Traits\APIResponse;

class OfficialBusinessController extends Controller
{
    use APIResponse;
    protected OfficialBusinessService $officialBusinessService;

    /**
     * Constructor for OfficialBusinessController
     * Injects OfficialBusinessService dependency for handling official business operations
     * 
     * @param OfficialBusinessService $officialBusinessService Service class for official business operations
     */
    public function __construct(OfficialBusinessService $officialBusinessService)
    {
        $this->officialBusinessService = $officialBusinessService;
    }

    /**
     * Retrieves all official business entries from the database with filters
     * GET /api/v1/official_business?date=2023-10-01&employee_id=123&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered official business entries
     */
    public function index(Request $request)
    {
        try {
            $officialBusinesses = $this->officialBusinessService->getAllOfficialBusiness($request->all());
            return $this->sendResponse($officialBusinesses, 'Official business entries retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving official business entries: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
    /**
     * Retrieves a specific official business entry by ID
     * GET /api/v1/official_business/{id}
     * 
     * @param int $id The ID of the official business entry to retrieve
     * @return \Illuminate\Http\JsonResponse Single official business entry data
     */
    public function show($id)
    {
        try {
            $officialBusiness = $this->officialBusinessService->findOfficialBusinessById($id);
            if (!$officialBusiness) {
                return $this->sendError('Official business entry not found', null, 404);
            }
            return $this->sendResponse($officialBusiness, 'Official business entry retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving official business entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Creates a new official business record
     * POST /api/v1/official_business
     * 
     * @param Request $request Contains official business data
     * @return \Illuminate\Http\JsonResponse Created official business entry data
     */    public function store(Request $request)
    {
        try {
            $officialBusiness = $this->officialBusinessService->createOfficialBusiness($request->all());
            return $this->sendResponse($officialBusiness, 'Official business entry created successfully', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error creating official business entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Updates an existing official business record
     * PUT /api/v1/official_business/{id}
     * @param Request $request Contains updated official business data
     * @param int $id The ID of the official business entry to update
     * @return \Illuminate\Http\JsonResponse Updated official business entry data
     */
    public function update(Request $request, int $id)
    {
        try {
            $officialBusiness = $this->officialBusinessService->updateOfficialBusiness($id, $request->all());
            if (!$officialBusiness) {
                return $this->sendError('Official business entry not found', null, 404);
            }
            return $this->sendResponse($officialBusiness, 'Official business entry updated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error updating official business entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Deletes an official business entry by ID
     * DELETE /api/v1/official_business/{id}
     * @param int $id The ID of the official business entry to delete
     * @return \Illuminate\Http\JsonResponse Success message upon deletion
     */
    public function destroy(int $id)
    {
        try {
            $this->officialBusinessService->deleteOfficialBusiness($id);
            return $this->sendResponse(null, 'Official business entry deleted successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error deleting official business entry: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // approval method
    public function approval(Request $request)
    {
        try {
            $officialBusiness = $this->officialBusinessService->approvalOfficialBusiness($request->all());
            return $this->sendResponse($officialBusiness, 'Official business entry approval processed successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error processing official business approval: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
}