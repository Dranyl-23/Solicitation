<?php

namespace Tests\Feature;

use App\Enums\ExpenseStatus;
use App\Enums\PaymentChannelType;
use App\Models\AuditLog;
use App\Models\Donation;
use App\Models\ExpenseCategory;
use App\Models\FundraisingExpense;
use App\Models\PaymentMethod;
use App\Models\PaymentSubmission;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CloudStorageIntegrationTest extends TestCase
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

    private function validPngBytes(string $salt = ''): string
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true) ?: '';

        return $png.$salt;
    }

    public function test_private_cloud_receipts_and_expense_proofs_redirect_to_short_lived_signed_urls_with_auth(): void
    {
        Storage::fake('receipts');
        Storage::fake('r2_private');
        Mail::fake();

        config([
            'filesystems.receipts_disk' => 'r2_private',
            'filesystems.receipts_use_signed_urls' => true,
            'filesystems.receipts_signed_url_ttl' => 300,
            'app.url' => 'https://solicitation.example.com',
            'app.frontend_url' => 'https://solicitation.example.com',
        ]);

        /** @var FilesystemAdapter $r2Private */
        $r2Private = Storage::disk('r2_private');
        $r2Private->buildTemporaryUrlsUsing(function (string $path, \DateTimeInterface $expiration, array $options): string {
            $query = http_build_query([
                'expires' => $expiration->getTimestamp(),
                'disposition' => $options['ResponseContentDisposition'] ?? '',
                'type' => $options['ResponseContentType'] ?? '',
            ]);

            return "https://r2-private.example.test/{$path}?{$query}";
        });

        $owner = $this->createOwner();
        $gcash = PaymentMethod::query()->create([
            'name' => 'GCash',
            'channel_type' => PaymentChannelType::Gcash,
            'account_name' => 'Owner',
            'account_number' => '09171234567',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // 1. Donor submits receipt -> stored on r2_private (zero files on local receipts disk)
        $this->post('/api/public/donations', [
            'submitted_amount' => '1000.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => 'R2-SIGNED-1001',
            'receipt' => UploadedFile::fake()->createWithContent('proof.png', $this->validPngBytes('r2-receipt')),
        ], ['Accept' => 'application/json'])->assertCreated();

        $donation = Donation::query()->with('latestSubmission')->firstOrFail();
        $submission = $donation->latestSubmission;
        $this->assertNotNull($submission);
        $this->assertSame('r2_private', $submission->receipt_disk);
        $this->assertEmpty(Storage::disk('receipts')->allFiles());
        $r2Private->assertExists($submission->receipt_path);

        // 2. Unauthenticated visitor STILL receives 401 on private receipt endpoint
        $this->getJson("/api/admin/donations/{$donation->id}/receipt")->assertUnauthorized();

        // 3. Authenticated owner receives 302 redirect to short-lived R2 signed URL (inline & download)
        Sanctum::actingAs($owner);

        $inlineRes = $this->get("/api/admin/donations/{$donation->id}/receipt");
        $inlineRes->assertStatus(302)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        $inlineLocation = (string) $inlineRes->headers->get('Location');
        $this->assertStringStartsWith('https://r2-private.example.test/', $inlineLocation);
        $this->assertStringContainsString('disposition=inline', $inlineLocation);
        $this->assertStringContainsString('type=image%2Fpng', $inlineLocation);

        $downloadRes = $this->get("/api/admin/donations/{$donation->id}/receipt?download=1");
        $downloadRes->assertStatus(302);
        $this->assertStringContainsString('disposition=attachment', (string) $downloadRes->headers->get('Location'));

        // 4. Public expense proof on r2_private also redirects to signed URL only when proof_is_public is enabled
        $category = ExpenseCategory::query()->create([
            'name' => 'Yearbook',
            'slug' => 'yearbook',
            'sort_order' => 1,
        ]);

        $expenseRes = $this->post('/api/admin/expenses', [
            'expense_category_id' => $category->id,
            'title' => 'Yearbook Contract',
            'planned_amount' => '15000.00',
            'status' => ExpenseStatus::Planned->value,
            'is_public' => true,
            'proof_is_public' => true,
            'proof' => UploadedFile::fake()->createWithContent('contract.png', $this->validPngBytes('r2-proof')),
        ], ['Accept' => 'application/json'])->assertCreated();

        $expenseId = $expenseRes->json('data.id');
        $publicProofRes = $this->get("/api/public/expenses/{$expenseId}/proof");
        $publicProofRes->assertStatus(302);
        $this->assertStringStartsWith('https://r2-private.example.test/expenses/', (string) $publicProofRes->headers->get('Location'));
    }

    public function test_public_media_disk_stores_portraits_and_qrs_on_r2_public_and_returns_cdn_urls(): void
    {
        Storage::fake('public');
        Storage::fake('r2_public', ['url' => 'https://media.example.test']);
        Mail::fake();

        config([
            'filesystems.public_media_disk' => 'r2_public',
        ]);

        $owner = $this->createOwner();
        Sanctum::actingAs($owner);

        // 1. Portrait uploaded to r2_public
        $this->post('/api/admin/settings', [
            'site_title' => 'My Graduation Journey',
            'goal_amount' => '40000.00',
            'portrait' => UploadedFile::fake()->createWithContent('portrait.png', $this->validPngBytes('cdn-portrait')),
        ], ['Accept' => 'application/json'])
            ->assertOk();

        $settingsRes = $this->getJson('/api/public/settings')->assertOk();
        $portraitUrl = (string) $settingsRes->json('data.portrait_url');
        $this->assertStringStartsWith('https://media.example.test/portraits/', $portraitUrl);
        $this->assertEmpty(Storage::disk('public')->allFiles());
        $this->assertCount(1, Storage::disk('r2_public')->allFiles());

        // 2. Payment QR uploaded to r2_public
        $this->post('/api/admin/payment-methods', [
            'name' => 'GCash',
            'channel_type' => PaymentChannelType::Gcash->value,
            'account_name' => 'Owner',
            'account_number' => '09171234567',
            'qr_image' => UploadedFile::fake()->createWithContent('gcash-qr.png', $this->validPngBytes('cdn-qr')),
            'is_active' => true,
            'sort_order' => 1,
        ], ['Accept' => 'application/json'])->assertCreated();

        $methodsRes = $this->getJson('/api/public/payment-methods')->assertOk();
        $qrUrl = (string) $methodsRes->json('data.0.qr_image_url');
        $this->assertStringStartsWith('https://media.example.test/payment-qr/', $qrUrl);
        $this->assertEmpty(Storage::disk('public')->allFiles());
        $this->assertCount(2, Storage::disk('r2_public')->allFiles());
    }

    public function test_migrate_media_to_cloud_command_supports_dry_run_execute_checksum_verification_and_delete_local(): void
    {
        config([
            'filesystems.disks.r2_private.driver' => 'local',
            'filesystems.disks.r2_public.driver' => 'local',
        ]);

        Storage::fake('receipts');
        Storage::fake('public');
        Storage::fake('r2_private');
        Storage::fake('r2_public');

        $receiptBytes = $this->validPngBytes('local-receipt');
        $proofBytes = $this->validPngBytes('local-proof');
        $portraitBytes = $this->validPngBytes('local-portrait');
        $qrBytes = $this->validPngBytes('local-qr');

        Storage::disk('receipts')->put('2026/12/r1.png', $receiptBytes);
        Storage::disk('receipts')->put('expenses/2026/12/e1.png', $proofBytes);
        Storage::disk('public')->put('portraits/p1.png', $portraitBytes);
        Storage::disk('public')->put('payment-qr/q1.png', $qrBytes);

        $settings = SiteSetting::current();
        $settings->update(['portrait_path' => 'portraits/p1.png']);

        $method = PaymentMethod::query()->create([
            'name' => 'GCash',
            'channel_type' => PaymentChannelType::Gcash,
            'account_name' => 'Owner',
            'account_number' => '09171234567',
            'qr_image_path' => 'payment-qr/q1.png',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $donation = Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '500.00',
        ]);

        $submission = PaymentSubmission::query()->create([
            'donation_id' => $donation->id,
            'payment_method_id' => $method->id,
            'method_name_snapshot' => 'GCash',
            'method_type_snapshot' => PaymentChannelType::Gcash,
            'donor_reference_number' => 'MIGRATE-001',
            'receipt_disk' => 'receipts',
            'receipt_path' => '2026/12/r1.png',
            'receipt_mime_type' => 'image/png',
            'receipt_size_bytes' => strlen($receiptBytes),
            'receipt_original_ext' => 'png',
            'receipt_sha256' => hash('sha256', $receiptBytes),
            'submitted_at' => now(),
        ]);

        $category = ExpenseCategory::query()->create([
            'name' => 'Regalia',
            'slug' => 'regalia',
            'sort_order' => 1,
        ]);

        $expense = FundraisingExpense::query()->create([
            'expense_category_id' => $category->id,
            'title' => 'Archived Toga Proof',
            'planned_amount' => '2500.00',
            'status' => ExpenseStatus::Planned,
            'is_public' => true,
            'proof_disk' => 'receipts',
            'proof_path' => 'expenses/2026/12/e1.png',
            'proof_mime_type' => 'image/png',
            'proof_size_bytes' => strlen($proofBytes),
            'proof_original_ext' => 'png',
            'proof_is_public' => false,
        ]);
        // Soft-delete expense to confirm archived financial proofs are STILL migrated safely
        $expense->delete();

        // 1. Dry-run MUST NOT upload files or modify DB pointers
        $this->artisan('app:migrate-media-to-cloud')->assertSuccessful();
        $this->assertEmpty(Storage::disk('r2_private')->allFiles());
        $this->assertEmpty(Storage::disk('r2_public')->allFiles());
        $this->assertSame('receipts', $submission->fresh()->receipt_disk);
        $this->assertSame('receipts', FundraisingExpense::withTrashed()->findOrFail($expense->id)->proof_disk);

        // 2. Execute WITHOUT --delete-local copies all 4 files, verifies SHA-256, updates DB, keeps local copies
        $this->artisan('app:migrate-media-to-cloud', ['--execute' => true])->assertSuccessful();

        $this->assertSame(hash('sha256', $receiptBytes), hash('sha256', (string) Storage::disk('r2_private')->get('2026/12/r1.png')));
        $this->assertSame(hash('sha256', $proofBytes), hash('sha256', (string) Storage::disk('r2_private')->get('expenses/2026/12/e1.png')));
        $this->assertSame(hash('sha256', $portraitBytes), hash('sha256', (string) Storage::disk('r2_public')->get('portraits/p1.png')));
        $this->assertSame(hash('sha256', $qrBytes), hash('sha256', (string) Storage::disk('r2_public')->get('payment-qr/q1.png')));

        $this->assertSame('r2_private', $submission->fresh()->receipt_disk);
        $this->assertSame('r2_private', FundraisingExpense::withTrashed()->findOrFail($expense->id)->proof_disk);
        $this->assertTrue(Storage::disk('receipts')->exists('2026/12/r1.png'));
        $this->assertTrue(Storage::disk('public')->exists('portraits/p1.png'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'storage.migrated_to_cloud']);

        // 3. Re-running with --execute --delete-local cleanly cleans up remaining public local copies without failing
        $this->artisan('app:migrate-media-to-cloud', [
            '--execute' => true,
            '--delete-local' => true,
        ])->assertSuccessful();

        $this->assertFalse(Storage::disk('public')->exists('portraits/p1.png'));
        $this->assertFalse(Storage::disk('public')->exists('payment-qr/q1.png'));
        $this->assertTrue(Storage::disk('r2_public')->exists('portraits/p1.png'));
        $this->assertSame(2, AuditLog::query()->where('action', 'storage.migrated_to_cloud')->count());
    }

    public function test_migrate_media_command_fails_safely_when_s3_credentials_are_missing(): void
    {
        config([
            'filesystems.disks.r2_private.driver' => 's3',
            'filesystems.disks.r2_private.key' => '',
            'filesystems.disks.r2_private.secret' => '',
            'filesystems.disks.r2_private.bucket' => '',
            'filesystems.disks.r2_private.endpoint' => '',
        ]);

        $this->artisan('app:migrate-media-to-cloud')
            ->assertExitCode(2);
    }
}
