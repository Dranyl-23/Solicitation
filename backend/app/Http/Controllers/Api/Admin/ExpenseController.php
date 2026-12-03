<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ExpenseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExpenseRequest;
use App\Http\Resources\AdminExpenseResource;
use App\Models\AuditLog;
use App\Models\FundraisingExpense;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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

    public function store(StoreExpenseRequest $request): JsonResponse
    {
        /** @var User $owner */
        $owner = $request->user();
        $validated = $request->validated();
        $this->validatePaidConsistency($validated);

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
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        AuditLog::record(
            action: 'expense.created',
            actor: $owner,
            auditable: $expense,
            newValues: [
                'title' => $expense->title,
                'planned_amount' => number_format((float) $expense->planned_amount, 2, '.', ''),
                'actual_amount' => $expense->actual_amount !== null ? number_format((float) $expense->actual_amount, 2, '.', '') : null,
                'status' => $expense->status->value,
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
        ];

        $expense->fill([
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
        ])->save();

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
            ],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return (new AdminExpenseResource($expense->fresh('category')))
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(Request $request, FundraisingExpense $expense): JsonResponse
    {
        /** @var User $owner */
        $owner = $request->user();
        $oldValues = [
            'id' => $expense->id,
            'title' => $expense->title,
            'planned_amount' => number_format((float) $expense->planned_amount, 2, '.', ''),
            'actual_amount' => $expense->actual_amount !== null ? number_format((float) $expense->actual_amount, 2, '.', '') : null,
        ];

        $expense->delete();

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
