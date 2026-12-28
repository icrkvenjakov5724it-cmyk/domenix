<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Browsers send a line break as two characters, but count it as one towards maxlength.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('rejection_reason'))) {
            $this->merge(['rejection_reason' => str_replace("\r\n", "\n", $this->input('rejection_reason'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'rejection_reason' => ['bail', 'required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Unesite obrazloženje odbijanja.',
            'rejection_reason.string' => 'Obrazloženje nije ispravno.',
            'rejection_reason.min' => 'Obrazloženje mora da ima najmanje :min znakova.',
            'rejection_reason.max' => 'Obrazloženje može da ima najviše :max znakova.',
        ];
    }
}
