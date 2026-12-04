<?php

namespace App\Http\Resources;

use App\Models\SiteSetting;
use App\Services\ReceiptStorageService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SiteSetting
 */
class PublicSiteSettingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'site_title' => $this->site_title,
            'tagline' => $this->tagline,
            'owner_display_name' => $this->owner_display_name,
            'story_title' => $this->story_title,
            'story_body' => $this->story_body,
            'portrait_url' => app(ReceiptStorageService::class)->publicMediaUrl($this->portrait_path),
            'goal_amount' => bcadd((string) $this->goal_amount, '0', 2),
            'currency' => $this->currency,
            'contact_email' => $this->contact_email,
            'contact_note' => $this->contact_note,
            'privacy_policy' => $this->privacy_policy,
            'donation_policy' => $this->donation_policy,
        ];
    }
}
