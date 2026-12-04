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
        $rawTxDate = $this->input('transaction_date');
        $normalizedTxDate = ($rawTxDate === '' || $rawTxDate === null) ? null : $rawTxDate;

        $rawRef = $this->input('donor_reference_number');
        $cleanRef = is_string($rawRef)
            ? trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $rawRef))
            : $rawRef;

        $this->merge([
            'donor_reference_number' => $cleanRef,
            'expense_category_id' => $normalizedCategory,
            'transaction_date' => $normalizedTxDate,
            'is_anonymous' => $this->boolean('is_anonymous'),
            'public_display_consent' => $this->boolean('public_display_consent'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $displayTimezone = trim((string) config('app.display_timezone', 'Asia/Manila')) ?: 'Asia/Manila';
        $todayInDisplayTimezone = now($displayTimezone)->toDateString();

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
            'donor_reference_number' => [
                'required',
                'string',
                'min:3',
                'max:120',
                'regex:/^(?=(?:.*[A-Za-z0-9]){3,})[A-Za-z0-9\s\-_.\/#]+$/',
            ],
            'transaction_date' => ['nullable', 'date', 'before_or_equal:'.$todayInDisplayTimezone],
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
            'donor_reference_number.regex' => 'Please enter the real transfer reference number from your receipt (at least 3 letters or numbers).',
            'transaction_date.before_or_equal' => 'Transaction date cannot be in the future.',
            'receipt.max' => 'Receipt file must be 5 MB or smaller.',
            'receipt.mimes' => 'Receipt must be a JPG, PNG, WebP image, or PDF document.',
        ];
    }
}
