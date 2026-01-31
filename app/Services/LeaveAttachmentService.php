<?php

namespace App\Services;

use App\Models\Leave;
use App\Repositories\LeaveRepository;
use App\Services\AttachmentService;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon;

class LeaveAttachmentService
{
    protected LeaveRepository $leaveRepository;
    protected AttachmentService $attachmentService;
    protected AuditTrailService $auditTrailService;

    public function __construct(
        LeaveRepository $leaveRepository,
        AttachmentService $attachmentService,
        AuditTrailService $auditTrailService
    ) {
        $this->leaveRepository = $leaveRepository;
        $this->attachmentService = $attachmentService;
        $this->auditTrailService = $auditTrailService;
    }

    /**
     * Process attachments for Leave
     * 
     * @param Leave $leave The leave record
     * @param array $attachments Array of attachments
     * @param string $uploadedBy User who uploaded the files
     * @return array Processed attachments
     */
    public function processAttachments(Leave $leave, array $attachments, string $uploadedBy): array
    {
        return $this->attachmentService->processAttachments($leave, $attachments, $uploadedBy, 'leave_attachments');
    }
}