<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Biometric;
use App\Traits\APIResponse;
use App\Services\BiometricService;


class BiometricController extends Controller
{
    protected BiometricService $biometricService;
     use APIResponse;
     public function __construct(BiometricService $biometricService)
     {
          $this->biometricService = $biometricService;
     }   
    
     /**
      * Retrieves all biometric entries from the database with filters
      * GET /api/v1/biometrics?biometric_id=123&time=08:00:00&page=1&limit=10
      * 
      * @param Request $request Contains query parameters for filtering
      * @return \Illuminate\Http\JsonResponse List of filtered biometric entries
      */
     public function index(Request $request)
     {
          try {
                $biometrics = $this->biometricService->getAllBiometrics($request->all());
                return $this->sendResponse($biometrics, 'Biometrics retrieved successfully');
          } catch (\InvalidArgumentException $e) {
                return $this->sendError($e->getMessage(), null, 422);
          } catch (\Throwable $th) {
                \Log::error('Error retrieving biometrics: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
          }
     }

        /**
        * Retrieves a specific biometric entry by ID
        * GET /api/v1/biometrics/{id}
        * 
        * @param int $id The ID of the biometric entry to retrieve
        * @return \Illuminate\Http\JsonResponse Single biometric entry data
        */
        public function show($id)
        {
            try {
                    $biometric = $this->biometricService->findBiometricById($id);
                    if (!$biometric) {
                        return $this->sendError('Biometric not found', null, 404);
                    }
                    return $this->sendResponse($biometric, 'Biometric retrieved successfully');
            } catch (\Throwable $th) {
                    \Log::error('Error retrieving biometric: ' . $th->getMessage());
                    return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
            }
        }

        /** Store a newly created resource in storage.
         * 
         * POST /api/v1/biometrics
         * @param Request $request
         * @return \Illuminate\Http\JsonResponse
         */
        public function store(Request $request)
        {
            try {
                $data = $this->biometricService->createBiometric($request->all());
                return $this->sendResponse($data, 'Biometric created successfully', 201);
            } catch (\InvalidArgumentException $e) {
                return $this->sendError($e->getMessage(), null, 422);
            } catch (\Throwable $th) {
                \Log::error('Error creating biometric: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
            }
        }

        /**
         * Update the specified resource in storage.
         * PUT /api/v1/biometrics/{id}
         * @param Request $request
         * @param int $id
         * @return \Illuminate\Http\JsonResponse
         * @throws \Throwable
         */

         public function update(Request $request, int $id)
         {
            try {
                $biometric = $this->biometricService->updateBiometric($id, $request->all());
                if (!$biometric) {
                    return $this->sendError('Biometric not found', null, 404);
                }
                return $this->sendResponse($biometric, 'Biometric updated successfully');
            } catch (\InvalidArgumentException $e) {
                return $this->sendError($e->getMessage(), null, 422);
            } catch (\Throwable $th) {
                \Log::error('Error updating biometric: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
            }
         }

            /**
            * Remove the specified resource from storage.
            * DELETE /api/v1/biometrics/{id}
            * @param int $id
            * @return \Illuminate\Http\JsonResponse
            * @throws \Throwable
            */
            public function destroy(int $id)
            {
                try {
                    $deleted = $this->biometricService->deleteBiometric($id);
                    if (!$deleted) {
                        return $this->sendError('Biometric not found', null, 404);
                    }
                    return $this->sendResponse(null, 'Biometric deleted successfully');
                } catch (\Throwable $th) {
                    \Log::error('Error deleting biometric: ' . $th->getMessage());
                    return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
                }
            }

    /**
     * Update unsynced biometric records
     * POST /api/v1/biometrics/unsynced
     * @param Request $request Contains unsynced biometric data
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateUnsyncedRecords(Request $request)
    {
        try {
            $data = $this->biometricService->updateUnsyncedRecords($request->all());
            return $this->sendResponse($data, 'Unsynced biometric records updated successfully');
        } catch (\InvalidArgumentException $e) {
            return $this->sendError($e->getMessage(), null, 422);
        } catch (\Throwable $th) {
            \Log::error('Error updating unsynced biometric records: ' . $th->getMessage());
            return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
        }
    }

    
}
