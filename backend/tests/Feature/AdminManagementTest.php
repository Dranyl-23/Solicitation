<?php

namespace Tests\Feature;

use App\Enums\PaymentChannelType;
use App\Mail\OwnerSecurityChangeAlertMail;
use App\Models\AuditLog;
use App\Models\Donation;
use App\Models\PaymentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminManagementTest extends TestCase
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

    private function validPngBytes(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true) ?: '';
    }

    public function test_owner_can_manage_settings_payment_methods_expenses_and_view_audit_logs(): void
    {
        Storage::fake('public');
        $owner = $this->createOwner();
        Sanctum::actingAs($owner);

        // 1. Update Site Settings & Goal
        $this->putJson('/api/admin/settings', [
            'site_title' => 'Alfie Graduation Journey',
            'tagline' => 'Helping cover graduation fees and academic clearance.',
            'owner_display_name' => 'Alfie',
            'story_title' => 'My Final Semester Story',
            'story_body' => 'Thank you for reading my graduation story.',
            'goal_amount' => '35000.00',
            'contact_email' => 'contact@example.com',
        ])->assertOk()
            ->assertJsonPath('data.goal_amount', '35000.00');

        $this->getJson('/api/public/settings')
            ->assertOk()
            ->assertJsonPath('data.site_title', 'Alfie Graduation Journey')
            ->assertJsonPath('data.goal_amount', '35000.00');

        // 2. Payment Methods CRUD + QR upload + active filter on public API
        $qr = UploadedFile::fake()->createWithContent('gcash-qr.png', $this->validPngBytes());
        $activeMethodRes = $this->post('/api/admin/payment-methods', [
            'name' => 'GCash Personal',
            'channel_type' => PaymentChannelType::Gcash->value,
            'account_name' => 'Alfie Owner',
            'account_number' => '09171234567',
            'instructions' => 'Scan QR or send to number.',
            'qr_image' => $qr,
            'is_active' => true,
            'sort_order' => 1,
        ], ['Accept' => 'application/json'])->assertCreated();

        $activeMethodId = $activeMethodRes->json('data.id');

        $this->postJson('/api/admin/payment-methods', [
            'name' => 'Draft Maya',
            'channel_type' => PaymentChannelType::Maya->value,
            'account_name' => 'Alfie Owner',
            'account_number' => '09181234567',
            'is_active' => false,
            'sort_order' => 2,
        ])->assertCreated();

        // Public API only returns active payment methods
        $this->getJson('/api/public/payment-methods')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'GCash Personal');

        // Deleting a payment method preserves existing payment submission snapshots
        $donation = Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '500.00',
        ]);
        $submission = PaymentSubmission::query()->create([
            'donation_id' => $donation->id,
            'payment_method_id' => $activeMethodId,
            'method_name_snapshot' => 'GCash Personal',
            'method_type_snapshot' => PaymentChannelType::Gcash,
            'donor_reference_number' => 'REF-SNAP-1',
            'receipt_disk' => 'receipts',
            'receipt_path' => '2026/12/x.png',
            'receipt_mime_type' => 'image/png',
            'receipt_size_bytes' => 10,
            'receipt_original_ext' => 'png',
            'submitted_at' => now(),
        ]);

        $this->deleteJson("/api/admin/payment-methods/{$activeMethodId}")->assertOk();
        $this->assertNull($submission->fresh()->payment_method_id);
        $this->assertSame('GCash Personal', $submission->fresh()->method_name_snapshot);

        // 3. Expense Categories & Expenses CRUD + planned vs actual totals
        $categoryRes = $this->postJson('/api/admin/expense-categories', [
            'name' => 'Graduation Fees',
            'description' => 'Official school graduation fees.',
            'sort_order' => 1,
        ])->assertCreated();

        $categoryId = $categoryRes->json('data.id');

        // Marking paid without actual_amount fails validation
        $this->postJson('/api/admin/expenses', [
            'expense_category_id' => $categoryId,
            'title' => 'Toga Rental',
            'planned_amount' => '1500.00',
            'status' => 'paid',
            'is_public' => true,
        ])->assertUnprocessable();

        $this->postJson('/api/admin/expenses', [
            'expense_category_id' => $categoryId,
            'title' => 'Toga & Academic Regalia',
            'planned_amount' => '2500.00',
            'actual_amount' => '2300.50',
            'status' => 'paid',
            'incurred_at' => '2026-12-01',
            'is_public' => true,
        ])->assertCreated();

        $this->postJson('/api/admin/expenses', [
            'expense_category_id' => $categoryId,
            'title' => 'Private Internal Buffer',
            'planned_amount' => '1000.00',
            'status' => 'planned',
            'is_public' => false,
        ])->assertCreated();

        // Deleting category in use returns 409 Conflict
        $this->deleteJson("/api/admin/expense-categories/{$categoryId}")->assertStatus(409);

        // Public expenses only shows is_public = true items & accurate totals
        $this->getJson('/api/public/expenses')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('summary.planned_total', '2500.00')
            ->assertJsonPath('summary.actual_paid_total', '2300.50');

        // 4. Audit logs are populated and paginated
        $logs = $this->getJson('/api/admin/audit-logs')->assertOk();
        $this->assertGreaterThanOrEqual(5, $logs->json('meta.total'));
    }

    public function test_audits_all_receiving_payment_account_fields_and_qr_hash_and_alerts_owner_on_changes(): void
    {
        Storage::fake('public');
        Mail::fake();

        $owner = $this->createOwner();
        Sanctum::actingAs($owner);

        $qrV1Bytes = $this->validPngBytes().'qr-v1';
        $qrV2Bytes = $this->validPngBytes().'qr-v2';
        $qrV1Hash = hash('sha256', $qrV1Bytes);
        $qrV2Hash = hash('sha256', $qrV2Bytes);

        // 1. Create payment method with QR image
        $createRes = $this->post('/api/admin/payment-methods', [
            'name' => 'LandBank Savings',
            'channel_type' => PaymentChannelType::BankTransfer->value,
            'account_name' => 'Alfie Lynard Polacas',
            'account_number' => '0336518083',
            'bank_name' => 'LandBank',
            'instructions' => 'Send via InstaPay to LandBank.',
            'qr_image' => UploadedFile::fake()->createWithContent('qr-v1.png', $qrV1Bytes),
            'is_active' => true,
            'sort_order' => 1,
        ], ['Accept' => 'application/json'])->assertCreated();

        $methodId = $createRes->json('data.id');

        $createdLog = AuditLog::query()
            ->where('action', 'payment_method.created')
            ->where('auditable_id', $methodId)
            ->firstOrFail();

        $this->assertSame('Alfie Lynard Polacas', $createdLog->new_values['account_name']);
        $this->assertSame('0336518083', $createdLog->new_values['account_number']);
        $this->assertSame('LandBank', $createdLog->new_values['bank_name']);
        $this->assertSame('Send via InstaPay to LandBank.', $createdLog->new_values['instructions']);
        $this->assertSame($qrV1Hash, $createdLog->new_values['qr_image_sha256']);

        // 2. Update receiving account number, name, bank, instructions, and QR image
        $this->post("/api/admin/payment-methods/{$methodId}", [
            'name' => 'LandBank Savings',
            'channel_type' => PaymentChannelType::BankTransfer->value,
            'account_name' => 'Changed Recipient',
            'account_number' => '9999888877',
            'bank_name' => 'Other Bank',
            'instructions' => 'Send to new account instead.',
            'qr_image' => UploadedFile::fake()->createWithContent('qr-v2.png', $qrV2Bytes),
            'is_active' => true,
            'sort_order' => 1,
        ], ['Accept' => 'application/json'])->assertOk();

        $updatedLog = AuditLog::query()
            ->where('action', 'payment_method.updated')
            ->where('auditable_id', $methodId)
            ->firstOrFail();

        $this->assertSame('Alfie Lynard Polacas', $updatedLog->old_values['account_name']);
        $this->assertSame('0336518083', $updatedLog->old_values['account_number']);
        $this->assertSame('LandBank', $updatedLog->old_values['bank_name']);
        $this->assertSame('Send via InstaPay to LandBank.', $updatedLog->old_values['instructions']);
        $this->assertSame($qrV1Hash, $updatedLog->old_values['qr_image_sha256']);

        $this->assertSame('Changed Recipient', $updatedLog->new_values['account_name']);
        $this->assertSame('9999888877', $updatedLog->new_values['account_number']);
        $this->assertSame('Other Bank', $updatedLog->new_values['bank_name']);
        $this->assertSame('Send to new account instead.', $updatedLog->new_values['instructions']);
        $this->assertSame($qrV2Hash, $updatedLog->new_values['qr_image_sha256']);

        // 3. Delete payment method — full pre-deletion snapshot (including latest QR hash) recorded
        $this->deleteJson("/api/admin/payment-methods/{$methodId}")->assertOk();

        $deletedLog = AuditLog::query()
            ->where('action', 'payment_method.deleted')
            ->where('auditable_id', $methodId)
            ->firstOrFail();

        $this->assertSame('9999888877', $deletedLog->old_values['account_number']);
        $this->assertSame($qrV2Hash, $deletedLog->old_values['qr_image_sha256']);

        // Owner receives security alerts for create, update, and delete
        Mail::assertSent(OwnerSecurityChangeAlertMail::class, 3);
        Mail::assertSent(OwnerSecurityChangeAlertMail::class, function (OwnerSecurityChangeAlertMail $mail) use ($owner): bool {
            return $mail->hasTo($owner->email)
                && $mail->actionCode === 'payment_method.updated'
                && collect($mail->changes)->contains(fn (array $c): bool => $c['field'] === 'Account Number' && $c['before'] === '0336518083' && $c['after'] === '9999888877');
        });
    }

    public function test_audits_full_site_settings_snapshot_and_alerts_owner_only_on_goal_or_contact_email_change(): void
    {
        Storage::fake('public');
        Mail::fake();

        $owner = $this->createOwner();
        Sanctum::actingAs($owner);

        $portraitBytes = $this->validPngBytes().'portrait-1';
        $portraitHash = hash('sha256', $portraitBytes);

        // 1. Change goal_amount, contact_email, story, and portrait
        $this->post('/api/admin/settings', [
            'site_title' => 'My Graduation Journey',
            'tagline' => 'First tagline',
            'owner_display_name' => 'Alfie Lynard',
            'story_title' => 'My Story',
            'story_body' => 'Graduation story paragraph.',
            'goal_amount' => '45000.00',
            'contact_email' => 'hijacked@example.com',
            'portrait' => UploadedFile::fake()->createWithContent('portrait.png', $portraitBytes),
        ], ['Accept' => 'application/json'])->assertOk();

        $settingsLog = AuditLog::query()
            ->where('action', 'settings.updated')
            ->orderByDesc('id')
            ->firstOrFail();

        $this->assertSame('30000.00', $settingsLog->old_values['goal_amount']);
        $this->assertSame('45000.00', $settingsLog->new_values['goal_amount']);
        $this->assertSame('First tagline', $settingsLog->new_values['tagline']);
        $this->assertSame(hash('sha256', 'Graduation story paragraph.'), $settingsLog->new_values['story_body_sha256']);
        $this->assertSame($portraitHash, $settingsLog->new_values['portrait_sha256']);

        // Security alert goes to owner account email ($owner->email), NEVER hijacked contact_email
        Mail::assertSent(OwnerSecurityChangeAlertMail::class, 1);
        Mail::assertSent(OwnerSecurityChangeAlertMail::class, function (OwnerSecurityChangeAlertMail $mail) use ($owner): bool {
            return $mail->hasTo($owner->email)
                && ! $mail->hasTo('hijacked@example.com')
                && $mail->actionCode === 'settings.updated';
        });

        // 2. Non-sensitive copy edit (goal & contact_email unchanged) is audited without spamming alert mail
        $this->putJson('/api/admin/settings', [
            'site_title' => 'My Graduation Journey',
            'tagline' => 'Updated friendly tagline',
            'owner_display_name' => 'Alfie Lynard',
            'story_title' => 'My Story',
            'story_body' => 'Updated graduation story paragraph.',
            'goal_amount' => '45000.00',
            'contact_email' => 'hijacked@example.com',
        ])->assertOk();

        $copyLog = AuditLog::query()
            ->where('action', 'settings.updated')
            ->orderByDesc('id')
            ->firstOrFail();

        $this->assertSame('First tagline', $copyLog->old_values['tagline']);
        $this->assertSame('Updated friendly tagline', $copyLog->new_values['tagline']);
        $this->assertSame(hash('sha256', 'Graduation story paragraph.'), $copyLog->old_values['story_body_sha256']);
        $this->assertSame(hash('sha256', 'Updated graduation story paragraph.'), $copyLog->new_values['story_body_sha256']);

        Mail::assertSent(OwnerSecurityChangeAlertMail::class, 1);
    }

    public function test_category_delete_blocks_when_donations_reference_it_and_expense_delete_uses_soft_delete(): void
    {
        Storage::fake('receipts');

        $owner = $this->createOwner();
        Sanctum::actingAs($owner);

        // 1. Category with zero expenses but a linked donation MUST return 409 Conflict
        $catWithDonation = $this->postJson('/api/admin/expense-categories', [
            'name' => 'Commencement',
            'sort_order' => 1,
        ])->assertCreated()->json('data.id');

        Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '1000.00',
            'expense_category_id' => $catWithDonation,
        ]);

        $this->deleteJson("/api/admin/expense-categories/{$catWithDonation}")->assertStatus(409);

        // 2. Deleting an expense soft-deletes it, preserves DB row & proof file, and blocks deleting parent category
        $catWithExpense = $this->postJson('/api/admin/expense-categories', [
            'name' => 'Regalia',
            'sort_order' => 2,
        ])->assertCreated()->json('data.id');

        $expenseRes = $this->post('/api/admin/expenses', [
            'expense_category_id' => $catWithExpense,
            'title' => 'Toga Rental',
            'planned_amount' => '2500.00',
            'status' => 'planned',
            'is_public' => true,
            'proof' => UploadedFile::fake()->createWithContent('toga.png', $this->validPngBytes()),
        ], ['Accept' => 'application/json'])->assertCreated();

        $expenseId = $expenseRes->json('data.id');

        $this->deleteJson("/api/admin/expenses/{$expenseId}")->assertOk();

        $this->assertSoftDeleted('fundraising_expenses', ['id' => $expenseId]);
        $this->getJson('/api/public/expenses')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/admin/expenses')->assertOk()->assertJsonCount(0, 'data');
        $this->assertCount(1, Storage::disk('receipts')->allFiles());
        $this->deleteJson("/api/admin/expense-categories/{$catWithExpense}")->assertStatus(409);
    }
}
