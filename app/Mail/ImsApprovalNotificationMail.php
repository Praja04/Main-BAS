<?php

namespace App\Mail;

use App\Models\IMS\ImsDocumentRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ImsApprovalNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public ImsDocumentRequest $docRequest,
        public string $targetRole,
        public string $title,
        public string $notificationMessage,
        public string $detailUrl
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[IMS Document Control] ' . $this->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ims-approval-notification',
        );
    }
}
