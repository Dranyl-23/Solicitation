<?php

namespace App\Http\Resources;

use App\Models\Donation;
use App\Models\PaymentSubmission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Private owner-only donation serializer.
 * Exposes authenticated streaming endpoint for receipt preview instead of internal storage paths.
 *
 * @mixin Donation
 */
class AdminDonationResource extends JsonResource
{
    /**
     * @param  array<int, string>  $duplicateReferenceCodes
     */
    public function __construct(
        mixed $resource,
        private readonly bool $hasDuplicateReference = false,
        private readonly bool $hasDuplicateReceipt = false,
        private readonly array $duplicateReferenceCodes = [],
    ) {
        parent::__construct($resource);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var PaymentSubmission|null $submission */
        $submission = $this->latestSubmission;

        return [
            'id' => $this->id,
            'reference_code' => $this->reference_code,
            'submitted_amount' => number_format((float) $this->submitted_amount, 2, '.', ''),
            'verified_amount' => $this->verified_amount !== null
                ? number_format((float) $this->verified_amount, 2, '.', '')
                : null,
            'currency' => $this->currency,
            'status' => $this->status->value,
            'expense_category_id' => $this->expense_category_id,
            'expense_category_name' => $this->expenseCategory?->name,
            'donor_name' => $this->donor_name,
            'donor_email' => $this->donor_email,
            'donor_message' => $this->donor_message,
            'is_anonymous' => $this->is_anonymous,
            'public_display_consent' => $this->public_display_consent,
            'verified_at' => $this->verified_at?->toIso8601String(),
            'rejected_at' => $this->rejected_at?->toIso8601String(),
            'rejection_reason' => $this->rejection_reason,
            'refunded_at' => $this->refunded_at?->toIso8601String(),
            'refund_reason' => $this->refund_reason,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'has_duplicate_reference' => $this->hasDuplicateReference,
            'has_duplicate_receipt' => $this->hasDuplicateReceipt,
            'duplicate_reference_codes' => $this->duplicateReferenceCodes,
            'submission' => $submission ? [
                'id' => $submission->id,
                'payment_method_id' => $submission->payment_method_id,
                'method_name' => $submission->method_name_snapshot,
                'method_type' => $submission->method_type_snapshot->value,
                'donor_reference_number' => $submission->donor_reference_number,
                'transaction_date' => $submission->transaction_date?->toDateString(),
                'receipt_mime_type' => $submission->receipt_mime_type,
                'receipt_size_bytes' => $submission->receipt_size_bytes,
                'receipt_original_ext' => $submission->receipt_original_ext,
                'receipt_sha256' => $submission->receipt_sha256,
                'receipt_stream_url' => "/api/admin/donations/{$this->id}/receipt",
                'owner_notes' => $submission->owner_notes,
                'submitted_at' => $submission->submitted_at?->toIso8601String(),
            ] : null,
        ];
    }
}
