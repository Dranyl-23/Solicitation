<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Enums\PaymentChannelType;
use App\Mail\DonorStatusUpdatedMail;
use App\Models\Donation;
use App\Models\PaymentMethod;
use App\Models\PaymentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminVerificationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createOwner(): User
    {
        return User::query()->create([
            'name' => 'Site Owner',
            'email' => 'owner@example.com',
            'password' => Hash::make('StrongPass#2026'),
            'is_owner' => true,
        ]);
    }

    private function createProcessingDonation(
        string $amount = '1000.00',
        string $refNumber = 'GCASH-10001',
        ?string $donorName = 'Juan Dela Cruz',
        ?string $donorEmail = 'juan@example.com',
        bool $consent = true,
        bool $anonymous = false,
    ): Donation {
        $method = PaymentMethod::query()->firstOrCreate(
            ['name' => 'GCash'],
            [
                'channel_type' => PaymentChannelType::Gcash,
                'account_name' => 'Owner',
                'account_number' => '09170000001',
                'is_active' => true,
            ]
        );

        $donation = Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => $amount,
            'currency' => 'PHP',
            'status' => DonationStatus::Processing,
            'donor_name' => $donorName,
            'donor_email' => $donorEmail,
            'donor_message' => 'Private donor note',
            'is_anonymous' => $anonymous,
            'public_display_consent' => $consent,
        ]);

        Storage::disk('receipts')->put('2026/12/sample-receipt.png', 'png-binary-placeholder');

        PaymentSubmission::query()->create([
            'donation_id' => $donation->id,
            'payment_method_id' => $method->id,
            'method_name_snapshot' => $method->name,
            'method_type_snapshot' => $method->channel_type,
            'donor_reference_number' => $refNumber,
            'receipt_disk' => 'receipts',
            'receipt_path' => '2026/12/sample-receipt.png',
            'receipt_mime_type' => 'image/png',
            'receipt_size_bytes' => 22,
            'receipt_original_ext' => 'png',
            'submitted_at' => now(),
        ]);

        return $donation;
    }

    public function test_verify_once_prevents_double_counting_and_controls_supporters_wall(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $owner = $this->createOwner();
        $consented = $this->createProcessingDonation('1200.00', 'GCASH-AAA', 'Consented Supporter', 'c@example.com', true, false);
        $privateDonor = $this->createProcessingDonation('800.00', 'GCASH-BBB', 'Private Supporter', 'p@example.com', false, false);

        // Unauthenticated receipt access must be rejected
        $this->get("/api/admin/donations/{$consented->id}/receipt")->assertUnauthorized();

        Sanctum::actingAs($owner);

        // Owner can stream private receipt with nosniff & private cache headers
        $stream = $this->get("/api/admin/donations/{$consented->id}/receipt");
        $stream->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Verify consented donor
        $this->patchJson("/api/admin/donations/{$consented->id}/verify", [])
            ->assertOk()
            ->assertJsonPath('data.status', 'verified')
            ->assertJsonPath('data.verified_amount', '1200.00');

        // Repeated verification MUST return 409 Conflict and NOT double-count
        $this->patchJson("/api/admin/donations/{$consented->id}/verify", [])
            ->assertStatus(409);

        // Verify non-consented donor
        $this->patchJson("/api/admin/donations/{$privateDonor->id}/verify", [])
            ->assertOk();

        // Public total = 2000.00 across 2 verified contributions
        $this->getJson('/api/public/progress')
            ->assertOk()
            ->assertJsonPath('data.total_raised', '2000.00')
            ->assertJsonPath('data.verified_count', 2);

        // Supporters wall shows ONLY consented donor and leaks ZERO private fields
        $supporters = $this->getJson('/api/public/supporters')->assertOk();
        $supporters->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.display_name', 'Consented Supporter')
            ->assertJsonPath('data.0.verified_amount', '1200.00')
            ->assertJsonMissingPath('data.0.donor_email')
            ->assertJsonMissingPath('data.0.donor_message')
            ->assertJsonMissingPath('data.0.donor_reference_number')
            ->assertJsonMissingPath('data.0.receipt_path');

        Mail::assertSent(DonorStatusUpdatedMail::class, 2);
        $this->assertDatabaseHas('audit_logs', ['action' => 'donation.verified']);
    }

    public function test_reconciliation_requires_note_and_refund_separates_gross_and_net_totals(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $owner = $this->createOwner();
        $donation = $this->createProcessingDonation('1000.00', 'GCASH-MISMATCH');

        Sanctum::actingAs($owner);

        // Reconciling different amount without note fails validation
        $this->patchJson("/api/admin/donations/{$donation->id}/verify", [
            'verified_amount' => '750.00',
        ])->assertUnprocessable();

        // With note, reconciliation succeeds and counts 750.00
        $this->patchJson("/api/admin/donations/{$donation->id}/verify", [
            'verified_amount' => '750.00',
            'owner_notes' => 'GCash statement confirmed PHP 750.00 received.',
        ])->assertOk()
            ->assertJsonPath('data.verified_amount', '750.00');

        $this->assertDatabaseHas('audit_logs', ['action' => 'donation.verified_reconciled']);

        // Refund verified donation with mandatory reason
        $this->patchJson("/api/admin/donations/{$donation->id}/refund", [
            'refund_reason' => 'Returned in full at donor request due to duplicate transfer.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'refunded');

        // Public net total returns to 0.00, while admin dashboard separates gross vs refunded vs net
        $this->getJson('/api/public/progress')
            ->assertOk()
            ->assertJsonPath('data.total_raised', '0.00')
            ->assertJsonPath('data.verified_count', 0);

        $this->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.summary.verified_net_raised', '0.00')
            ->assertJsonPath('data.summary.verified_gross_total', '750.00')
            ->assertJsonPath('data.summary.refunded_total', '750.00')
            ->assertJsonPath('data.summary.refunded_count', 1);

        $this->assertDatabaseHas('audit_logs', ['action' => 'donation.refunded']);
    }

    public function test_rejection_requires_reason_blocks_subsequent_verify_and_flags_duplicate_references(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $owner = $this->createOwner();
        $first = $this->createProcessingDonation('500.00', 'DUP-REF-999');
        $second = $this->createProcessingDonation('500.00', 'DUP-REF-999');

        Sanctum::actingAs($owner);

        $this->getJson("/api/admin/donations/{$second->id}")
            ->assertOk()
            ->assertJsonPath('data.has_duplicate_reference', true);

        $this->patchJson("/api/admin/donations/{$second->id}/reject", [])
            ->assertUnprocessable();

        $this->patchJson("/api/admin/donations/{$second->id}/reject", [
            'rejection_reason' => 'Duplicate reference number already submitted.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        // Rejected donation cannot be verified later and cannot be deleted
        $this->patchJson("/api/admin/donations/{$second->id}/verify", [])
            ->assertStatus(409);

        $this->deleteJson("/api/admin/donations/{$first->id}")
            ->assertStatus(405);
    }
}
