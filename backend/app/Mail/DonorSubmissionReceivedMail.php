<?php

namespace App\Mail;

use App\Models\Donation;
use App\Models\PaymentSubmission;
use App\Models\SiteSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DonorSubmissionReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Donation $donation,
        public readonly PaymentSubmission $submission,
    ) {}

    public function envelope(): Envelope
    {
        $settings = SiteSetting::currentForRead();
        $replyTo = [];
        if (is_string($settings->contact_email) && filter_var(trim($settings->contact_email), FILTER_VALIDATE_EMAIL)) {
            $replyTo[] = new Address(
                trim($settings->contact_email),
                $settings->owner_display_name ?: $settings->site_title ?: 'My Graduation Journey',
            );
        }

        return new Envelope(
            subject: "Payment Proof Received — {$this->donation->reference_code} (My Graduation Journey)",
            replyTo: $replyTo,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.donor-submission-received-html',
            text: 'emails.donor-submission-received',
        );
    }
}
