<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\PreparesContactData;
use App\Models\RequestPartyRole;
use App\Rules\NameServerList;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRegistrationRequest extends CheckAvailabilityRequest
{
    use PreparesContactData;

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge(['years' => $this->input('years') ?? 1]);

        if (is_array($this->input('name_servers'))) {
            $this->merge(['name_servers' => NameServerList::normalize($this->input('name_servers'))]);
        }

        if (is_array($this->input('parties'))) {
            $this->merge(['parties' => array_map(function (mixed $party) {
                if (is_array($party) && is_array($party['new'] ?? null)) {
                    $party['new'] = $this->withoutHiddenCompanyFields($party['new']);
                }

                return $party;
            }, $this->input('parties'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'years' => ['integer', 'between:1,10'],
            'name_servers' => ['nullable', new NameServerList],
            'parties' => ['required', 'array'],
            'parties.*' => ['array'],
            'parties.*.contact_id' => [
                'bail',
                'nullable',
                'required_without:parties.*.new',
                'prohibits:parties.*.new',
                'integer',
                'distinct',
                Rule::exists('contacts', 'id')->where('customer_id', $this->user()->customer_id),
            ],
            'parties.*.new' => ['nullable', 'array'],
            // Only parties that are new contacts have these fields.
            ...array_map(
                fn (array $rules) => ['exclude_without:parties.*.new', ...$rules],
                $this->contactRules('parties.*.new.'),
            ),
            'parties.*.roles' => ['required', 'array'],
            'parties.*.roles.*' => ['required', Rule::in(array_keys(RequestPartyRole::ROLE_LABELS))],
        ];
    }

    /**
     * Every role must be assigned exactly once.
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('parties')) {
                return;
            }

            $assigned = data_get($this->all(), 'parties.*.roles.*', []);

            foreach (RequestPartyRole::ROLE_LABELS as $role => $label) {
                $count = count(array_keys($assigned, $role, true));

                if ($count === 0) {
                    $validator->errors()->add('parties', "Uloga „{$label}“ nije dodeljena nijednom učesniku.");
                } elseif ($count > 1) {
                    $validator->errors()->add('parties', "Uloga „{$label}“ je dodeljena više puta.");
                }
            }
        }];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            ...$this->contactMessages('parties.*.new.'),
            'years.*' => 'Period registracije mora da bude ceo broj od 1 do 10 godina.',
            'parties.required' => 'Navedite učesnike zahteva.',
            'parties.array' => 'Učesnici moraju da budu lista.',
            'parties.*.array' => 'Podaci o učesniku nisu ispravni.',
            'parties.*.contact_id.required_without' => 'Izaberite postojeći kontakt ili unesite novi.',
            'parties.*.contact_id.prohibits' => 'Učesnik može da bude ili postojeći ili novi kontakt, ne oba.',
            'parties.*.contact_id.distinct' => 'Isti kontakt je naveden više puta; dodelite mu sve uloge odjednom.',
            'parties.*.contact_id.*' => 'Izabrani kontakt ne postoji u vašem imeniku.',
            'parties.*.new.array' => 'Podaci o novom kontaktu nisu ispravni.',
            'parties.*.roles.required' => 'Svaki učesnik mora da ima bar jednu ulogu.',
            'parties.*.roles.array' => 'Uloge učesnika moraju da budu lista.',
            'parties.*.roles.*.*' => 'Izabrana uloga ne postoji.',
        ];
    }

    /**
     * Get the field names used in error messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->contactAttributes('parties.*.new.');
    }
}
