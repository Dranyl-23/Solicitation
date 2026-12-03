<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VerifyDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'verified_amount' => [
                'nullable',
                'numeric',
                'min:0.01',
                'max:9999999.99',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],
            'owner_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
