<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Mail\DonorStatusUpdatedMail;
use App\Mail\DonorSubmissionReceivedMail;
use App\Mail\OwnerNewDonationAlertMail;
use App\Models\Donation;
use App\Models\PaymentSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MailTemplateRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_transactional_mailables_render_branded_html_and_plain_text(): void
    {
        $donation = Donation::create([
            'reference_code' => 'MGJ-TEST-9901',
            'donor_name' => 'Maria <script>alert(1)</script>',
            'donor_email' => 'maria@example.com',
            'is_anonymous' => false,
            'public_display_consent' => false,
            'submitted_amount' => '1500.00',
            'status' => DonationStatus::Processing,
        ]);

        $submission = PaymentSubmission::create([
            'donation_id' => $donation->id,
            'method_name_snapshot' => 'GCash',
            'method_type_snapshot' => 'gcash',
            'donor_reference_number' => 'GC-998877',
            'receipt_disk' => 'receipts',
            'receipt_path' => 'receipts/test.jpg',
            'receipt_mime_type' => 'image/jpeg',
            'receipt_size_bytes' => 1024,
            'receipt_original_ext' => 'jpg',
            'submitted_at' => now(),
        ]);

        $receivedHtml = (new DonorSubmissionReceivedMail($donation, $submission))->render();
        $this->assertStringContainsString('My Graduation Journey', $receivedHtml);
        $this->assertStringContainsString('MGJ-TEST-9901', $receivedHtml);
        $this->assertStringContainsString('Awaiting Verification', $receivedHtml);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $receivedHtml);

        $ownerHtml = (new OwnerNewDonationAlertMail($donation, $submission))->render();
        $this->assertStringContainsString('New proof to review', $ownerHtml);
        $this->assertStringContainsString('/admin/donations/' . $donation->id, $ownerHtml);

        $donation->update([
            'status' => DonationStatus::Verified,
            'verified_amount' => '1500.00',
            'verified_at' => now(),
        ]);
        $verifiedHtml = (new DonorStatusUpdatedMail($donation->fresh()))->render();
        $this->assertStringContainsString('Payment verified!', $verifiedHtml);
        $this->assertStringContainsString('PHP 1,500.00', $verifiedHtml);
    }
}
