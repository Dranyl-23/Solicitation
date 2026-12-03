<?php

namespace App\Mail;

use App\Enums\DonationStatus;
use App\Models\Donation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DonorStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Donation $donation,
    ) {}

    public function envelope(): Envelope
    {
        $label = match ($this->donation->status) {
            DonationStatus::Verified => 'Payment Verified — Thank You',
            DonationStatus::Rejected => 'Donation Submission Could Not Be Verified',
            DonationStatus::Refunded => 'Donation Refund Recorded',
            default => 'Donation Status Update',
        };

        return new Envelope(
            subject: "{$label} ({$this->donation->reference_code})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.donor-status-updated-html',
            text: 'emails.donor-status-updated',
        );
    }
}
