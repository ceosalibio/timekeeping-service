<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\TravelOrderService;
use App\Traits\APIResponse;

class TravelOrderAuthorityController extends Controller
{
    //
    use APIResponse;
    protected $travelOrderService;

    public function __construct(TravelOrderService $travelOrderService)
    {
        $this->travelOrderService = $travelOrderService;
    }

    /**
     * Retrieves all travel order entries that require authority approval
     * GET /api/v1/filing_authority/travel_order?date=2023-10-01&employee_id=123&page=1&limit=10
     * 
     * @param Request $request Contains query parameters for filtering
     * @return \Illuminate\Http\JsonResponse List of filtered travel order entries requiring authority approval
     */
    public function index(Request $request)
    {
        try {
            $travelOrders = $this->travelOrderService->getFilteredTravelOrdersAuthority($request->all());
            return $this->sendResponse($travelOrders, 'Travel orders for authority retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving travel orders for authority: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Retrieves a specific travel order entry by ID that requires authority approval
     * GET /api/v1/filing_authority/travel_order/{id}
     * 
     * @param int $id The ID of the travel order entry to retrieve
     * @return \Illuminate\Http\JsonResponse Single travel order entry data requiring authority approval
     */
    public function show($id)
    {
        try {
            $travelOrder = $this->travelOrderService->findTravelOrderById($id);
            return $this->sendResponse($travelOrder, 'Travel order for authority retrieved successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error retrieving travel order for authority: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Store a newly created resource in storage.
     * *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

        try {
            $travelOrder = $this->travelOrderService->createTravelOrder($request->all(), true);
            return $this->sendResponse($travelOrder, 'Travel order created successfully', 201);
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error creating travel order: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Update an existing travel order entry
     *
     * @param int $id
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update($id, Request $request)
    {
        try {
            $travelOrder = $this->travelOrderService->updateTravelOrder($id, $request->all());
            return $this->sendResponse($travelOrder, 'Travel order updated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error updating travel order: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    /**
     * Delete a travel order  entry by its ID
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->travelOrderService->deleteTravelOrder($id);
            if (!$deleted) {
                return $this->sendError('Travel order not found', null, 404);
            }
            return $this->sendResponse(null, 'Travel order deleted successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error deleting travel order: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    // approval function
    public function approval(Request $request)
    {
        try {
            $approval = $this->travelOrderService->approvalTravelOrderAuthority($request->all());
            return $this->sendResponse($approval, 'Travel order authority approval processed successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error processing travel order authority approval: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }
}
