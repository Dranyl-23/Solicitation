<?php

namespace App\Http\Controllers\Api;

use App\Enums\ExpenseStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PublicExpenseCategoryResource;
use App\Http\Resources\PublicExpenseResource;
use App\Http\Resources\PublicPaymentMethodResource;
use App\Http\Resources\PublicSiteSettingResource;
use App\Http\Resources\PublicSupporterResource;
use App\Models\Donation;
use App\Models\ExpenseCategory;
use App\Models\FundraisingExpense;
use App\Models\PaymentMethod;
use App\Models\SiteSetting;
use App\Services\FundraisingProgressService;
use App\Services\ReceiptStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicOverviewController extends Controller
{
    public function settings(): JsonResponse
    {
        return (new PublicSiteSettingResource(SiteSetting::currentForRead()))
            ->response()
            ->setStatusCode(200);
    }

    public function progress(FundraisingProgressService $progressService): JsonResponse
    {
        return response()->json([
            'data' => $progressService->summary(),
        ]);
    }

    public function paymentMethods(): JsonResponse
    {
        $methods = PaymentMethod::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => PublicPaymentMethodResource::collection($methods)->resolve(),
        ]);
    }

    public function expenseCategories(): JsonResponse
    {
        $categories = ExpenseCategory::query()
            ->withPublicExpenses()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => PublicExpenseCategoryResource::collection($categories)->resolve(),
        ]);
    }

    public function expenses(): JsonResponse
    {
        $expenses = FundraisingExpense::query()
            ->with('category')
            ->where('is_public', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $plannedTotal = '0.00';
        $actualPaidTotal = '0.00';

        foreach ($expenses as $expense) {
            $plannedTotal = bcadd($plannedTotal, (string) $expense->planned_amount, 2);
            if ($expense->status === ExpenseStatus::Paid && $expense->actual_amount !== null) {
                $actualPaidTotal = bcadd($actualPaidTotal, (string) $expense->actual_amount, 2);
            }
        }

        return response()->json([
            'data' => PublicExpenseResource::collection($expenses)->resolve(),
            'summary' => [
                'planned_total' => $plannedTotal,
                'actual_paid_total' => $actualPaidTotal,
                'currency' => 'PHP',
            ],
        ]);
    }

    public function expenseProof(
        Request $request,
        FundraisingExpense $expense,
        ReceiptStorageService $receiptStorage,
    ): StreamedResponse {
        if (
            ! $expense->hasPublicProof()
            || $expense->proof_disk === null
            || $expense->proof_path === null
            || $expense->proof_mime_type === null
        ) {
            abort(404, 'Supporting proof document is not publicly available.');
        }

        $ext = $expense->proof_original_ext ?: 'bin';
        $filename = "graduation-expense-{$expense->id}.{$ext}";

        return $receiptStorage->streamPrivateReceipt(
            disk: $expense->proof_disk,
            path: $expense->proof_path,
            mimeType: $expense->proof_mime_type,
            downloadFilename: $filename,
            forceDownload: $request->boolean('download'),
            isPublic: true,
        );
    }

    public function supporters(): JsonResponse
    {
        $supporters = Donation::query()
            ->with(['expenseCategory' => fn ($q) => $q->withPublicExpenses()])
            ->publiclyConsentedSupporters()
            ->orderByDesc('verified_at')
            ->limit(100)
            ->get();

        return response()->json([
            'data' => PublicSupporterResource::collection($supporters)->resolve(),
        ]);
    }
}
