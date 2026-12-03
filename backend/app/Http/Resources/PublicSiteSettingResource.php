<?php

namespace App\Http\Resources;

use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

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
            'portrait_url' => $this->portrait_path
                ? Storage::disk('public')->url($this->portrait_path)
                : null,
            'goal_amount' => number_format((float) $this->goal_amount, 2, '.', ''),
            'currency' => $this->currency,
            'contact_email' => $this->contact_email,
            'contact_note' => $this->contact_note,
            'privacy_policy' => $this->privacy_policy,
            'donation_policy' => $this->donation_policy,
        ];
    }
}
