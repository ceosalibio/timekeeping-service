<?php

namespace App\Services;

use App\Models\Overtime;
use App\Repositories\OvertimeRepository;
use App\Services\AttachmentService;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon;

class OvertimeService
{
    protected OvertimeRepository $overtimeRepository;
    protected AttachmentService $attachmentService;
    protected AuditTrailService $auditTrailService;

    public function __construct(
        OvertimeRepository $overtimeRepository,
        AttachmentService $attachmentService,
        AuditTrailService $auditTrailService
    ) {
        $this->overtimeRepository = $overtimeRepository;
        $this->attachmentService = $attachmentService;
        $this->auditTrailService = $auditTrailService;
    }

    /**
     * Process attachments for Overtime
     * 
     * @param Overtime $overtime The overtime record
     * @param array $attachments Array of attachments
     * @param string $uploadedBy User who uploaded the files
     * @return array Processed attachments
     */
    public function processAttachments(Overtime $overtime, array $attachments, string $uploadedBy): array
    {
        return $this->attachmentService->processAttachments($overtime, $attachments, $uploadedBy, 'overtime_attachments');
    }
}