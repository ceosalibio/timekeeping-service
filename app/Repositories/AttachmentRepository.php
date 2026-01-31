<?php

namespace App\Repositories;

use App\Models\Attachment;
use Carbon\Carbon;

class AttachmentRepository
{
    /**
     * Create a new attachment
     *
     * @param array $data Data for the new   attachment
     * @return Attachment The created attachment
     */
    public function createAttachment(array $data): Attachment
    {
        return Attachment::create($data);
    }

    /**
     * Create multiple attachments
     *
     * @param int $dtrCorrectionId ID of the DTR correction
     * @param array $attachments Array of attachment data
     * @return array Array of created attachments
     */
    public function createMultipleAttachments(array $attachments): array
    {
        $createdAttachments = [];

        foreach ($attachments as $attachment) {
            // $attachment['dtr_correction_id'] = $dtrCorrectionId;
            
            // if (!isset($attachment['attachment_date'])) {
            //     $attachment['attachment_date'] = Carbon::now();
            // }

            $createdAttachments[] = $this->createAttachment($attachment);
        }

        return $createdAttachments;
    }

    /**
     * Get all attachments for a specific model type and ID
     *
     * @param string $modelType Type of the model (dtr, overtime, etc)
     * @param int $modelId ID of the model
     * @return array Array of attachments
     */
    public function getAttachmentsForTypeAndId(string $modelType, int $modelId): array
    {
        return Attachment::where('model_type', $modelType)
                        ->where('model_id', $modelId)
                        ->get()
                        ->toArray();
    }

    /**
     * Delete an attachment by ID
     *
     * @param int $attachmentId ID of the attachment to delete
     * @return bool True if deleted successfully, false otherwise
     */
    public function deleteAttachment(int $attachmentId): bool
    {
        $attachment = Attachment::find($attachmentId);
        
        if (!$attachment) {
            return false;
        }
        
        return $attachment->delete();
    }
    
    /**
     * Delete all attachments for a specific model type and ID
     *
     * @param string $modelType Type of the model (dtr, overtime, etc)
     * @param int $modelId ID of the model
     * @return bool True if deleted successfully, false otherwise
     */
    public function deleteAttachmentsForTypeAndId(string $modelType, int $modelId): bool
    {
        return Attachment::where('model_type', $modelType)
                        ->where('model_id', $modelId)
                        ->delete();
    }
}