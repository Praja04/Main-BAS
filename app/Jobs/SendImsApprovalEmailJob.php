<?php

namespace App\Jobs;

use App\Mail\ImsApprovalNotificationMail;
use App\Models\IMS\ImsDocumentRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendImsApprovalEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public int $timeout = 60;

    public function __construct(
        public int $userId,
        public int $documentRequestId,
        public string $targetRole,
        public string $title,
        public string $notificationMessage
    ) {
        $this->onQueue('emails');
    }

    public function handle(): void
    {
        $user = User::find($this->userId);
        $docRequest = ImsDocumentRequest::find($this->documentRequestId);

        if (!$user || !$docRequest) {
            return;
        }

        $email = trim((string) ($user->email ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return;
        }

        $detailUrl = route('ims.document-control.show', $docRequest);

        Mail::to($email)->send(new ImsApprovalNotificationMail(
            $user,
            $docRequest,
            $this->targetRole,
            $this->title,
            $this->notificationMessage,
            $detailUrl
        ));
    }

    public function failed(Throwable $exception): void
    {
        Log::error('SendImsApprovalEmailJob gagal mengirim email notifikasi IMS.', [
            'user_id' => $this->userId,
            'document_request_id' => $this->documentRequestId,
            'error' => $exception->getMessage(),
        ]);
    }
}
