<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\PreparesContactData;
use App\Rules\NameServerList;
use App\Services\RequestCorrector;
use Illuminate\Foundation\Http\FormRequest;

/**
 * An operator's correction: "parties" has the contact fields of every party of the request, by its id.
 */
class CorrectRequestRequest extends FormRequest
{
    use PreparesContactData;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // There is no point in reporting mistakes in a form that can no longer be saved.
        app(RequestCorrector::class)->ensureAllowed($this->route('domainRequest'));

        if (is_array($this->input('parties'))) {
            $this->merge(['parties' => array_map(
                fn (mixed $party) => is_array($party) ? $this->withoutHiddenCompanyFields($party) : $party,
                $this->input('parties'),
            )]);
        }

        if (is_array($this->input('name_servers'))) {
            $this->merge(['name_servers' => NameServerList::normalize($this->input('name_servers'))]);
        }

        // Browsers send a line break as two characters, but count it as one towards maxlength.
        if (is_string($this->input('note'))) {
            $this->merge(['note' => str_replace("\r\n", "\n", $this->input('note'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $rules = [
            'name_servers' => ['present', new NameServerList],
            'note' => ['nullable', 'string', 'max:1000'],
        ];

        foreach ($this->partyIds() as $id) {
            $rules["parties.{$id}"] = ['required', 'array'];
            $rules += $this->contactRules("parties.{$id}.");
        }

        return $rules;
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];

        foreach ($this->partyIds() as $id) {
            $messages += $this->contactMessages("parties.{$id}.");
        }

        return $messages;
    }

    /**
     * Get the field names used in error messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = ['name_servers' => 'DNS serveri', 'note' => 'Napomena'];

        foreach ($this->partyIds() as $id) {
            $attributes["parties.{$id}"] = 'Učesnik';
            $attributes += $this->contactAttributes("parties.{$id}.");
        }

        return $attributes;
    }

    /**
     * @return list<int>
     */
    private function partyIds(): array
    {
        return $this->route('domainRequest')->requestParties->modelKeys();
    }
}
