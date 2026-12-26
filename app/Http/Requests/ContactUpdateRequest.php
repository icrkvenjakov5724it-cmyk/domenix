<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A client always works with their own customer, whatever the form sends.
     */
    protected function prepareForValidation(): void
    {
        if ($this->user()?->isClient()) {
            $this->merge(['customer_id' => $this->user()->customer_id]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'type' => ['required', 'in:individual,company'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'company_name' => ['nullable', 'string'],
            'registration_number' => ['nullable', 'string', 'max:20'],
            'street' => ['required', 'string'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:20'],
            'country' => ['required', 'string', 'max:2'],
            'email' => ['required', 'email'],
            'phone' => ['required', 'string', 'max:30'],
            'updated_by' => ['nullable'],
        ];
    }
}
