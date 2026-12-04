<?php

namespace App\Http\Resources;

use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Strictly public supporter wall serializer.
 * Never exposes donor_email, donor_message (Phase 2), donor_reference_number, or receipt metadata.
 *
 * @mixin Donation
 */
class PublicSupporterResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'reference_code' => $this->reference_code,
            'display_name' => $this->donor_name,
            'verified_amount' => number_format((float) $this->verified_amount, 2, '.', ''),
            'currency' => $this->currency,
            'category_name' => $this->expenseCategory?->name,
            'verified_at' => $this->verified_at?->toIso8601String(),
        ];
    }
}
