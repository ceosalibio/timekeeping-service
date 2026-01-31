<?php

namespace App\Services;

use App\Repositories\AttachmentRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class BaseService
{
    /**
     * Process attachments for any model
     *
     * @param int $modelId The ID of the model
     * @param array $attachments Array of attachments
     * @param string $uploadedBy Who uploaded the files
     * @param string $modelType Type of the model (e.g., 'dtr', 'leave', 'overtime')
     * @param AttachmentRepository $attachmentRepository Repository for saving attachments
     * @return array Array of processed attachments
     */
    public function processModelAttachments(
        int $modelId,
        array $attachments,
        string $uploadedBy,
        string $modelType,
        AttachmentRepository $attachmentRepository
    ): array {
        $processedAttachments = [];
        $disk = Storage::disk('public');
        $storagePath = "{$modelType}_attachments";

        if (!$disk->exists($storagePath)) {
            $disk->makeDirectory($storagePath);
        }

        foreach ($attachments as $attachment) {
            // Process UploadedFile directly
            if ($attachment instanceof UploadedFile && $attachment->isValid()) {
                $originalName = $attachment->getClientOriginalName();
                $extension = $attachment->getClientOriginalExtension();
                $filename = pathinfo($originalName, PATHINFO_FILENAME) . '_' . time() . '.' . $extension;
                $path = $attachment->storeAs($storagePath, $filename, 'public');
                
                $processedAttachments[] = $attachmentRepository->createAttachment([
                    'model_type' => $modelType,
                    'model_id' => $modelId,
                    'attachment' => $path,
                    'attachment_filename' => $originalName,
                    'attachment_date' => Carbon::now(),
                    'attachment_uploaded_by' => $uploadedBy,
                ]);
                
                Log::info("Stored file at: {$path}");
            }
            // Process array with UploadedFile
            elseif (is_array($attachment) && isset($attachment['attachment'])) {
                if ($attachment['attachment'] instanceof UploadedFile && $attachment['attachment']->isValid()) {
                    $file = $attachment['attachment'];
                    $originalName = $attachment['attachment_filename'] ?? $file->getClientOriginalName();
                    $extension = $file->getClientOriginalExtension();
                    $filename = pathinfo($originalName, PATHINFO_FILENAME) . '_' . time() . '.' . $extension;
                    $path = $file->storeAs($storagePath, $filename, 'public');
                    
                    $processedAttachments[] = $attachmentRepository->createAttachment([
                        'model_type' => $modelType,
                        'model_id' => $modelId,
                        'attachment' => $path,
                        'attachment_filename' => $originalName,
                        'attachment_date' => Carbon::now(),
                        'attachment_uploaded_by' => $uploadedBy,
                    ]);
                    
                    Log::info("Stored file from array at: {$path}");
                }
                // Handle base64 encoded files
                elseif (is_string($attachment['attachment']) && 
                       strpos($attachment['attachment'], 'base64,') !== false) {
                    // Extract and decode base64 data
                    $base64Data = explode('base64,', $attachment['attachment'], 2);
                    if (count($base64Data) == 2) {
                        $fileData = base64_decode($base64Data[1]);
                        $originalName = $attachment['attachment_filename'] ?? ('file_' . time() . '.pdf');
                        $extension = pathinfo($originalName, PATHINFO_EXTENSION) ?: 'pdf';
                        $filename = pathinfo($originalName, PATHINFO_FILENAME) . '_' . time() . '.' . $extension;
                        $path = "{$storagePath}/{$filename}";
                        
                        if ($disk->put($path, $fileData)) {
                            $processedAttachments[] = $attachmentRepository->createAttachment([
                                'model_type' => $modelType,
                                'model_id' => $modelId,
                                'attachment' => $path,
                                'attachment_filename' => $originalName,
                                'attachment_date' => Carbon::now(),
                                'attachment_uploaded_by' => $uploadedBy,
                            ]);
                            
                            Log::info("Stored base64 file at: {$path}");
                        }
                    }
                }
            }
            // Handle filename only (reference to existing file)
            elseif (is_array($attachment) && 
                   isset($attachment['attachment_filename']) && 
                   !empty($attachment['attachment_filename'])) {
                
                $processedAttachments[] = $attachmentRepository->createAttachment([
                    'model_type' => $modelType,
                    'model_id' => $modelId,
                    'attachment' => null,
                    'attachment_filename' => $attachment['attachment_filename'],
                    'attachment_date' => Carbon::now(),
                    'attachment_uploaded_by' => $uploadedBy,
                ]);
                
                Log::info("Created reference to file: {$attachment['attachment_filename']}");
            }
        }

        return $processedAttachments;
    }
}