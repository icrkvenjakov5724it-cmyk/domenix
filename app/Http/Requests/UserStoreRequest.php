<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower($this->input('email'))]);
        }

        // The form only hides the customer, so its old value would still be saved.
        if ($this->input('role') !== 'client') {
            $this->merge(['customer_id' => null]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($this->route('user'))],
            'role' => ['required', Rule::in(array_keys(User::ROLE_LABELS))],
            'customer_id' => ['bail', 'required_if:role,client', 'nullable', 'integer', 'exists:customers,id'],
            'is_active' => ['required', 'boolean'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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
            'name.required' => 'Unesite ime i prezime.',
            'name.max' => 'Ime i prezime može da ima najviše :max znakova.',
            'email.required' => 'Unesite e-mail adresu.',
            'email.email' => 'Unesite ispravnu e-mail adresu.',
            'email.max' => 'E-mail adresa može da ima najviše :max znakova.',
            'email.unique' => 'Nalog sa tom e-mail adresom već postoji.',
            'role.*' => 'Izaberite ulogu.',
            'customer_id.*' => 'Izaberite naručioca.',
            'is_active.*' => 'Stanje naloga nije ispravno.',
            'password.required' => 'Unesite lozinku.',
            'password.required_with' => 'Unesite lozinku.',
            'password.min' => 'Lozinka mora da ima najmanje :min znakova.',
            'password.confirmed' => 'Lozinka i potvrda lozinke se ne poklapaju.',
        ];
    }
}
