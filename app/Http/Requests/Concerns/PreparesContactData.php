<?php

namespace App\Http\Requests\Concerns;

/**
 * Shared by the form requests for creating and updating contacts.
 */
trait PreparesContactData
{
    protected function prepareForValidation(): void
    {
        // A client always works with their own customer, whatever the form sends.
        if ($this->user()?->isClient()) {
            $this->merge(['customer_id' => $this->user()->customer_id]);
        }

        // The form only hides the company fields, so their old values would still be saved.
        if ($this->input('type') === 'individual') {
            $this->merge(['company_name' => null, 'registration_number' => null]);
        }
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_id.*' => 'Izaberite naručioca.',
            'type.*' => 'Izaberite tip lica.',
            'company_name.required_if' => 'Za pravno lice naziv firme je obavezan.',
            'registration_number.required_if' => 'Za pravno lice matični ili drugi identifikacioni broj je obavezan.',
            'required' => 'Polje „:attribute“ je obavezno.',
            'max' => 'Polje „:attribute“ može da ima najviše :max znakova.',
            'string' => 'Polje „:attribute“ mora da bude tekst.',
            'email' => 'Unesite ispravnu e-adresu.',
        ];
    }

    /**
     * Get the field names used in error messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'first_name' => 'Ime',
            'last_name' => 'Prezime',
            'company_name' => 'Naziv firme',
            'registration_number' => 'Matični ili drugi identifikacioni broj',
            'street' => 'Ulica i broj',
            'city' => 'Grad',
            'postal_code' => 'Poštanski broj',
            'country' => 'Država',
            'email' => 'E-adresa',
            'phone' => 'Telefon',
        ];
    }
}
