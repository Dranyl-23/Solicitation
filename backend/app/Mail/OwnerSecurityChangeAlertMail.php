<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OwnerSecurityChangeAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{field: string, before: string, after: string}>  $changes
     */
    public function __construct(
        public readonly string $eventTitle,
        public readonly string $actionCode,
        public readonly string $targetLabel,
        public readonly array $changes,
        public readonly string $actorEmail,
        public readonly ?string $ipAddress = null,
        public readonly ?string $userAgent = null,
        public readonly string $adminPath = '/admin/audit-logs',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[Security Alert] {$this->eventTitle}: {$this->targetLabel}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.owner-security-change-alert-html',
            text: 'emails.owner-security-change-alert',
        );
    }
}
