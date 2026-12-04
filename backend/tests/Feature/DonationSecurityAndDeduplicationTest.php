<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Enums\ExpenseStatus;
use App\Enums\PaymentChannelType;
use App\Models\Donation;
use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use App\Models\PaymentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DonationSecurityAndDeduplicationTest extends TestCase
{
    use RefreshDatabase;

    private function uniqueValidPng(string $salt): string
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true) ?: '';

        return $png.$salt;
    }

    private function createOwner(): User
    {
        return User::query()->create([
            'name' => 'Site Owner',
            'email' => 'owner@example.com',
            'password' => Hash::make('StrongPass#2026'),
            'is_owner' => true,
        ]);
    }

    private function createMethod(string $name, PaymentChannelType $type): PaymentMethod
    {
        return PaymentMethod::query()->create([
            'name' => $name,
            'channel_type' => $type,
            'account_name' => 'Owner Name',
            'account_number' => $type === PaymentChannelType::BankTransfer ? '0336518083' : '09170000001',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_blocks_duplicate_reference_variations_and_reused_receipt_files_without_disk_bloat(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $gcash = $this->createMethod('GCash', PaymentChannelType::Gcash);
        $maya = $this->createMethod('Maya', PaymentChannelType::Maya);
        $firstReceiptBytes = $this->uniqueValidPng('receipt-one');

        // 1. Initial valid submission succeeds
        $this->post('/api/public/donations', [
            'submitted_amount' => '1000.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => 'GCASH-9012-3456',
            'receipt' => UploadedFile::fake()->createWithContent('r1.png', $firstReceiptBytes),
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->assertDatabaseCount('donations', 1);
        $this->assertCount(1, Storage::disk('receipts')->allFiles());

        // 2. Same reference number with different casing/spaces/hyphens + brand new receipt MUST be blocked
        $this->post('/api/public/donations', [
            'submitted_amount' => '1000.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => '  gcash 90123456 ',
            'receipt' => UploadedFile::fake()->createWithContent('r2.png', $this->uniqueValidPng('receipt-two')),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['donor_reference_number']);

        // 3. Reusing the exact same receipt file with a fake reference number on ANOTHER channel MUST be blocked
        $this->post('/api/public/donations', [
            'submitted_amount' => '1000.00',
            'payment_method_id' => $maya->id,
            'donor_reference_number' => 'MAYA-BRAND-NEW-999',
            'receipt' => UploadedFile::fake()->createWithContent('reused.png', $firstReceiptBytes),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['receipt']);

        // Still only 1 donation and 1 stored receipt file (zero disk bloat from blocked duplicates)
        $this->assertDatabaseCount('donations', 1);
        $this->assertCount(1, Storage::disk('receipts')->allFiles());
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.duplicate_submission_blocked']);

        // Blocked duplicate audit log hashes visitor IP instead of storing raw IP / user agent
        $blockedAudit = DB::table('audit_logs')
            ->where('action', 'security.duplicate_submission_blocked')
            ->first();
        $this->assertNotNull($blockedAudit);
        $this->assertNull($blockedAudit->ip_address);
        $this->assertNull($blockedAudit->user_agent);
        $decodedValues = json_decode((string) $blockedAudit->new_values, true);
        $this->assertIsString($decodedValues['submitter_ip_hash'] ?? null);
        $this->assertSame(64, strlen((string) $decodedValues['submitter_ip_hash']));
    }

    public function test_blocks_resubmission_of_already_verified_receipt_but_allows_correction_after_rejection(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $owner = $this->createOwner();
        $gcash = $this->createMethod('GCash', PaymentChannelType::Gcash);
        $verifiedBytes = $this->uniqueValidPng('verified-receipt');
        $rejectedBytes = $this->uniqueValidPng('rejected-receipt');

        // Submit and verify first donation
        $this->post('/api/public/donations', [
            'submitted_amount' => '1500.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => 'VER-778899',
            'receipt' => UploadedFile::fake()->createWithContent('v1.png', $verifiedBytes),
        ], ['Accept' => 'application/json'])->assertCreated();

        $verifiedDonation = Donation::query()->firstOrFail();

        Sanctum::actingAs($owner);
        $this->patchJson("/api/admin/donations/{$verifiedDonation->id}/verify", [])->assertOk();

        // Resubmitting verified reference OR verified receipt MUST still be blocked
        $this->post('/api/public/donations', [
            'submitted_amount' => '1500.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => 'ver 778899',
            'receipt' => UploadedFile::fake()->createWithContent('v2.png', $this->uniqueValidPng('new-file')),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['donor_reference_number']);

        // Submit second donation from a second donor IP, then reject it (e.g., typo in amount)
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->post('/api/public/donations', [
            'submitted_amount' => '500.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => 'RETRY-445566',
            'receipt' => UploadedFile::fake()->createWithContent('retry1.png', $rejectedBytes),
        ], ['Accept' => 'application/json'])->assertCreated();

        $rejectedDonation = Donation::query()->orderByDesc('id')->firstOrFail();
        $this->patchJson("/api/admin/donations/{$rejectedDonation->id}/reject", [
            'rejection_reason' => 'Wrong amount entered; please re-submit.',
        ])->assertOk();

        // Now legitimate donor CAN resubmit with the corrected amount & same ref/receipt
        $resubmit = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->post('/api/public/donations', [
            'submitted_amount' => '550.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => 'RETRY-445566',
            'receipt' => UploadedFile::fake()->createWithContent('retry2.png', $rejectedBytes),
        ], ['Accept' => 'application/json'])->assertCreated();

        $resubmitted = Donation::query()
            ->where('reference_code', $resubmit->json('data.reference_code'))
            ->firstOrFail();

        // Admin queue and detail endpoints flag the sibling rejected record for transparent review
        $this->getJson('/api/admin/donations')
            ->assertOk()
            ->assertJsonPath('data.0.id', $resubmitted->id)
            ->assertJsonPath('data.0.has_duplicate_reference', true)
            ->assertJsonPath('data.0.has_duplicate_receipt', true);

        $this->getJson("/api/admin/donations/{$resubmitted->id}")
            ->assertOk()
            ->assertJsonPath('data.has_duplicate_reference', true)
            ->assertJsonPath('data.has_duplicate_receipt', true)
            ->assertJsonPath('data.duplicate_reference_codes.0', "{$rejectedDonation->reference_code} (rejected)");
    }

    public function test_verification_blocks_double_approving_legacy_duplicate_reference_or_receipt_hash(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $owner = $this->createOwner();
        $gcash = $this->createMethod('GCash', PaymentChannelType::Gcash);
        $sharedSha = hash('sha256', 'identical-legacy-receipt');

        $d1 = Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '800.00',
            'currency' => 'PHP',
            'status' => DonationStatus::Processing,
        ]);
        PaymentSubmission::query()->create([
            'donation_id' => $d1->id,
            'payment_method_id' => $gcash->id,
            'method_name_snapshot' => 'GCash',
            'method_type_snapshot' => PaymentChannelType::Gcash,
            'donor_reference_number' => 'LEGACY-1122',
            'receipt_disk' => 'receipts',
            'receipt_path' => '2026/12/a.png',
            'receipt_mime_type' => 'image/png',
            'receipt_size_bytes' => 100,
            'receipt_original_ext' => 'png',
            'receipt_sha256' => $sharedSha,
            'submitted_at' => now(),
        ]);

        // Legacy duplicate with different spacing and same receipt hash
        $d2 = Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '800.00',
            'currency' => 'PHP',
            'status' => DonationStatus::Processing,
        ]);
        PaymentSubmission::query()->create([
            'donation_id' => $d2->id,
            'payment_method_id' => $gcash->id,
            'method_name_snapshot' => 'GCash',
            'method_type_snapshot' => PaymentChannelType::Gcash,
            'donor_reference_number' => 'legacy 1122',
            'receipt_disk' => 'receipts',
            'receipt_path' => '2026/12/b.png',
            'receipt_mime_type' => 'image/png',
            'receipt_size_bytes' => 100,
            'receipt_original_ext' => 'png',
            'receipt_sha256' => $sharedSha,
            'submitted_at' => now(),
        ]);

        Sanctum::actingAs($owner);

        // First verification succeeds
        $this->patchJson("/api/admin/donations/{$d1->id}/verify", [])->assertOk();

        // Second verification MUST be rejected with 409 Conflict to prevent double-counting
        $this->patchJson("/api/admin/donations/{$d2->id}/verify", [])->assertStatus(409);

        $this->getJson('/api/public/progress')
            ->assertOk()
            ->assertJsonPath('data.total_raised', '800.00')
            ->assertJsonPath('data.verified_count', 1);
    }

    public function test_rejects_punctuation_only_references_scripted_pdfs_and_applies_security_headers_and_rate_limits(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $gcash = $this->createMethod('GCash', PaymentChannelType::Gcash);

        // Baseline HTTP security headers present on public API responses
        $this->getJson('/api/public/progress')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Punctuation-only reference rejected
        $this->post('/api/public/donations', [
            'submitted_amount' => '250.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => '---',
            'receipt' => UploadedFile::fake()->createWithContent('ok.png', $this->uniqueValidPng('punc')),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['donor_reference_number']);

        // PDF with embedded JavaScript / OpenAction rejected
        $scriptedPdf = "%PDF-1.4\n1 0 obj << /Type /Catalog /OpenAction << /S /JavaScript /JS (app.alert(1)) >> >> endobj\n%%EOF";
        $this->post('/api/public/donations', [
            'submitted_amount' => '250.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => 'PDF-JS-001',
            'receipt' => UploadedFile::fake()->createWithContent('bad.pdf', $scriptedPdf),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['receipt']);

        // Rate limit triggers 429 on 4th submission within 1 minute from same IP
        $this->post('/api/public/donations', [
            'submitted_amount' => '100.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => 'RATE-LIMIT-1',
            'receipt' => UploadedFile::fake()->createWithContent('rl1.png', $this->uniqueValidPng('rl1')),
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->post('/api/public/donations', [
            'submitted_amount' => '100.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => 'RATE-LIMIT-2',
            'receipt' => UploadedFile::fake()->createWithContent('rl2.png', $this->uniqueValidPng('rl2')),
        ], ['Accept' => 'application/json'])->assertStatus(429);
    }

    public function test_password_change_revokes_other_active_database_sessions(): void
    {
        config(['session.driver' => 'database']);

        $owner = $this->createOwner();

        DB::table('sessions')->insert([
            'id' => 'stolen-other-session-id',
            'user_id' => $owner->id,
            'ip_address' => '198.51.100.20',
            'user_agent' => 'OtherBrowser/1.0',
            'payload' => base64_encode('{}'),
            'last_activity' => time(),
        ]);

        $this->actingAs($owner, 'web');

        $this->withHeader('Origin', 'http://localhost:5173')
            ->patchJson('/api/auth/password', [
                'current_password' => 'StrongPass#2026',
                'password' => 'RotatedSecret#2027',
                'password_confirmation' => 'RotatedSecret#2027',
            ])->assertOk();

        $this->assertDatabaseMissing('sessions', [
            'id' => 'stolen-other-session-id',
        ]);
    }

    public function test_accepts_legitimate_binary_files_with_incidental_short_tokens_while_blocking_real_polyglots(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $owner = $this->createOwner();
        $gcash = $this->createMethod('GCash', PaymentChannelType::Gcash);
        $category = ExpenseCategory::query()->create([
            'name' => 'Yearbook',
            'slug' => 'yearbook',
            'sort_order' => 1,
        ]);

        // 1. Valid image whose binary stream incidentally contains 0x3C 0x3F 0x3D ("<?=") followed by non-ASCII bytes
        $incidentalBinaryImage = $this->uniqueValidPng("\x80\xDC\x9B<?=\xE1\xDC\x18\x63\x96");

        Sanctum::actingAs($owner);
        $this->post('/api/admin/expenses', [
            'expense_category_id' => $category->id,
            'title' => 'Yearbook Publication Fee',
            'planned_amount' => '15000.00',
            'status' => ExpenseStatus::Planned->value,
            'is_public' => true,
            'proof' => UploadedFile::fake()->createWithContent('le-coeur-contract.png', $incidentalBinaryImage),
        ], ['Accept' => 'application/json'])->assertCreated();

        // Also accepted on public donation receipt submission
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.44'])->post('/api/public/donations', [
            'submitted_amount' => '1000.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => 'BINARY-OK-1001',
            'receipt' => UploadedFile::fake()->createWithContent('photo.png', $this->uniqueValidPng("\x79<?=\xE1\xDC\x18")),
        ], ['Accept' => 'application/json'])->assertCreated();

        // 2. Valid PDF whose binary stream incidentally contains lowercase "/js" followed by binary bytes
        $cleanPdfWithBinaryStream = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\nstream\n\x80/js\xE1\xDC\x18/JS\x9F\x88\nendstream\n%%EOF\n";
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.45'])->post('/api/public/donations', [
            'submitted_amount' => '1200.00',
            'payment_method_id' => $gcash->id,
            'donor_reference_number' => 'PDF-BINARY-OK-1002',
            'receipt' => UploadedFile::fake()->createWithContent('bank-receipt.pdf', $cleanPdfWithBinaryStream),
        ], ['Accept' => 'application/json'])->assertCreated();

        // 3. Genuine polyglots MUST still be blocked with 422
        $polyglotPayloads = [
            'php_open_tag' => $this->uniqueValidPng('<?php system($_GET["c"]); ?>'),
            'php_short_echo_closed' => $this->uniqueValidPng('<?= $_GET["c"] ?>'),
            'php_short_echo_eof' => $this->uniqueValidPng('<?= phpinfo();'),
            'script_tag' => $this->uniqueValidPng('<script>alert(1)</script>'),
            'html_doc' => $this->uniqueValidPng('<!DOCTYPE html><html><body>x</body></html>'),
        ];

        foreach ($polyglotPayloads as $label => $bytes) {
            $this->post('/api/admin/expenses', [
                'expense_category_id' => $category->id,
                'title' => "Rejected {$label}",
                'planned_amount' => '500.00',
                'status' => ExpenseStatus::Planned->value,
                'proof' => UploadedFile::fake()->createWithContent("{$label}.png", $bytes),
            ], ['Accept' => 'application/json'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['proof']);
        }

        // 4. PDF with indirect /JS object reference MUST still be blocked
        $indirectJsPdf = "%PDF-1.4\n1 0 obj << /S /JS 5 0 R >> endobj\n%%EOF";
        $this->post('/api/admin/expenses', [
            'expense_category_id' => $category->id,
            'title' => 'Rejected PDF JS Ref',
            'planned_amount' => '500.00',
            'status' => ExpenseStatus::Planned->value,
            'proof' => UploadedFile::fake()->createWithContent('bad-ref.pdf', $indirectJsPdf),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['proof']);
    }

    public function test_junk_posts_from_multiple_attacker_ips_do_not_lock_out_legitimate_donors(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $gcash = $this->createMethod('GCash', PaymentChannelType::Gcash);

        // Simulate 11 distinct attacker IPs firing 3 empty POSTs each (33 total > former 30/hr global bucket)
        for ($ipIdx = 1; $ipIdx <= 11; $ipIdx++) {
            $attackerIp = "198.51.100.{$ipIdx}";
            for ($attempt = 1; $attempt <= 3; $attempt++) {
                $this->withServerVariables(['REMOTE_ADDR' => $attackerIp])
                    ->post('/api/public/donations', [], ['Accept' => 'application/json'])
                    ->assertUnprocessable();
            }
        }

        // Per-IP limit MUST still block a 4th request from an abusive IP
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.1'])
            ->post('/api/public/donations', [], ['Accept' => 'application/json'])
            ->assertStatus(429);

        // A genuine donor from a separate IP MUST NOT be locked out with 429
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.55'])
            ->post('/api/public/donations', [
                'submitted_amount' => '750.00',
                'payment_method_id' => $gcash->id,
                'donor_reference_number' => 'REAL-DONOR-AFTER-JUNK-01',
                'receipt' => UploadedFile::fake()->createWithContent('real.png', $this->uniqueValidPng('real-donor')),
            ], ['Accept' => 'application/json'])
            ->assertCreated();
    }
}
