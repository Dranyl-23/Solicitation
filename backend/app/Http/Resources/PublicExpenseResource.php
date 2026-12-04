<?php

namespace App\Http\Resources;

use App\Models\FundraisingExpense;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FundraisingExpense
 */
class PublicExpenseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $hasPublicProof = $this->hasPublicProof();

        return [
            'id' => $this->id,
            'expense_category_id' => $this->expense_category_id,
            'category_name' => $this->category?->name ?? 'General',
            'title' => $this->title,
            'description' => $this->description,
            'planned_amount' => number_format((float) $this->planned_amount, 2, '.', ''),
            'actual_amount' => $this->actual_amount !== null
                ? number_format((float) $this->actual_amount, 2, '.', '')
                : null,
            'currency' => $this->currency,
            'status' => $this->status->value,
            'incurred_at' => $this->incurred_at?->toDateString(),
            'has_public_proof' => $hasPublicProof,
            'proof_mime_type' => $hasPublicProof ? $this->proof_mime_type : null,
            'proof_url' => $hasPublicProof ? "/api/public/expenses/{$this->id}/proof" : null,
        ];
    }
}
