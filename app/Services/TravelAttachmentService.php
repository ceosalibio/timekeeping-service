<?php

namespace App\Services;

use App\Models\TravelOrder;
use App\Repositories\TravelOrderRepository;
use App\Services\AttachmentService;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class TravelAttachmentService
{
    protected TravelOrderRepository $travelOrderRepository;
    protected AttachmentService $attachmentService;
    protected AuditTrailService $auditTrailService;

    public function __construct(
        TravelOrderRepository $travelOrderRepository,
        AttachmentService $attachmentService,
        AuditTrailService $auditTrailService
    ) {
        $this->travelOrderRepository = $travelOrderRepository;
        $this->attachmentService = $attachmentService;
        $this->auditTrailService = $auditTrailService;
    }

    /**
     * Process attachments for Travel Order
     * 
     * @param TravelOrder $travelOrder The travel order record
     * @param array $attachments Array of attachments
     * @param string $uploadedBy User who uploaded the files
     * @return array Processed attachments
     */
    public function processAttachments(TravelOrder $travelOrder, array $attachments, string $uploadedBy): array
    {
        return $this->attachmentService->processAttachments($travelOrder, $attachments, $uploadedBy, 'travel_attachments');
    }
}