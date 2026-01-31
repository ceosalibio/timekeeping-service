<?php

namespace App\Traits;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

trait FileUploadTrait
{
    /**
     * Process file uploads from request
     *
     * This method handles various file upload formats:
     * - Direct files: request->file('fieldName')
     * - Array of files: request->file('fieldName.0'), request->file('fieldName.1')...
     * - Nested files: request->file('fieldName.0.file')
     *
     * @param \Illuminate\Http\Request $request The request object
     * @param string $fieldName The name of the field containing uploads (default: 'attachments')
     * @return array Array of processed attachments
     */
    protected function processFileUploads($request, string $fieldName = 'attachments'): array
    {
        $processedFiles = [];
        $allFiles = $request->allFiles();
        
        try {
            // Case 1: Direct file upload - fieldName is a single file
            if ($request->hasFile($fieldName)) {
                $file = $request->file($fieldName);
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $processedFiles[] = [
                        'attachment' => $file,
                        'attachment_filename' => $file->getClientOriginalName()
                    ];
                    Log::info("Processed direct file upload: {$file->getClientOriginalName()}");
                }
            }
            
            // Case 2: Array of files - fieldName.0, fieldName.1, etc.
            $index = 0;
            while ($request->hasFile("$fieldName.$index")) {
                $file = $request->file("$fieldName.$index");
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $processedFiles[] = [
                        'attachment' => $file,
                        'attachment_filename' => $file->getClientOriginalName()
                    ];
                    Log::info("Processed indexed file upload: {$file->getClientOriginalName()}");
                }
                $index++;
            }
            
            // Case 3: Nested array format - fieldName[0][attachment]
            $index = 0;
            while ($request->hasFile("$fieldName.$index.attachment")) {
                $file = $request->file("$fieldName.$index.attachment");
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $filename = $request->input("$fieldName.$index.attachment_filename", $file->getClientOriginalName());
                    $processedFiles[] = [
                        'attachment' => $file,
                        'attachment_filename' => $filename
                    ];
                    Log::info("Processed nested file upload: $filename");
                }
                $index++;
            }
            
            // Case 4: Handle files in request->all() data (JSON data with files)
            $allData = $request->all();
            if (empty($processedFiles) && isset($allData[$fieldName]) && is_array($allData[$fieldName])) {
                foreach ($allData[$fieldName] as $attachment) {
                    if (is_array($attachment) && 
                        isset($attachment['attachment_filename']) && 
                        !empty($attachment['attachment_filename'])) {
                        
                        // Keep this attachment data for reference
                        $processedFiles[] = $attachment;
                        Log::info("Using reference attachment: {$attachment['attachment_filename']}");
                    }
                }
            }
            
        } catch (\Exception $e) {
            Log::error("Error processing file uploads: {$e->getMessage()}");
        }
        
        return $processedFiles;
    }
}