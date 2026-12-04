<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Mail\DonorStatusUpdatedMail;
use App\Mail\DonorSubmissionReceivedMail;
use App\Mail\OwnerNewDonationAlertMail;
use App\Mail\OwnerSecurityChangeAlertMail;
use App\Models\Donation;
use App\Models\PaymentSubmission;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MailTemplateRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_transactional_mailables_render_branded_html_and_plain_text(): void
    {
        SiteSetting::current()->update([
            'owner_display_name' => 'Alfie Lynard',
            'contact_email' => 'owner@lynard-dev.website',
        ]);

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

        $receivedMail = new DonorSubmissionReceivedMail($donation, $submission);
        $receivedEnvelope = $receivedMail->envelope();
        $this->assertCount(1, $receivedEnvelope->replyTo);
        $this->assertSame('owner@lynard-dev.website', $receivedEnvelope->replyTo[0]->address);

        $receivedHtml = $receivedMail->render();
        $this->assertStringContainsString('My Graduation Journey', $receivedHtml);
        $this->assertStringContainsString('MGJ-TEST-9901', $receivedHtml);
        $this->assertStringContainsString('Awaiting Verification', $receivedHtml);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $receivedHtml);
        $this->assertStringNotContainsString('font-size:1px', $receivedHtml);
        $this->assertStringNotContainsString('<img', $receivedHtml);

        $ownerMail = new OwnerNewDonationAlertMail($donation, $submission);
        $this->assertCount(1, $ownerMail->envelope()->replyTo);
        $ownerHtml = $ownerMail->render();
        $this->assertStringContainsString('New entry ready for manual review', $ownerHtml);
        $this->assertStringContainsString('/admin/donations/' . $donation->id, $ownerHtml);

        $donation->update([
            'status' => DonationStatus::Verified,
            'verified_amount' => '1500.00',
            'verified_at' => now(),
        ]);
        $statusMail = new DonorStatusUpdatedMail($donation->fresh());
        $this->assertCount(1, $statusMail->envelope()->replyTo);
        $verifiedHtml = $statusMail->render();
        $this->assertStringContainsString('your contribution is confirmed', $verifiedHtml);
        $this->assertStringContainsString('PHP 1,500.00', $verifiedHtml);

        $securityMail = new OwnerSecurityChangeAlertMail(
            eventTitle: 'Receiving payment method updated',
            actionCode: 'payment_method.updated',
            targetLabel: 'GCash <script>alert(1)</script>',
            changes: [
                ['field' => 'Account Number', 'before' => '09171234567', 'after' => '09990001111'],
            ],
            actorEmail: 'owner@lynard-dev.website',
            ipAddress: '203.0.113.99',
            adminPath: '/admin/payment-methods',
        );
        $securityHtml = $securityMail->render();
        $this->assertStringContainsString('Receiving payment method updated', $securityHtml);
        $this->assertStringContainsString('09171234567', $securityHtml);
        $this->assertStringContainsString('09990001111', $securityHtml);
        $this->assertStringContainsString('203.0.113.99', $securityHtml);
        $this->assertStringContainsString('/admin/payment-methods', $securityHtml);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $securityHtml);
        $this->assertStringNotContainsString('<img', $securityHtml);
    }
}
