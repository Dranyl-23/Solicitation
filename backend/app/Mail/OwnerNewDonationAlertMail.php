<?php

namespace App\Mail;

use App\Models\Donation;
use App\Models\PaymentSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OwnerNewDonationAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Donation $donation,
        public readonly PaymentSubmission $submission,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[My Graduation Journey] New Donation Proof Awaiting Verification ({$this->donation->reference_code})",
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.owner-new-donation-alert',
        );
    }
}
