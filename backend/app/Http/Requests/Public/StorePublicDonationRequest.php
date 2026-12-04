<?php

namespace App\Http\Requests\Public;

use App\Models\ExpenseCategory;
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
        $rawCategory = $this->input('expense_category_id');
        $normalizedCategory = ($rawCategory === '' || $rawCategory === null || $rawCategory === 'general')
            ? null
            : $rawCategory;

        $this->merge([
            'expense_category_id' => $normalizedCategory,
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
            'expense_category_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null) {
                        return;
                    }

                    $isPublicCategory = ExpenseCategory::query()
                        ->whereKey((int) $value)
                        ->withPublicExpenses()
                        ->exists();

                    if (! $isPublicCategory) {
                        $fail('Please select a valid graduation expense category or choose Where needed most.');
                    }
                },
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
