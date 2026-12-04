<?php

namespace App\Http\Requests\Admin;

use App\Enums\ExpenseStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() === true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('is_public')) {
            $merged['is_public'] = $this->boolean('is_public');
        }
        if ($this->has('proof_is_public')) {
            $merged['proof_is_public'] = $this->boolean('proof_is_public');
        }
        if ($this->has('remove_proof')) {
            $merged['remove_proof'] = $this->boolean('remove_proof');
        }
        foreach (['description', 'actual_amount', 'incurred_at'] as $nullableField) {
            if ($this->has($nullableField) && $this->input($nullableField) === '') {
                $merged[$nullableField] = null;
            }
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'title' => ['required', 'string', 'min:2', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'planned_amount' => ['required', 'numeric', 'min:0', 'max:9999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'actual_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'status' => ['required', Rule::enum(ExpenseStatus::class)],
            'incurred_at' => ['nullable', 'date'],
            'is_public' => ['boolean'],
            'proof' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf'],
            'proof_is_public' => ['boolean'],
            'remove_proof' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'proof.max' => 'Supporting proof file must be 5 MB or smaller.',
            'proof.mimes' => 'Supporting proof must be a JPG, PNG, WebP image, or PDF document.',
        ];
    }
}
