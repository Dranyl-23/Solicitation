<?php

namespace Tests\Feature;

use App\Enums\PaymentChannelType;
use App\Models\Donation;
use App\Models\PaymentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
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
}
