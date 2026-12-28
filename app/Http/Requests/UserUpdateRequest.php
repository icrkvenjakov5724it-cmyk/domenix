<?php

namespace App\Http\Requests;

class UserUpdateRequest extends UserStoreRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Empty when the password stays the same.
            'password' => ['required_with:password_confirmation', 'nullable', 'string', 'min:8', 'confirmed'],
        ];
    }
}
