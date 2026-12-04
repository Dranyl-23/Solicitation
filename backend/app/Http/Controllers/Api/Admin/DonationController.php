<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\DonationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RefundDonationRequest;
use App\Http\Requests\Admin\RejectDonationRequest;
use App\Http\Requests\Admin\UpdateDonationCategoryRequest;
use App\Http\Requests\Admin\VerifyDonationRequest;
use App\Http\Resources\AdminDonationResource;
use App\Models\Donation;
use App\Models\PaymentSubmission;
use App\Models\User;
use App\Services\DonationVerificationService;
use App\Services\ReceiptStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DonationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->integer('per_page', 20)));
        $status = $request->query('status');
        $categoryParam = $request->query('expense_category_id');
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';

        $query = Donation::query()
            ->with(['latestSubmission', 'expenseCategory'])
            ->orderByDesc('created_at');

        if (is_string($status) && DonationStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if ($categoryParam === 'general' || $categoryParam === 'none') {
            $query->whereNull('expense_category_id');
        } elseif (is_string($categoryParam) && ctype_digit($categoryParam) && (int) $categoryParam > 0) {
            $query->where('expense_category_id', (int) $categoryParam);
        }

        if ($search !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('reference_code', 'like', $like)
                    ->orWhere('donor_name', 'like', $like)
                    ->orWhere('donor_email', 'like', $like)
                    ->orWhereHas('paymentSubmissions', function ($ps) use ($like): void {
                        $ps->where('donor_reference_number', 'like', $like);
                    });
            });
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => AdminDonationResource::collection($paginator->items())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function show(Donation $donation): JsonResponse
    {
        $donation->load(['latestSubmission', 'expenseCategory']);
        $hasDuplicate = $this->hasDuplicateReference($donation);

        return response()->json([
            'data' => (new AdminDonationResource($donation, $hasDuplicate))->resolve(),
        ]);
    }

    public function updateCategory(
        UpdateDonationCategoryRequest $request,
        Donation $donation,
        DonationVerificationService $verificationService,
    ): JsonResponse {
        /** @var User $owner */
        $owner = $request->user();
        $categoryId = $request->validated('expense_category_id');

        $updated = $verificationService->updateCategory(
            donation: $donation,
            owner: $owner,
            expenseCategoryId: $categoryId !== null ? (int) $categoryId : null,
            reason: $request->validated('reason'),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'data' => (new AdminDonationResource($updated, $this->hasDuplicateReference($updated)))->resolve(),
        ]);
    }

    public function receipt(
        Request $request,
        Donation $donation,
        ReceiptStorageService $receiptStorage,
    ): StreamedResponse {
        $submission = $donation->latestSubmission()->first();
        if ($submission === null) {
            abort(404, 'No payment submission found for this donation.');
        }

        $filename = "receipt-{$donation->reference_code}.{$submission->receipt_original_ext}";

        return $receiptStorage->streamPrivateReceipt(
            disk: $submission->receipt_disk,
            path: $submission->receipt_path,
            mimeType: $submission->receipt_mime_type,
            downloadFilename: $filename,
            forceDownload: $request->boolean('download'),
        );
    }

    public function verify(
        VerifyDonationRequest $request,
        Donation $donation,
        DonationVerificationService $verificationService,
    ): JsonResponse {
        /** @var User $owner */
        $owner = $request->user();

        $updated = $verificationService->verify(
            donation: $donation,
            owner: $owner,
            verifiedAmount: $request->validated('verified_amount'),
            ownerNotes: $request->validated('owner_notes'),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'data' => (new AdminDonationResource($updated, $this->hasDuplicateReference($updated)))->resolve(),
        ]);
    }

    public function reject(
        RejectDonationRequest $request,
        Donation $donation,
        DonationVerificationService $verificationService,
    ): JsonResponse {
        /** @var User $owner */
        $owner = $request->user();

        $updated = $verificationService->reject(
            donation: $donation,
            owner: $owner,
            reason: (string) $request->validated('rejection_reason'),
            ownerNotes: $request->validated('owner_notes'),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'data' => (new AdminDonationResource($updated, $this->hasDuplicateReference($updated)))->resolve(),
        ]);
    }

    public function refund(
        RefundDonationRequest $request,
        Donation $donation,
        DonationVerificationService $verificationService,
    ): JsonResponse {
        /** @var User $owner */
        $owner = $request->user();

        $updated = $verificationService->refund(
            donation: $donation,
            owner: $owner,
            reason: (string) $request->validated('refund_reason'),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'data' => (new AdminDonationResource($updated, $this->hasDuplicateReference($updated)))->resolve(),
        ]);
    }

    private function hasDuplicateReference(Donation $donation): bool
    {
        $submission = $donation->latestSubmission;
        if ($submission === null) {
            return false;
        }

        return PaymentSubmission::query()
            ->where('donation_id', '!=', $donation->id)
            ->where('method_type_snapshot', $submission->method_type_snapshot->value)
            ->where('donor_reference_number', $submission->donor_reference_number)
            ->exists();
    }
}
