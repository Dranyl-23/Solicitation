<?php

namespace Tests\Feature;

use App\Enums\ExpenseStatus;
use App\Models\ExpenseCategory;
use App\Models\FundraisingExpense;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExpenseProofAttachmentTest extends TestCase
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

    private function createOwner(): User
    {
        return User::query()->create([
            'name' => 'Site Owner',
            'email' => 'owner@example.com',
            'password' => Hash::make('StrongPass#2026'),
            'is_owner' => true,
        ]);
    }

    public function test_expense_proof_defaults_private_and_public_endpoint_respects_visibility_toggle_and_removal(): void
    {
        Storage::fake('receipts');
        Storage::fake('public');

        $owner = $this->createOwner();
        $category = ExpenseCategory::query()->create([
            'name' => 'Educational Tour',
            'slug' => 'educational-tour',
            'sort_order' => 1,
        ]);

        Sanctum::actingAs($owner);

        // 1. Upload proof on a planned expense with default private visibility
        $png = UploadedFile::fake()->createWithContent('airline-quote.png', $this->validPngBytes());
        $createRes = $this->post('/api/admin/expenses', [
            'expense_category_id' => $category->id,
            'title' => 'Airline Fare',
            'description' => 'Hongkong - Shenzhen roundtrip quotation',
            'planned_amount' => '20000.00',
            'status' => ExpenseStatus::Planned->value,
            'is_public' => true,
            'proof' => $png,
        ], ['Accept' => 'application/json']);

        $createRes->assertCreated()
            ->assertJsonPath('data.has_proof', true)
            ->assertJsonPath('data.proof_is_public', false)
            ->assertJsonMissingPath('data.proof_path');

        /** @var FundraisingExpense $expense */
        $expense = FundraisingExpense::query()->firstOrFail();
        $this->assertNotNull($expense->proof_path);
        $this->assertStringStartsWith('expenses/', $expense->proof_path);
        $this->assertStringNotContainsString('airline-quote', $expense->proof_path);
        /** @var FilesystemAdapter $receiptsDisk */
        $receiptsDisk = Storage::disk('receipts');
        $receiptsDisk->assertExists($expense->proof_path);
        $this->assertEmpty(Storage::disk('public')->allFiles());

        // 2. Public API MUST NOT expose private proof yet
        $this->getJson('/api/public/expenses')
            ->assertOk()
            ->assertJsonPath('data.0.has_public_proof', false)
            ->assertJsonPath('data.0.proof_url', null);

        $this->get("/api/public/expenses/{$expense->id}/proof")->assertNotFound();

        // 3. Owner CAN preview private proof via admin endpoint
        $this->get("/api/admin/expenses/{$expense->id}/proof")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // 4. Enable public visibility of the proof (and replace with PDF receipt when paid)
        $oldPath = $expense->proof_path;
        $pdf = UploadedFile::fake()->createWithContent('official-receipt.pdf', $this->validPdfBytes());
        $this->post("/api/admin/expenses/{$expense->id}", [
            'expense_category_id' => $category->id,
            'title' => 'Airline Fare',
            'planned_amount' => '20000.00',
            'actual_amount' => '20579.00',
            'status' => ExpenseStatus::Paid->value,
            'is_public' => true,
            'proof' => $pdf,
            'proof_is_public' => true,
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.has_proof', true)
            ->assertJsonPath('data.proof_is_public', true)
            ->assertJsonPath('data.proof_mime_type', 'application/pdf');

        $expense->refresh();
        $receiptsDisk->assertMissing($oldPath);
        $receiptsDisk->assertExists((string) $expense->proof_path);

        // 5. Public API now exposes proof_url and streams the PDF safely
        $this->getJson('/api/public/expenses')
            ->assertOk()
            ->assertJsonPath('data.0.has_public_proof', true)
            ->assertJsonPath('data.0.proof_mime_type', 'application/pdf')
            ->assertJsonPath('data.0.proof_url', "/api/public/expenses/{$expense->id}/proof");

        $this->get("/api/public/expenses/{$expense->id}/proof")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // 6. Hiding the expense immediately revokes public proof access
        $this->post("/api/admin/expenses/{$expense->id}", [
            'expense_category_id' => $category->id,
            'title' => 'Airline Fare',
            'planned_amount' => '20000.00',
            'actual_amount' => '20579.00',
            'status' => ExpenseStatus::Paid->value,
            'is_public' => false,
            'proof_is_public' => true,
        ], ['Accept' => 'application/json'])->assertOk();

        $this->get("/api/public/expenses/{$expense->id}/proof")->assertNotFound();

        // 7. Removing the proof clears metadata and deletes the private file
        $pdfPath = (string) $expense->fresh()->proof_path;
        $this->post("/api/admin/expenses/{$expense->id}", [
            'expense_category_id' => $category->id,
            'title' => 'Airline Fare',
            'planned_amount' => '20000.00',
            'actual_amount' => '20579.00',
            'status' => ExpenseStatus::Paid->value,
            'is_public' => true,
            'remove_proof' => true,
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.has_proof', false)
            ->assertJsonPath('data.proof_is_public', false)
            ->assertJsonPath('data.proof_stream_url', null);

        $receiptsDisk->assertMissing($pdfPath);
        $this->get("/api/admin/expenses/{$expense->id}/proof")->assertNotFound();
    }

    public function test_rejects_malicious_php_upload_and_blocks_unauthenticated_admin_proof_access(): void
    {
        Storage::fake('receipts');

        $owner = $this->createOwner();
        $category = ExpenseCategory::query()->create([
            'name' => 'Regalia',
            'slug' => 'regalia',
            'sort_order' => 1,
        ]);

        Sanctum::actingAs($owner);

        $badFile = UploadedFile::fake()->createWithContent('evil.png', '<?php phpinfo(); ?>');
        $this->post('/api/admin/expenses', [
            'expense_category_id' => $category->id,
            'title' => 'Toga Rental',
            'planned_amount' => '3500.00',
            'status' => ExpenseStatus::Planned->value,
            'proof' => $badFile,
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->assertDatabaseCount('fundraising_expenses', 0);
        $this->assertEmpty(Storage::disk('receipts')->allFiles());
    }
}
