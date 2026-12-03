<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePublicDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_anonymous' => $this->boolean('is_anonymous'),
            'public_display_consent' => $this->boolean('public_display_consent'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Hidden anti-spam honeypot field — legitimate human forms leave this empty.
            'website' => ['nullable', 'string', 'max:0'],
            'submitted_amount' => [
                'required',
                'numeric',
                'min:1',
                'max:9999999.99',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],
            'payment_method_id' => [
                'required',
                'integer',
                Rule::exists('payment_methods', 'id')->where(fn ($q) => $q->where('is_active', true)),
            ],
            'donor_reference_number' => ['required', 'string', 'min:3', 'max:120'],
            'receipt' => [
                'required',
                'file',
                'max:5120',
                'mimes:jpg,jpeg,png,webp,pdf',
            ],
            'donor_name' => ['nullable', 'string', 'max:160'],
            'donor_email' => ['nullable', 'email:rfc', 'max:191'],
            'donor_message' => ['nullable', 'string', 'max:1000'],
            'is_anonymous' => ['boolean'],
            'public_display_consent' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'website.max' => 'Unable to accept this submission.',
            'submitted_amount.regex' => 'Please enter a valid PHP amount with up to two decimal places.',
            'payment_method_id.exists' => 'Please select an active payment method.',
            'receipt.max' => 'Receipt file must be 5 MB or smaller.',
            'receipt.mimes' => 'Receipt must be a JPG, PNG, WebP image, or PDF document.',
        ];
    }
}
