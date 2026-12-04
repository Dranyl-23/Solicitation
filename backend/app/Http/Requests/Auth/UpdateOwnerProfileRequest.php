<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOwnerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $user = $this->user();
        $userId = $user?->getKey();
        $currentEmail = strtolower(trim((string) ($user?->email ?? '')));
        $requestedEmail = strtolower(trim((string) $this->input('email', '')));
        $isChangingEmail = $requestedEmail !== '' && $requestedEmail !== $currentEmail;

        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:191', "unique:users,email,{$userId}"],
        ];

        if ($isChangingEmail) {
            $rules['current_password'] = ['required', 'string', 'current_password:web'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Please enter your current password to confirm changing your owner login email.',
            'current_password.current_password' => 'Your current password is incorrect.',
        ];
    }
}
