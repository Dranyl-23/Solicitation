<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ExpenseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExpenseRequest;
use App\Http\Resources\AdminExpenseResource;
use App\Models\AuditLog;
use App\Models\FundraisingExpense;
use App\Models\User;
use App\Services\ReceiptStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function index(): JsonResponse
    {
        $expenses = FundraisingExpense::query()
            ->with('category')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => AdminExpenseResource::collection($expenses)->resolve(),
        ]);
    }

    public function store(
        StoreExpenseRequest $request,
        ReceiptStorageService $receiptStorage,
    ): JsonResponse {
        /** @var User $owner */
        $owner = $request->user();
        $validated = $request->validated();
        $this->validatePaidConsistency($validated);

        $storedProof = null;
        if ($request->hasFile('proof')) {
            /** @var UploadedFile $proofFile */
            $proofFile = $request->file('proof');
            $storedProof = $receiptStorage->storePrivateReceipt($proofFile, 'proof', 'expenses');
        }

        try {
            $expense = FundraisingExpense::query()->create([
                'expense_category_id' => (int) $validated['expense_category_id'],
                'title' => trim((string) $validated['title']),
                'description' => $validated['description'] ?? null,
                'planned_amount' => bcadd((string) $validated['planned_amount'], '0', 2),
                'actual_amount' => isset($validated['actual_amount']) && $validated['actual_amount'] !== ''
                    ? bcadd((string) $validated['actual_amount'], '0', 2)
                    : null,
                'currency' => 'PHP',
                'status' => $validated['status'],
                'incurred_at' => $validated['incurred_at'] ?? null,
                'is_public' => (bool) ($validated['is_public'] ?? true),
                'proof_disk' => $storedProof['disk'] ?? null,
                'proof_path' => $storedProof['path'] ?? null,
                'proof_mime_type' => $storedProof['mime_type'] ?? null,
                'proof_size_bytes' => $storedProof['size_bytes'] ?? null,
                'proof_original_ext' => $storedProof['original_ext'] ?? null,
                'proof_is_public' => $storedProof !== null && (bool) ($validated['proof_is_public'] ?? false),
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
            ]);
        } catch (\Throwable $e) {
            if ($storedProof !== null) {
                $receiptStorage->deleteQuietly($storedProof['disk'], $storedProof['path']);
            }
            throw $e;
        }

        AuditLog::record(
            action: 'expense.created',
            actor: $owner,
            auditable: $expense,
            newValues: [
                'title' => $expense->title,
                'planned_amount' => number_format((float) $expense->planned_amount, 2, '.', ''),
                'actual_amount' => $expense->actual_amount !== null ? number_format((float) $expense->actual_amount, 2, '.', '') : null,
                'status' => $expense->status->value,
                'has_proof' => $expense->hasProof(),
                'proof_is_public' => $expense->proof_is_public,
            ],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return (new AdminExpenseResource($expense->load('category')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        StoreExpenseRequest $request,
        FundraisingExpense $expense,
        ReceiptStorageService $receiptStorage,
    ): JsonResponse {
        /** @var User $owner */
        $owner = $request->user();
        $validated = $request->validated();
        $this->validatePaidConsistency($validated);

        $oldValues = [
            'title' => $expense->title,
            'planned_amount' => number_format((float) $expense->planned_amount, 2, '.', ''),
            'actual_amount' => $expense->actual_amount !== null ? number_format((float) $expense->actual_amount, 2, '.', '') : null,
            'status' => $expense->status->value,
            'is_public' => $expense->is_public,
            'has_proof' => $expense->hasProof(),
            'proof_is_public' => $expense->proof_is_public,
        ];

        $oldProofDisk = $expense->proof_disk;
        $oldProofPath = $expense->proof_path;
        $removeProof = (bool) ($validated['remove_proof'] ?? false);

        $newProof = null;
        if ($request->hasFile('proof')) {
            /** @var UploadedFile $proofFile */
            $proofFile = $request->file('proof');
            $newProof = $receiptStorage->storePrivateReceipt($proofFile, 'proof', 'expenses');
        }

        $attributes = [
            'expense_category_id' => (int) $validated['expense_category_id'],
            'title' => trim((string) $validated['title']),
            'description' => $validated['description'] ?? null,
            'planned_amount' => bcadd((string) $validated['planned_amount'], '0', 2),
            'actual_amount' => isset($validated['actual_amount']) && $validated['actual_amount'] !== ''
                ? bcadd((string) $validated['actual_amount'], '0', 2)
                : null,
            'status' => $validated['status'],
            'incurred_at' => $validated['incurred_at'] ?? null,
            'is_public' => (bool) ($validated['is_public'] ?? $expense->is_public),
            'sort_order' => (int) ($validated['sort_order'] ?? $expense->sort_order),
        ];

        if ($newProof !== null) {
            $attributes['proof_disk'] = $newProof['disk'];
            $attributes['proof_path'] = $newProof['path'];
            $attributes['proof_mime_type'] = $newProof['mime_type'];
            $attributes['proof_size_bytes'] = $newProof['size_bytes'];
            $attributes['proof_original_ext'] = $newProof['original_ext'];
            $attributes['proof_is_public'] = array_key_exists('proof_is_public', $validated)
                ? (bool) $validated['proof_is_public']
                : $expense->proof_is_public;
        } elseif ($removeProof) {
            $attributes['proof_disk'] = null;
            $attributes['proof_path'] = null;
            $attributes['proof_mime_type'] = null;
            $attributes['proof_size_bytes'] = null;
            $attributes['proof_original_ext'] = null;
            $attributes['proof_is_public'] = false;
        } elseif ($expense->hasProof() && array_key_exists('proof_is_public', $validated)) {
            $attributes['proof_is_public'] = (bool) $validated['proof_is_public'];
        }

        try {
            $expense->fill($attributes)->save();
        } catch (\Throwable $e) {
            if ($newProof !== null) {
                $receiptStorage->deleteQuietly($newProof['disk'], $newProof['path']);
            }
            throw $e;
        }

        if (($newProof !== null || $removeProof) && $oldProofDisk !== null && $oldProofPath !== null) {
            $receiptStorage->deleteQuietly($oldProofDisk, $oldProofPath);
        }

        AuditLog::record(
            action: 'expense.updated',
            actor: $owner,
            auditable: $expense,
            oldValues: $oldValues,
            newValues: [
                'title' => $expense->title,
                'planned_amount' => number_format((float) $expense->planned_amount, 2, '.', ''),
                'actual_amount' => $expense->actual_amount !== null ? number_format((float) $expense->actual_amount, 2, '.', '') : null,
                'status' => $expense->status->value,
                'is_public' => $expense->is_public,
                'has_proof' => $expense->hasProof(),
                'proof_is_public' => $expense->proof_is_public,
            ],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return (new AdminExpenseResource($expense->fresh('category')))
            ->response()
            ->setStatusCode(200);
    }

    public function proof(
        Request $request,
        FundraisingExpense $expense,
        ReceiptStorageService $receiptStorage,
    ): StreamedResponse {
        if (! $expense->hasProof() || $expense->proof_disk === null || $expense->proof_path === null || $expense->proof_mime_type === null) {
            abort(404, 'No supporting proof file attached to this expense.');
        }

        $ext = $expense->proof_original_ext ?: 'bin';
        $filename = "expense-{$expense->id}-proof.{$ext}";

        return $receiptStorage->streamPrivateReceipt(
            disk: $expense->proof_disk,
            path: $expense->proof_path,
            mimeType: $expense->proof_mime_type,
            downloadFilename: $filename,
            forceDownload: $request->boolean('download'),
            isPublic: false,
        );
    }

    public function destroy(
        Request $request,
        FundraisingExpense $expense,
        ReceiptStorageService $receiptStorage,
    ): JsonResponse {
        /** @var User $owner */
        $owner = $request->user();
        $oldValues = [
            'id' => $expense->id,
            'title' => $expense->title,
            'planned_amount' => number_format((float) $expense->planned_amount, 2, '.', ''),
            'actual_amount' => $expense->actual_amount !== null ? number_format((float) $expense->actual_amount, 2, '.', '') : null,
            'has_proof' => $expense->hasProof(),
        ];

        $proofDisk = $expense->proof_disk;
        $proofPath = $expense->proof_path;

        $expense->delete();

        if ($proofDisk !== null && $proofPath !== null) {
            $receiptStorage->deleteQuietly($proofDisk, $proofPath);
        }

        AuditLog::record(
            action: 'expense.deleted',
            actor: $owner,
            oldValues: $oldValues,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json(['message' => 'Expense deleted.']);
    }

    /** @param array<string, mixed> $validated */
    private function validatePaidConsistency(array $validated): void
    {
        $status = (string) ($validated['status'] ?? '');
        $actual = $validated['actual_amount'] ?? null;

        if ($status === ExpenseStatus::Paid->value && ($actual === null || $actual === '')) {
            throw ValidationException::withMessages([
                'actual_amount' => ['An actual amount is required when marking an expense as paid.'],
            ]);
        }
    }
}
