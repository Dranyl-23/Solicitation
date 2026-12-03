<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'site_title' => ['required', 'string', 'min:2', 'max:160'],
            'tagline' => ['nullable', 'string', 'max:280'],
            'owner_display_name' => ['nullable', 'string', 'max:120'],
            'story_title' => ['nullable', 'string', 'max:180'],
            'story_body' => ['nullable', 'string', 'max:25000'],
            'goal_amount' => ['required', 'numeric', 'min:1', 'max:9999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'contact_email' => ['nullable', 'email:rfc', 'max:191'],
            'contact_note' => ['nullable', 'string', 'max:1000'],
            'privacy_policy' => ['nullable', 'string', 'max:25000'],
            'donation_policy' => ['nullable', 'string', 'max:25000'],
            'portrait' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp'],
            'remove_portrait' => ['nullable', 'boolean'],
        ];
    }
}
