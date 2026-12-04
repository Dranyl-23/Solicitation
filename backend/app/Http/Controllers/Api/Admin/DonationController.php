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
            ->orderByDesc('created_at')
            ->orderByDesc('id');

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
        /** @var array<int, Donation> $items */
        $items = $paginator->items();
        $duplicateFlags = $this->resolveDuplicateFlagsForPage($items);

        $data = array_map(
            static function (Donation $donation) use ($duplicateFlags): array {
                $flags = $duplicateFlags[$donation->id] ?? [
                    'has_ref' => false,
                    'has_receipt' => false,
                    'codes' => [],
                ];

                return (new AdminDonationResource(
                    $donation,
                    $flags['has_ref'],
                    $flags['has_receipt'],
                    $flags['codes'],
                ))->resolve();
            },
            $items,
        );

        return response()->json([
            'data' => $data,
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
        $flags = $this->resolveDuplicateFlags($donation);

        return response()->json([
            'data' => (new AdminDonationResource(
                $donation,
                $flags['has_ref'],
                $flags['has_receipt'],
                $flags['codes'],
            ))->resolve(),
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

        $flags = $this->resolveDuplicateFlags($updated);

        return response()->json([
            'data' => (new AdminDonationResource(
                $updated,
                $flags['has_ref'],
                $flags['has_receipt'],
                $flags['codes'],
            ))->resolve(),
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

        $flags = $this->resolveDuplicateFlags($updated);

        return response()->json([
            'data' => (new AdminDonationResource(
                $updated,
                $flags['has_ref'],
                $flags['has_receipt'],
                $flags['codes'],
            ))->resolve(),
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

        $flags = $this->resolveDuplicateFlags($updated);

        return response()->json([
            'data' => (new AdminDonationResource(
                $updated,
                $flags['has_ref'],
                $flags['has_receipt'],
                $flags['codes'],
            ))->resolve(),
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

        $flags = $this->resolveDuplicateFlags($updated);

        return response()->json([
            'data' => (new AdminDonationResource(
                $updated,
                $flags['has_ref'],
                $flags['has_receipt'],
                $flags['codes'],
            ))->resolve(),
        ]);
    }

    /**
     * @return array{has_ref: bool, has_receipt: bool, codes: array<int, string>}
     */
    private function resolveDuplicateFlags(Donation $donation): array
    {
        $submission = $donation->latestSubmission;
        if ($submission === null) {
            return ['has_ref' => false, 'has_receipt' => false, 'codes' => []];
        }

        $normalizedRef = $submission->normalized_reference_number
            ?: PaymentSubmission::normalizeReferenceNumber((string) $submission->donor_reference_number);
        $channel = $submission->method_type_snapshot->value;
        $sha256 = $submission->receipt_sha256;

        $refMatches = $normalizedRef !== ''
            ? PaymentSubmission::query()
                ->with('donation:id,reference_code,status')
                ->where('donation_id', '!=', $donation->id)
                ->where('method_type_snapshot', $channel)
                ->where('normalized_reference_number', $normalizedRef)
                ->get()
            : collect();

        $receiptMatches = $sha256 !== null && $sha256 !== ''
            ? PaymentSubmission::query()
                ->with('donation:id,reference_code,status')
                ->where('donation_id', '!=', $donation->id)
                ->where('receipt_sha256', $sha256)
                ->get()
            : collect();

        $codes = $refMatches
            ->concat($receiptMatches)
            ->map(static function (PaymentSubmission $ps): ?string {
                $d = $ps->donation;
                if ($d === null) {
                    return null;
                }

                return "{$d->reference_code} ({$d->status->value})";
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        return [
            'has_ref' => $refMatches->isNotEmpty(),
            'has_receipt' => $receiptMatches->isNotEmpty(),
            'codes' => $codes,
        ];
    }

    /**
     * Batch-compute duplicate reference and receipt flags for an index page (avoids N+1 queries).
     *
     * @param  array<int, Donation>  $donations
     * @return array<int, array{has_ref: bool, has_receipt: bool, codes: array<int, string>}>
     */
    private function resolveDuplicateFlagsForPage(array $donations): array
    {
        $normRefs = [];
        $hashes = [];

        foreach ($donations as $donation) {
            $sub = $donation->latestSubmission;
            if ($sub === null) {
                continue;
            }
            $norm = $sub->normalized_reference_number
                ?: PaymentSubmission::normalizeReferenceNumber((string) $sub->donor_reference_number);
            if ($norm !== '') {
                $normRefs[$norm] = true;
            }
            if ($sub->receipt_sha256 !== null && $sub->receipt_sha256 !== '') {
                $hashes[$sub->receipt_sha256] = true;
            }
        }

        $refGroups = [];
        if ($normRefs !== []) {
            $rows = PaymentSubmission::query()
                ->with('donation:id,reference_code,status')
                ->whereIn('normalized_reference_number', array_keys($normRefs))
                ->get(['id', 'donation_id', 'method_type_snapshot', 'normalized_reference_number']);

            foreach ($rows as $row) {
                $key = $row->method_type_snapshot->value.'|'.$row->normalized_reference_number;
                $refGroups[$key][] = $row;
            }
        }

        $hashGroups = [];
        if ($hashes !== []) {
            $rows = PaymentSubmission::query()
                ->with('donation:id,reference_code,status')
                ->whereIn('receipt_sha256', array_keys($hashes))
                ->get(['id', 'donation_id', 'receipt_sha256']);

            foreach ($rows as $row) {
                if ($row->receipt_sha256 !== null) {
                    $hashGroups[$row->receipt_sha256][] = $row;
                }
            }
        }

        $result = [];
        foreach ($donations as $donation) {
            $sub = $donation->latestSubmission;
            if ($sub === null) {
                $result[$donation->id] = ['has_ref' => false, 'has_receipt' => false, 'codes' => []];

                continue;
            }

            $norm = $sub->normalized_reference_number
                ?: PaymentSubmission::normalizeReferenceNumber((string) $sub->donor_reference_number);
            $refKey = $sub->method_type_snapshot->value.'|'.$norm;
            $refSiblings = array_filter(
                $refGroups[$refKey] ?? [],
                static fn (PaymentSubmission $ps): bool => $ps->donation_id !== $donation->id,
            );

            $hashSiblings = ($sub->receipt_sha256 !== null && $sub->receipt_sha256 !== '')
                ? array_filter(
                    $hashGroups[$sub->receipt_sha256] ?? [],
                    static fn (PaymentSubmission $ps): bool => $ps->donation_id !== $donation->id,
                )
                : [];

            $codes = [];
            foreach (array_merge($refSiblings, $hashSiblings) as $sibling) {
                if ($sibling->donation !== null) {
                    $label = "{$sibling->donation->reference_code} ({$sibling->donation->status->value})";
                    $codes[$label] = true;
                }
            }

            $result[$donation->id] = [
                'has_ref' => $refSiblings !== [],
                'has_receipt' => $hashSiblings !== [],
                'codes' => array_keys($codes),
            ];
        }

        return $result;
    }
}
