<?php

namespace App\Http\Resources;

use App\Models\FundraisingExpense;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FundraisingExpense
 */
class AdminExpenseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'expense_category_id' => $this->expense_category_id,
            'category_name' => $this->category?->name,
            'title' => $this->title,
            'description' => $this->description,
            'planned_amount' => number_format((float) $this->planned_amount, 2, '.', ''),
            'actual_amount' => $this->actual_amount !== null
                ? number_format((float) $this->actual_amount, 2, '.', '')
                : null,
            'currency' => $this->currency,
            'status' => $this->status->value,
            'incurred_at' => $this->incurred_at?->toDateString(),
            'is_public' => $this->is_public,
            'has_proof' => $this->hasProof(),
            'proof_is_public' => $this->hasProof() ? $this->proof_is_public : false,
            'proof_mime_type' => $this->hasProof() ? $this->proof_mime_type : null,
            'proof_size_bytes' => $this->hasProof() ? $this->proof_size_bytes : null,
            'proof_stream_url' => $this->hasProof() ? "/api/admin/expenses/{$this->id}/proof" : null,
            'sort_order' => $this->sort_order,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
