<?php

namespace App\Mail;

use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\SiteSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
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
            DonationStatus::Verified => 'Contribution Confirmed — Thank You',
            DonationStatus::Rejected => 'Submission Could Not Be Verified',
            DonationStatus::Refunded => 'Contribution Refund Recorded',
            default => 'Contribution Status Update',
        };

        $settings = SiteSetting::currentForRead();
        $replyTo = [];
        if (is_string($settings->contact_email) && filter_var(trim($settings->contact_email), FILTER_VALIDATE_EMAIL)) {
            $replyTo[] = new Address(
                trim($settings->contact_email),
                $settings->owner_display_name ?: $settings->site_title ?: 'My Graduation Journey',
            );
        }

        return new Envelope(
            subject: "{$label} — {$this->donation->reference_code}",
            replyTo: $replyTo,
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
