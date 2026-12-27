<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Facades\Validator;

/**
 * Shared by the form requests that accept contact data.
 *
 * The prefix is used where the contact is nested in other data, e.g. "parties.*.new.".
 */
trait PreparesContactData
{
    protected function prepareForValidation(): void
    {
        // A client always works with their own customer, whatever the form sends.
        if ($this->user()?->isClient()) {
            $this->merge(['customer_id' => $this->user()->customer_id]);
        }

        $this->merge($this->withoutHiddenCompanyFields($this->only('type')));
    }

    /**
     * The form only hides the company fields, so their old values would still be saved.
     *
     * @param  array<string, mixed>  $contact
     * @return array<string, mixed>
     */
    protected function withoutHiddenCompanyFields(array $contact): array
    {
        return ($contact['type'] ?? null) === 'individual'
            ? [...$contact, 'company_name' => null, 'registration_number' => null]
            : $contact;
    }

    /**
     * Rules for the contact's own fields, without the customer.
     *
     * @return array<string, list<string>>
     */
    protected function contactRules(string $prefix = ''): array
    {
        return [
            "{$prefix}type" => ['required', 'in:individual,company'],
            "{$prefix}first_name" => ['required', 'string', 'max:100'],
            "{$prefix}last_name" => ['required', 'string', 'max:100'],
            "{$prefix}company_name" => ["required_if:{$prefix}type,company", 'nullable', 'string', 'max:255'],
            "{$prefix}registration_number" => ["required_if:{$prefix}type,company", 'nullable', 'string', 'max:20'],
            "{$prefix}street" => ['required', 'string', 'max:255'],
            "{$prefix}city" => ['required', 'string', 'max:100'],
            "{$prefix}postal_code" => ['required', 'string', 'max:20'],
            "{$prefix}country" => ['required', 'string', 'max:2'],
            "{$prefix}email" => ['required', 'email', 'max:255'],
            "{$prefix}phone" => ['required', 'string', 'max:30'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->contactMessages();
    }

    /**
     * @return array<string, string>
     */
    protected function contactMessages(string $prefix = ''): array
    {
        return [
            'customer_id.*' => 'Izaberite naručioca.',
            "{$prefix}type.*" => 'Izaberite tip lica.',
            "{$prefix}company_name.required_if" => 'Za pravno lice naziv firme je obavezan.',
            "{$prefix}registration_number.required_if" => 'Za pravno lice matični ili drugi identifikacioni broj je obavezan.',
            'required' => 'Polje „:attribute“ je obavezno.',
            'max' => 'Polje „:attribute“ može da ima najviše :max znakova.',
            'string' => 'Polje „:attribute“ mora da bude tekst.',
            'email' => 'Unesite ispravnu e-adresu.',
        ];
    }

    /**
     * Messages for the checks that a form makes in the browser, the same as the server would give.
     *
     * @return array{required: array<string, string>, email: string}
     */
    public function browserMessages(): array
    {
        $firstErrors = fn (?string $type) => array_map(
            fn (array $messages) => $messages[0],
            Validator::make(
                ['type' => $type],
                $this->contactRules(),
                $this->contactMessages(),
                $this->contactAttributes(),
            )->errors()->getMessages(),
        );

        return [
            // The company fields are required only for companies.
            'required' => [...$firstErrors(null), ...$firstErrors('company')],
            'email' => $this->contactMessages()['email'],
        ];
    }

    /**
     * Get the field names used in error messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->contactAttributes();
    }

    /**
     * @return array<string, string>
     */
    protected function contactAttributes(string $prefix = ''): array
    {
        return [
            "{$prefix}first_name" => 'Ime',
            "{$prefix}last_name" => 'Prezime',
            "{$prefix}company_name" => 'Naziv firme',
            "{$prefix}registration_number" => 'Matični ili drugi identifikacioni broj',
            "{$prefix}street" => 'Ulica i broj',
            "{$prefix}city" => 'Grad',
            "{$prefix}postal_code" => 'Poštanski broj',
            "{$prefix}country" => 'Država',
            "{$prefix}email" => 'E-adresa',
            "{$prefix}phone" => 'Telefon',
        ];
    }
}
