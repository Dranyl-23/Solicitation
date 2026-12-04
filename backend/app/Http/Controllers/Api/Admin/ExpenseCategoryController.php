<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExpenseCategoryRequest;
use App\Http\Resources\AdminExpenseCategoryResource;
use App\Models\AuditLog;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ExpenseCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = ExpenseCategory::query()
            ->withCount('expenses')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => AdminExpenseCategoryResource::collection($categories)->resolve(),
        ]);
    }

    public function store(StoreExpenseCategoryRequest $request): JsonResponse
    {
        /** @var User $owner */
        $owner = $request->user();
        $validated = $request->validated();
        $name = trim((string) $validated['name']);
        $slug = $this->uniqueSlug($name);

        $category = ExpenseCategory::query()->create([
            'name' => $name,
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        AuditLog::record(
            action: 'expense_category.created',
            actor: $owner,
            auditable: $category,
            newValues: ['name' => $category->name, 'slug' => $category->slug],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return (new AdminExpenseCategoryResource($category))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        StoreExpenseCategoryRequest $request,
        ExpenseCategory $expenseCategory,
    ): JsonResponse {
        /** @var User $owner */
        $owner = $request->user();
        $validated = $request->validated();
        $oldValues = ['name' => $expenseCategory->name, 'slug' => $expenseCategory->slug];

        $name = trim((string) $validated['name']);
        $slug = $name !== $expenseCategory->name
            ? $this->uniqueSlug($name, $expenseCategory->id)
            : $expenseCategory->slug;

        $expenseCategory->fill([
            'name' => $name,
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? $expenseCategory->sort_order),
        ])->save();

        AuditLog::record(
            action: 'expense_category.updated',
            actor: $owner,
            auditable: $expenseCategory,
            oldValues: $oldValues,
            newValues: ['name' => $expenseCategory->name, 'slug' => $expenseCategory->slug],
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return (new AdminExpenseCategoryResource($expenseCategory->fresh()))
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(Request $request, ExpenseCategory $expenseCategory): JsonResponse
    {
        if ($expenseCategory->expenses()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a category that still contains graduation expense items (including archived records).',
            ], 409);
        }

        if ($expenseCategory->donations()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a category that still has linked donations. Reassign those donations first.',
            ], 409);
        }

        /** @var User $owner */
        $owner = $request->user();
        $oldValues = ['id' => $expenseCategory->id, 'name' => $expenseCategory->name];

        $expenseCategory->delete();

        AuditLog::record(
            action: 'expense_category.deleted',
            actor: $owner,
            auditable: $expenseCategory,
            oldValues: $oldValues,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json(['message' => 'Expense category deleted.']);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $counter = 2;

        while (
            ExpenseCategory::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
