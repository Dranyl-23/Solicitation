<?php

namespace App\Http\Resources;

use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Donation
 */
class PublicDonationConfirmationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $submission = $this->latestSubmission;

        return [
            'reference_code' => $this->reference_code,
            'status' => $this->status->value,
            'status_label' => 'Awaiting Verification',
            'submitted_amount' => number_format((float) $this->submitted_amount, 2, '.', ''),
            'currency' => $this->currency,
            'expense_category_id' => $this->expense_category_id,
            'expense_category_name' => $this->expenseCategory?->name,
            'payment_method_name' => $submission?->method_name_snapshot,
            'transaction_date' => $submission?->transaction_date?->toDateString(),
            'submitted_at' => $submission?->submitted_at?->toIso8601String() ?? $this->created_at?->toIso8601String(),
        ];
    }
}
