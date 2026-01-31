<?php

namespace App\Services;

use App\Repositories\AttachmentRepository;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AttachmentService
{
    protected AttachmentRepository $attachmentRepository;

    public function __construct(AttachmentRepository $attachmentRepository)
    {
        $this->attachmentRepository = $attachmentRepository;
    }

    public function processAttachments(int $id, array $attachments, string $uploadedBy, string $modelType): array
{
    $aa = json_encode($attachments);
    \Log::info("Processing attachments for model type: {$modelType}, model ID: {$id}, attachments: {$aa}");
    $processedAttachments = [];
    $disk = Storage::disk('public');
    $storagePath = "{$modelType}_attachments";

    if (!$disk->exists($storagePath)) {
        $disk->makeDirectory($storagePath);
    }

    foreach ($attachments as $attachment) {
        \Log::info("Processing attachment: " . json_encode($attachment));

        // Skip empty or null attachments
        if (empty($attachment)) {
            \Log::warning("Skipping empty attachment");
            continue;
        }
        
        // Handle UploadedFile instance
        if ($attachment instanceof UploadedFile) {
            // Validate file exists and is valid
            if (!$attachment->isValid()) {
                \Log::error("Invalid uploaded file: " . $attachment->getErrorMessage());
                continue;
            }
            
            // Log detailed file information for debugging
            \Log::info("Processing valid UploadedFile: " . 
                "name=" . $attachment->getClientOriginalName() . 
                ", size=" . $attachment->getSize() . 
                ", mime=" . $attachment->getMimeType());
            // Generate safe filename
            $originalName = $attachment->getClientOriginalName();
            $extension = $attachment->getClientOriginalExtension();
            $filename = pathinfo($originalName, PATHINFO_FILENAME) . '_' . time() . '.' . $extension;

            // ✅ This stores the file into storage/app/public/{modelType}_attachments
            $path = $attachment->storeAs($storagePath, $filename, 'public');

            \Log::info("File stored at: " . $disk->path($path));

            // Save data to DB
            $processedAttachments[] = $this->attachmentRepository->createAttachment([
                'model_type' => $modelType,
                'model_id' => $id,
                'attachment' => $path,
                'attachment_filename' => $originalName,
                'attachment_date' => Carbon::now(),
                'attachment_uploaded_by' => $uploadedBy,
            ]);
        }
        // Handle array with attachment_filename and attachment object
        elseif (is_array($attachment) || is_object($attachment)) {
            $attachmentData = is_object($attachment) ? (array)$attachment : $attachment;
            
            // Log what we got for debugging
            \Log::info("Processing attachment data: " . json_encode($attachmentData));
            
            // Check if the attachment key contains a file
            if (isset($attachmentData['attachment']) && $attachmentData['attachment'] instanceof UploadedFile) {
                $file = $attachmentData['attachment'];
                
                if (!$file->isValid()) {
                    \Log::error("Invalid file in attachment array: " . $file->getErrorMessage());
                    continue;
                }
                
                // Get original name and filename from the file
                $originalName = isset($attachmentData['attachment_filename']) ? 
                    $attachmentData['attachment_filename'] : 
                    $file->getClientOriginalName();
                
                $extension = $file->getClientOriginalExtension();
                $filename = pathinfo($originalName, PATHINFO_FILENAME) . '_' . time() . '.' . $extension;
                $path = $file->storeAs($storagePath, $filename, 'public');
                
                \Log::info("File from array stored at: " . $disk->path($path));
                
                // Save to DB
                $processedAttachments[] = $this->attachmentRepository->createAttachment([
                    'model_type' => $modelType,
                    'model_id' => $id,
                    'attachment' => $path,
                    'attachment_filename' => $originalName,
                    'attachment_date' => Carbon::now(),
                    'attachment_uploaded_by' => $uploadedBy,
                ]);
                
                continue;
            }
            
            // Check if we have a filename but no file data - this might be a reference to an existing file
            if (isset($attachmentData['attachment_filename']) && (empty($attachmentData['attachment']) || 
                (is_array($attachmentData['attachment']) && empty($attachmentData['attachment'])))) {
                
                \Log::info("Found attachment with filename but no file data: " . $attachmentData['attachment_filename']);
                
                // For now, just save the reference without actual file data
                // You might want to modify this logic based on your requirements
                $processedAttachments[] = $this->attachmentRepository->createAttachment([
                    'model_type' => $modelType,
                    'model_id' => $id,
                    'attachment' => null, // No actual file path
                    'attachment_filename' => $attachmentData['attachment_filename'],
                    'attachment_date' => Carbon::now(),
                    'attachment_uploaded_by' => $uploadedBy,
                ]);
                
                \Log::info("Saved reference to attachment without file data");
                continue;
            }
        }
        else {
            \Log::warning("Skipping unsupported attachment type: " . gettype($attachment));
        }
    }

    return $processedAttachments;
}


    /**
     * Get all attachments for a model by type and ID
     *
     * @param string $modelType Type of the model (dtr, overtime, etc)
     * @param int $modelId ID of the model
     * @return array
     */
    public function getAttachmentsFor(string $modelType, int $modelId): array
    {
        return $this->attachmentRepository->getAttachmentsForTypeAndId($modelType, $modelId);
    }

    /**
     * Delete attachments by ID
     *
     * @param int $attachmentId
     * @return bool
     */
    public function deleteAttachment(int $attachmentId): bool
    {
        return $this->attachmentRepository->deleteAttachment($attachmentId);
    }
    
    /**
     * Delete all attachments for a model
     *
     * @param string $modelType Type of the model (dtr, overtime, etc)
     * @param int $modelId ID of the model
     * @return bool
     */
    public function deleteAttachmentsFor(string $modelType, int $modelId): bool
    {
        return $this->attachmentRepository->deleteAttachmentsForTypeAndId($modelType, $modelId);
    }
}