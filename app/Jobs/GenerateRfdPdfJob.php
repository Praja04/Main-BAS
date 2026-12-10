<?php

namespace App\Jobs;

use App\Models\IMS\ImsDocumentRequest;
use App\Services\IMS\DocumentControlService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateRfdPdfJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(public int $documentRequestId)
    {
        $this->onQueue('default');
    }

    public function handle(DocumentControlService $service): void
    {
        $docRequest = ImsDocumentRequest::find($this->documentRequestId);
        if (!$docRequest) {
            return;
        }

        $service->generateAndStoreRfdPdf($docRequest);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('GenerateRfdPdfJob gagal membuat file PDF RFD.', [
            'document_request_id' => $this->documentRequestId,
            'error' => $exception->getMessage(),
        ]);
    }
}
