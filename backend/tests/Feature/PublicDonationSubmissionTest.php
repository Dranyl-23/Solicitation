<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Enums\PaymentChannelType;
use App\Mail\DonorSubmissionReceivedMail;
use App\Mail\OwnerNewDonationAlertMail;
use App\Models\Donation;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicDonationSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function validPngBytes(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true) ?: '';
    }

    private function validPdfBytes(): string
    {
        return "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n";
    }

    private function createActiveGcashMethod(): PaymentMethod
    {
        return PaymentMethod::query()->create([
            'name' => 'GCash',
            'channel_type' => PaymentChannelType::Gcash,
            'account_name' => 'Owner Name',
            'account_number' => '09170000001',
            'instructions' => 'Send via GCash and keep screenshot.',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_visitor_can_submit_valid_png_receipt_without_account_and_it_does_not_count_as_verified(): void
    {
        Storage::fake('receipts');
        Storage::fake('public');
        Mail::fake();

        User::query()->create([
            'name' => 'Site Owner',
            'email' => 'owner@example.com',
            'password' => Hash::make('StrongPass#2026'),
            'is_owner' => true,
        ]);

        $method = $this->createActiveGcashMethod();
        $receipt = UploadedFile::fake()->createWithContent('gcash-proof.png', $this->validPngBytes());

        // Attempt to tamper with status & verified_amount from public payload
        $response = $this->post('/api/public/donations', [
            'submitted_amount' => '1500.50',
            'payment_method_id' => $method->id,
            'donor_reference_number' => 'GCASH-99887766',
            'receipt' => $receipt,
            'donor_name' => 'Maria Santos',
            'donor_email' => 'maria@example.com',
            'donor_message' => 'Congratulations on graduating!',
            'is_anonymous' => false,
            'public_display_consent' => true,
            'status' => 'verified',
            'verified_amount' => '99999.00',
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'processing')
            ->assertJsonPath('data.status_label', 'Awaiting Verification')
            ->assertJsonPath('data.submitted_amount', '1500.50')
            ->assertJsonPath('data.payment_method_name', 'GCash')
            ->assertJsonMissingPath('data.receipt_path')
            ->assertJsonMissingPath('data.donor_email');

        $donation = Donation::query()->with('latestSubmission')->firstOrFail();
        $this->assertSame(DonationStatus::Processing, $donation->status);
        $this->assertNull($donation->verified_amount);
        $this->assertTrue($donation->public_display_consent);

        // Receipt must live on private receipts disk, NEVER on public disk, with randomized UUID name
        $submission = $donation->latestSubmission;
        $this->assertNotNull($submission);
        $this->assertSame('receipts', $submission->receipt_disk);
        $this->assertStringNotContainsString('gcash-proof', $submission->receipt_path);
        /** @var FilesystemAdapter $receiptsDisk */
        $receiptsDisk = Storage::disk('receipts');
        $receiptsDisk->assertExists($submission->receipt_path);
        $this->assertEmpty(Storage::disk('public')->allFiles());

        // Public progress MUST still be 0.00
        $this->getJson('/api/public/progress')
            ->assertOk()
            ->assertJsonPath('data.total_raised', '0.00')
            ->assertJsonPath('data.verified_count', 0);

        // Both owner alert and optional donor confirmation emails sent
        Mail::assertSent(OwnerNewDonationAlertMail::class, fn ($m) => $m->hasTo('owner@example.com'));
        Mail::assertSent(DonorSubmissionReceivedMail::class, fn ($m) => $m->hasTo('maria@example.com'));
    }

    public function test_visitor_can_submit_valid_pdf_receipt_anonymously_and_consent_is_forced_off(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $method = $this->createActiveGcashMethod();
        $pdf = UploadedFile::fake()->createWithContent('bank-transfer.pdf', $this->validPdfBytes());

        $this->post('/api/public/donations', [
            'submitted_amount' => '2500.00',
            'payment_method_id' => $method->id,
            'donor_reference_number' => 'BANK-11223344',
            'receipt' => $pdf,
            'donor_name' => 'Should Be Hidden',
            'is_anonymous' => true,
            'public_display_consent' => true,
        ], ['Accept' => 'application/json'])->assertCreated();

        $donation = Donation::query()->firstOrFail();
        $this->assertTrue($donation->is_anonymous);
        $this->assertFalse($donation->public_display_consent);
    }

    public function test_rejects_disguised_php_executable_and_oversized_files(): void
    {
        Storage::fake('receipts');
        $method = $this->createActiveGcashMethod();

        $malicious = UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["c"]); ?>');

        $this->post('/api/public/donations', [
            'submitted_amount' => '500.00',
            'payment_method_id' => $method->id,
            'donor_reference_number' => 'REF-BAD-FILE',
            'receipt' => $malicious,
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $oversized = UploadedFile::fake()->create('huge.pdf', 6000, 'application/pdf');

        $this->post('/api/public/donations', [
            'submitted_amount' => '500.00',
            'payment_method_id' => $method->id,
            'donor_reference_number' => 'REF-TOO-BIG',
            'receipt' => $oversized,
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->assertDatabaseCount('donations', 0);
        $this->assertEmpty(Storage::disk('receipts')->allFiles());
    }

    public function test_rejects_honeypot_bot_submission_and_inactive_payment_method(): void
    {
        Storage::fake('receipts');
        $active = $this->createActiveGcashMethod();
        $inactive = PaymentMethod::query()->create([
            'name' => 'Inactive Bank',
            'channel_type' => PaymentChannelType::BankTransfer,
            'account_name' => 'Owner',
            'account_number' => '1234567890',
            'is_active' => false,
        ]);

        // Bot fills hidden honeypot field
        $this->post('/api/public/donations', [
            'website' => 'https://spam.example',
            'submitted_amount' => '500.00',
            'payment_method_id' => $active->id,
            'donor_reference_number' => 'BOT-12345',
            'receipt' => UploadedFile::fake()->createWithContent('p.png', $this->validPngBytes()),
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        // Inactive payment method rejected
        $this->post('/api/public/donations', [
            'submitted_amount' => '500.00',
            'payment_method_id' => $inactive->id,
            'donor_reference_number' => 'INACTIVE-123',
            'receipt' => UploadedFile::fake()->createWithContent('p.png', $this->validPngBytes()),
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->assertDatabaseCount('donations', 0);
    }

    public function test_accepts_valid_transaction_date_and_rejects_future_transaction_date(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $method = $this->createActiveGcashMethod();

        // Future date rejected
        $this->post('/api/public/donations', [
            'submitted_amount' => '500.00',
            'payment_method_id' => $method->id,
            'donor_reference_number' => 'FUTURE-DATE-1',
            'transaction_date' => now()->addDays(2)->toDateString(),
            'receipt' => UploadedFile::fake()->createWithContent('p.png', $this->validPngBytes()),
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        // Valid transfer date persisted and returned in confirmation
        $validDate = now()->subDay()->toDateString();
        $this->post('/api/public/donations', [
            'submitted_amount' => '750.00',
            'payment_method_id' => $method->id,
            'donor_reference_number' => 'VALID-DATE-2',
            'transaction_date' => $validDate,
            'receipt' => UploadedFile::fake()->createWithContent('p2.png', $this->validPngBytes()),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.transaction_date', $validDate);

        $donation = Donation::query()->with('latestSubmission')->firstOrFail();
        $this->assertSame($validDate, $donation->latestSubmission?->transaction_date?->toDateString());
    }

    public function test_accepts_manila_today_transaction_date_between_0000_and_0759_pht_when_utc_is_previous_day(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        config(['app.timezone' => 'UTC', 'app.display_timezone' => 'Asia/Manila']);

        // 2026-12-04 18:30:00 UTC === 2026-12-05 02:30:00 Asia/Manila (PHT)
        Carbon::setTestNow(Carbon::create(2026, 12, 4, 18, 30, 0, 'UTC'));

        try {
            $this->assertSame('2026-12-04', now('UTC')->toDateString());
            $this->assertSame('2026-12-05', now('Asia/Manila')->toDateString());

            $method = $this->createActiveGcashMethod();

            // Pre-filled Manila date (2026-12-05) MUST be accepted even though UTC is still 2026-12-04
            $this->post('/api/public/donations', [
                'submitted_amount' => '500.00',
                'payment_method_id' => $method->id,
                'donor_reference_number' => 'PHT-EARLY-MORNING-01',
                'transaction_date' => '2026-12-05',
                'receipt' => UploadedFile::fake()->createWithContent('pht-ok.png', $this->validPngBytes().'pht-ok'),
            ], ['Accept' => 'application/json'])
                ->assertCreated()
                ->assertJsonPath('data.transaction_date', '2026-12-05');

            // One day ahead of Manila today (2026-12-06) MUST still be rejected as a future date
            $this->post('/api/public/donations', [
                'submitted_amount' => '500.00',
                'payment_method_id' => $method->id,
                'donor_reference_number' => 'PHT-TOMORROW-02',
                'transaction_date' => '2026-12-06',
                'receipt' => UploadedFile::fake()->createWithContent('pht-future.png', $this->validPngBytes().'pht-future'),
            ], ['Accept' => 'application/json'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['transaction_date'])
                ->assertJsonPath('errors.transaction_date.0', 'Transaction date cannot be in the future.');
        } finally {
            Carbon::setTestNow();
        }
    }
}
