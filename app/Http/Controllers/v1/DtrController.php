<?php

namespace App\Http\Controllers\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\DtrService;
use App\Traits\APIResponse;
use App\Traits\FileUploadTrait;

class DtrController extends Controller
{
    protected DtrService $dtrService;
     use APIResponse, FileUploadTrait;
     public function __construct(DtrService $dtrService)
     {
          $this->dtrService = $dtrService;
     }   
    
     /**
      * Retrieves all DTR entries from the database with filters
      * GET /api/v1/dtr?date=2023-10-01&employee_id=123&page=1&limit=10
      * 
      * @param Request $request Contains query parameters for filtering
      * @return \Illuminate\Http\JsonResponse List of filtered DTR entries
      */
     public function index(Request $request)
     {
          try {
                $dtrs = $this->dtrService->getAllDtrCorrections($request->all());
                return $this->sendResponse($dtrs, 'DTRs retrieved successfully');
          } catch (\InvalidArgumentException $e) {
                return $this->sendError($e->getMessage(), null, 422);
          } catch (\Throwable $th) {
                \Log::error('Error retrieving DTRs: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
          }
     }
     /**
      * Retrieves a specific DTR entry by ID
      * GET /api/v1/dtr/{id}
      * 
      * @param int $id The ID of the DTR entry to retrieve
      * @return \Illuminate\Http\JsonResponse Single DTR entry data
      */
     public function show($id)
     {
          try {
                $dtr = $this->dtrService->findDtrById($id);
                if (!$dtr) {
                 return $this->sendError('DTR not found', null, 404);
                }
                return $this->sendResponse($dtr, 'DTR retrieved successfully');
          } catch (\Throwable $th) {
                \Log::error('Error retrieving DTR: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
          }
     }

     /** Store a newly created resource in storage.
      * @param  \Illuminate\Http\Request  $request
      * @return \Illuminate\Http\Response
      */
        public function store(Request $request)
        {
            try {
                \Log::info('Received DTR creation request');
                
                // Get base data from the request
                $data = $request->all();
                
                // Process any file uploads using our trait
                $attachments = $this->processFileUploads($request);
                if (!empty($attachments)) {
                    $data['attachments'] = $attachments;
                    \Log::info('Added ' . count($attachments) . ' attachments to DTR data');
                }
                
                $dtr = $this->dtrService->createDtr($data);
                return $this->sendResponse($dtr, 'DTR created successfully', 201);
            } catch (\InvalidArgumentException $e) {
                return $this->sendError($e->getMessage(), null, 422);
            } catch (\Throwable $th) {
                \Log::error('Error creating DTR: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
            }
        }

        /** Update the specified resource in storage.
         * @param  \Illuminate\Http\Request  $request
         * @param  int  $id
         * @return \Illuminate\Http\Response
         */
        public function update(Request $request, $id)
        {
            try {
                $dtr = $this->dtrService->updateDtr($id, $request->all());
                return $this->sendResponse($dtr, 'DTR updated successfully');
            } catch (\InvalidArgumentException $e) {
                return $this->sendError($e->getMessage(), null, 422);
            } catch (\Throwable $th) {
                \Log::error('Error updating DTR: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
            }
        }

        /** Remove the specified resource from storage.
         * @param  int  $id
         * @return \Illuminate\Http\Response
         */
        public function destroy($id)
        {
            try {
                $deleted = $this->dtrService->deleteDtr($id);
                if (!$deleted) {
                    return $this->sendError('DTR not found', null, 404);
                }
                return $this->sendResponse(null, 'DTR deleted successfully');
            } catch (\Throwable $th) {
                \Log::error('Error deleting DTR: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
            }
        }

        /**
         * Approve DTR entries
         * POST /api/v1/dtr/approval
         * @param Request $request Contains DTR approval data
         * @return \Illuminate\Http\JsonResponse Approved DTR data
         */
        public function approval(Request $request)
        {
            try {
                $dtr = $this->dtrService->approvalDtr($request->all());
                return $this->sendResponse($dtr, 'DTR approved successfully');
            } catch (\InvalidArgumentException $e) {
                return $this->sendError($e->getMessage(), null, 422);
            } catch (\Throwable $th) {
                \Log::error('Error approving DTR: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
            }
        }

        /**
         * Get DTR records for a specific employee and month
         * GET /api/v1/dtr/view_record?employee_id=123&month=2023-10
         * 
         * @param Request $request Contains query parameters for employee_id and month
         * @return \Illuminate\Http\JsonResponse List of DTR records for the specified employee and month
         */
        public function getDtrByEmployeeAndMonth(Request $request)
        {
            // echo "Retrieving DTR records for Employee ID: " . $request->input('employee_id') . " and Month: " . $request->input('month');
            try {
                $dtrRecords = $this->dtrService->getDtrByEmployeeAndMonth($request->all());
                return $this->sendResponse($dtrRecords, 'DTR records retrieved successfully');
            } catch (\InvalidArgumentException $e) {
                return $this->sendError($e->getMessage(), null, 422);
            } catch (\Throwable $th) {
                \Log::error('Error retrieving DTR records: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
            }
        }

        /**
         * Generate CSC DTR Form
         * GET /api/v1/csc/dtr?employee_id=123&month=2023-10
         * 
         * @param Request $request Contains query parameters for employee_id and month
         * @return \Illuminate\Http\JsonResponse CSC DTR form data
         */
        public function cscDtrForm(Request $request)
        {
            try {
                $formData = $this->dtrService->generateCscDtrForm($request->all());
                return $this->sendResponse($formData, 'CSC DTR form generated successfully');
            } catch (\InvalidArgumentException $e) {
                return $this->sendError($e->getMessage(), null, 422);
            } catch (\Throwable $th) {
                \Log::error('Error generating CSC DTR form: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
            }   
        }

        /**
         * Finalize DTR entries
         * POST /api/v1/finalize/dtr
         * @param Request $request Contains DTR finalization data
         * @return \Illuminate\Http\JsonResponse Finalized DTR data
         */
        public function finalizeDtr(Request $request)
        {
            try {
                $dtr = $this->dtrService->finalizeDtr($request->all());
                return $this->sendResponse($dtr, 'DTR finalized successfully');
            } catch (\InvalidArgumentException $e) {
                return $this->sendError($e->getMessage(), null, 422);
            } catch (\Throwable $th) {
                \Log::error('Error finalizing DTR: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
            }   
        }

        /**
         * Mark DTR entry as Absence
         * POST /api/v1/isAbsence/dtr
         * @param Request $request Contains DTR absence data
         * @return \Illuminate\Http\JsonResponse Updated DTR data
         */
        public function markAsAbsence(Request $request)
        {
            try {
                $dtr = $this->dtrService->markDtrAsAbsence($request->all());
                return $this->sendResponse($dtr, 'DTR marked as absence successfully');
            } catch (\InvalidArgumentException $e) {
                return $this->sendError($e->getMessage(), null, 422);
            } catch (\Throwable $th) {
                \Log::error('Error marking DTR as absence: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
            }
        }


        /**
         * Download CSC DTR Form - for dev purpose only
         * GET /api/v1/cs_download/dtr?employee_id=123&month=2023-10
         * 
         * @param Request $request Contains query parameters for employee_id and month
         * @return \Illuminate\Http\Response File download response
         */
        public function cscDtrDownload(Request $request)
        {
            try {
                $csvContent = $this->dtrService->generateCscDtrCsv($request->all());
                
                // Generate filename with employee ID and month
                $employeeIds = is_array($request->employee_id) 
                    ? $request->employee_id 
                    : json_decode($request->employee_id, true);
                $employeeId = is_array($employeeIds) ? $employeeIds[0] : $employeeIds;
                $month = $request->month;
                $filename = "DTR_{$employeeId}_{$month}.csv";
                
                // Return CSV with proper headers for download
                return response($csvContent, 200)
                    ->header('Content-Type', 'text/csv')
                    ->header('Content-Disposition', "attachment; filename=\"{$filename}\"")
                    ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
                    ->header('Pragma', 'no-cache')
                    ->header('Expires', '0');
                    
            } catch (\InvalidArgumentException $e) {
                return $this->sendError($e->getMessage(), null, 422);
            } catch (\Throwable $th) {
                \Log::error('Error downloading CSC DTR form: ' . $th->getMessage());
                return $this->sendError($th->getMessage(), null, $this->getStatusCodeFromException($th));
            }
        }
}
