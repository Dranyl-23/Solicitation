<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Enums\ExpenseStatus;
use App\Enums\PaymentChannelType;
use App\Mail\DonorStatusUpdatedMail;
use App\Mail\DonorSubmissionReceivedMail;
use App\Mail\OwnerNewDonationAlertMail;
use App\Models\Donation;
use App\Models\ExpenseCategory;
use App\Models\FundraisingExpense;
use App\Models\PaymentMethod;
use App\Models\PaymentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DonationCategoryTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function validPngBytes(string $variant = 'a'): string
    {
        $base = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true) ?: '';

        // Append a harmless trailing byte marker per variant so distinct test uploads have unique SHA-256 hashes.
        return $variant === 'a' ? $base : $base.$variant;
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

    private function createGcashMethod(): PaymentMethod
    {
        return PaymentMethod::query()->create([
            'name' => 'GCash',
            'channel_type' => PaymentChannelType::Gcash,
            'account_name' => 'Owner Name',
            'account_number' => '09170000001',
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    public function test_public_categories_endpoint_and_donation_validation_exclude_private_categories(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $method = $this->createGcashMethod();

        $publicCategory = ExpenseCategory::query()->create([
            'name' => 'Educational Tour',
            'slug' => 'educational-tour',
            'description' => 'Airfare and study tour allowance',
            'sort_order' => 1,
        ]);

        $privateOnlyCategory = ExpenseCategory::query()->create([
            'name' => 'Internal Draft Category',
            'slug' => 'internal-draft-category',
            'description' => 'Should never be exposed publicly',
            'sort_order' => 2,
        ]);

        FundraisingExpense::query()->create([
            'expense_category_id' => $publicCategory->id,
            'title' => 'Airline Fare',
            'planned_amount' => '20000.00',
            'currency' => 'PHP',
            'status' => ExpenseStatus::Planned,
            'is_public' => true,
        ]);

        FundraisingExpense::query()->create([
            'expense_category_id' => $privateOnlyCategory->id,
            'title' => 'Private Draft Item',
            'planned_amount' => '3000.00',
            'currency' => 'PHP',
            'status' => ExpenseStatus::Planned,
            'is_public' => false,
        ]);

        // Public categories endpoint exposes ONLY categories with public expenses
        $this->getJson('/api/public/expense-categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $publicCategory->id)
            ->assertJsonPath('data.0.name', 'Educational Tour');

        // Visitor submits donation tagged with public category
        $this->post('/api/public/donations', [
            'submitted_amount' => '1500.00',
            'payment_method_id' => $method->id,
            'expense_category_id' => $publicCategory->id,
            'donor_reference_number' => 'GCASH-CAT-001',
            'receipt' => UploadedFile::fake()->createWithContent('proof.png', $this->validPngBytes()),
            'donor_name' => 'Ana Reyes',
            'donor_email' => 'ana@example.com',
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.expense_category_id', $publicCategory->id)
            ->assertJsonPath('data.expense_category_name', 'Educational Tour');

        // Visitor submits general donation ("Where needed most") with empty string
        $this->post('/api/public/donations', [
            'submitted_amount' => '500.00',
            'payment_method_id' => $method->id,
            'expense_category_id' => '',
            'donor_reference_number' => 'GCASH-GEN-002',
            'receipt' => UploadedFile::fake()->createWithContent('proof2.png', $this->validPngBytes('b')),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.expense_category_id', null)
            ->assertJsonPath('data.expense_category_name', null);

        // Private-only category MUST be rejected on public submission
        $this->post('/api/public/donations', [
            'submitted_amount' => '500.00',
            'payment_method_id' => $method->id,
            'expense_category_id' => $privateOnlyCategory->id,
            'donor_reference_number' => 'GCASH-PRIV-003',
            'receipt' => UploadedFile::fake()->createWithContent('proof3.png', $this->validPngBytes('c')),
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->assertDatabaseCount('donations', 2);
    }

    public function test_admin_can_filter_reassign_category_with_audit_log_and_reconcile_dashboard_breakdown(): void
    {
        Storage::fake('receipts');
        Mail::fake();

        $owner = $this->createOwner();
        $tourCat = ExpenseCategory::query()->create([
            'name' => 'Educational Tour',
            'slug' => 'educational-tour',
            'sort_order' => 1,
        ]);
        $regaliaCat = ExpenseCategory::query()->create([
            'name' => 'Graduation Regalia',
            'slug' => 'graduation-regalia',
            'sort_order' => 2,
        ]);

        FundraisingExpense::query()->create([
            'expense_category_id' => $tourCat->id,
            'title' => 'Airline Fare',
            'planned_amount' => '20000.00',
            'actual_amount' => '18500.00',
            'currency' => 'PHP',
            'status' => ExpenseStatus::Paid,
            'is_public' => true,
        ]);

        FundraisingExpense::query()->create([
            'expense_category_id' => $regaliaCat->id,
            'title' => 'Toga & Hood',
            'planned_amount' => '3500.00',
            'currency' => 'PHP',
            'status' => ExpenseStatus::Planned,
            'is_public' => true,
        ]);

        $verifiedTour = Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '2500.50',
            'verified_amount' => '2500.50',
            'currency' => 'PHP',
            'status' => DonationStatus::Verified,
            'expense_category_id' => $tourCat->id,
            'verified_by' => $owner->id,
            'verified_at' => now(),
        ]);

        $verifiedGeneral = Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '1000.25',
            'verified_amount' => '1000.25',
            'currency' => 'PHP',
            'status' => DonationStatus::Verified,
            'expense_category_id' => null,
            'verified_by' => $owner->id,
            'verified_at' => now(),
        ]);

        $processingRegalia = Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '800.00',
            'currency' => 'PHP',
            'status' => DonationStatus::Processing,
            'expense_category_id' => $regaliaCat->id,
        ]);

        // Refunded donation must NOT be included in verified category breakdown
        Donation::query()->create([
            'reference_code' => Donation::generateReferenceCode(),
            'submitted_amount' => '999.00',
            'verified_amount' => '999.00',
            'currency' => 'PHP',
            'status' => DonationStatus::Refunded,
            'expense_category_id' => $tourCat->id,
            'refunded_by' => $owner->id,
            'refunded_at' => now(),
            'refund_reason' => 'Duplicate refund test',
        ]);

        // Unauthenticated category update rejected
        $this->patchJson("/api/admin/donations/{$verifiedGeneral->id}/category", [
            'expense_category_id' => $regaliaCat->id,
        ])->assertUnauthorized();

        Sanctum::actingAs($owner);

        // Filter queue by specific category ID and by "general"
        $this->getJson("/api/admin/donations?expense_category_id={$tourCat->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/admin/donations?expense_category_id=general')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $verifiedGeneral->id);

        // Dashboard breakdown reconciles 100% with verified_net_raised (2500.50 + 1000.25 = 3500.75)
        $dashboard = $this->getJson('/api/admin/dashboard')->assertOk();
        $dashboard->assertJsonPath('data.summary.verified_net_raised', '3500.75');

        /** @var array<int, array<string, mixed>> $breakdown */
        $breakdown = $dashboard->json('data.category_breakdown');
        $this->assertCount(3, $breakdown);

        $reconciledSum = '0.00';
        foreach ($breakdown as $row) {
            $reconciledSum = bcadd($reconciledSum, (string) $row['verified_total'], 2);
        }
        $this->assertSame('3500.75', $reconciledSum);

        // Verify exact row details
        $this->assertSame('Educational Tour', $breakdown[0]['category_name']);
        $this->assertSame('20000.00', $breakdown[0]['planned_total']);
        $this->assertSame('18500.00', $breakdown[0]['actual_paid_total']);
        $this->assertSame('2500.50', $breakdown[0]['verified_total']);
        $this->assertSame(1, $breakdown[0]['verified_count']);

        $this->assertSame('Graduation Regalia', $breakdown[1]['category_name']);
        $this->assertSame('0.00', $breakdown[1]['verified_total']);
        $this->assertSame('800.00', $breakdown[1]['processing_total']);
        $this->assertSame(1, $breakdown[1]['processing_count']);

        $this->assertTrue($breakdown[2]['is_general']);
        $this->assertSame('1000.25', $breakdown[2]['verified_total']);
        $this->assertSame(1, $breakdown[2]['verified_count']);

        // Owner reassigns General Fund verified donation to Graduation Regalia -> audit log written
        $this->patchJson("/api/admin/donations/{$verifiedGeneral->id}/category", [
            'expense_category_id' => $regaliaCat->id,
            'reason' => 'Donor requested via chat to apply toward toga rental.',
        ])->assertOk()
            ->assertJsonPath('data.expense_category_id', $regaliaCat->id)
            ->assertJsonPath('data.expense_category_name', 'Graduation Regalia')
            ->assertJsonPath('data.verified_amount', '1000.25');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'donation.category_updated',
            'auditable_id' => $verifiedGeneral->id,
        ]);

        // Owner can clear category back to null (General Fund)
        $this->patchJson("/api/admin/donations/{$processingRegalia->id}/category", [
            'expense_category_id' => null,
        ])->assertOk()
            ->assertJsonPath('data.expense_category_id', null)
            ->assertJsonPath('data.expense_category_name', null);
    }

    public function test_email_templates_render_selected_category_cleanly(): void
    {
        $category = ExpenseCategory::query()->create([
            'name' => 'Educational Tour',
            'slug' => 'educational-tour',
            'sort_order' => 1,
        ]);

        $donation = Donation::query()->create([
            'reference_code' => 'MGJ-CAT-2026',
            'donor_name' => 'Liza Cruz',
            'donor_email' => 'liza@example.com',
            'submitted_amount' => '2000.00',
            'status' => DonationStatus::Processing,
            'expense_category_id' => $category->id,
        ])->load('expenseCategory');

        $submission = PaymentSubmission::query()->create([
            'donation_id' => $donation->id,
            'method_name_snapshot' => 'GCash',
            'method_type_snapshot' => PaymentChannelType::Gcash,
            'donor_reference_number' => 'GC-CAT-777',
            'receipt_disk' => 'receipts',
            'receipt_path' => 'receipts/cat.jpg',
            'receipt_mime_type' => 'image/jpeg',
            'receipt_size_bytes' => 1024,
            'receipt_original_ext' => 'jpg',
            'submitted_at' => now(),
        ]);

        $ownerHtml = (new OwnerNewDonationAlertMail($donation, $submission))->render();
        $donorHtml = (new DonorSubmissionReceivedMail($donation, $submission))->render();

        $this->assertStringContainsString('Educational Tour', $ownerHtml);
        $this->assertStringContainsString('Educational Tour', $donorHtml);

        $donation->update([
            'status' => DonationStatus::Verified,
            'verified_amount' => '2000.00',
            'verified_at' => now(),
        ]);

        $statusHtml = (new DonorStatusUpdatedMail($donation->fresh('expenseCategory')))->render();
        $this->assertStringContainsString('Educational Tour', $statusHtml);
    }

    public function test_public_supporters_wall_exposes_public_category_and_hides_private_draft_categories(): void
    {
        $owner = $this->createOwner();

        $publicCat = ExpenseCategory::query()->create([
            'name' => 'Educational Tour',
            'slug' => 'educational-tour',
            'sort_order' => 1,
        ]);
        $privateCat = ExpenseCategory::query()->create([
            'name' => 'Secret Draft Category',
            'slug' => 'secret-draft-category',
            'sort_order' => 2,
        ]);

        FundraisingExpense::query()->create([
            'expense_category_id' => $publicCat->id,
            'title' => 'Airline Fare',
            'planned_amount' => '20000.00',
            'currency' => 'PHP',
            'status' => ExpenseStatus::Planned,
            'is_public' => true,
        ]);
        FundraisingExpense::query()->create([
            'expense_category_id' => $privateCat->id,
            'title' => 'Draft Only',
            'planned_amount' => '1000.00',
            'currency' => 'PHP',
            'status' => ExpenseStatus::Planned,
            'is_public' => false,
        ]);

        Donation::query()->create([
            'reference_code' => 'MGJ-PUB-0001',
            'donor_name' => 'Maria Clara',
            'submitted_amount' => '1500.00',
            'verified_amount' => '1500.00',
            'currency' => 'PHP',
            'status' => DonationStatus::Verified,
            'expense_category_id' => $publicCat->id,
            'is_anonymous' => false,
            'public_display_consent' => true,
            'verified_by' => $owner->id,
            'verified_at' => now(),
        ]);

        Donation::query()->create([
            'reference_code' => 'MGJ-PRV-0002',
            'donor_name' => 'Jose Rizal',
            'submitted_amount' => '1000.00',
            'verified_amount' => '1000.00',
            'currency' => 'PHP',
            'status' => DonationStatus::Verified,
            'expense_category_id' => $privateCat->id,
            'is_anonymous' => false,
            'public_display_consent' => true,
            'verified_by' => $owner->id,
            'verified_at' => now()->subMinute(),
        ]);

        // Non-consenting donor must stay excluded
        Donation::query()->create([
            'reference_code' => 'MGJ-HID-0003',
            'donor_name' => 'Private Donor',
            'submitted_amount' => '500.00',
            'verified_amount' => '500.00',
            'currency' => 'PHP',
            'status' => DonationStatus::Verified,
            'expense_category_id' => $publicCat->id,
            'is_anonymous' => false,
            'public_display_consent' => false,
            'verified_by' => $owner->id,
            'verified_at' => now()->subMinutes(2),
        ]);

        $response = $this->getJson('/api/public/supporters')->assertOk();
        $response->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.display_name', 'Maria Clara')
            ->assertJsonPath('data.0.category_name', 'Educational Tour')
            ->assertJsonMissingPath('data.0.reference_code')
            ->assertJsonPath('data.1.display_name', 'Jose Rizal')
            ->assertJsonPath('data.1.category_name', null)
            ->assertJsonMissingPath('data.1.reference_code');

        $this->assertStringNotContainsString('Secret Draft Category', (string) $response->getContent());
        $this->assertStringNotContainsString('MGJ-PUB-0001', (string) $response->getContent());
    }
}
