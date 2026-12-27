<?php

namespace App\Http\Requests;

use App\Rules\DomainLabel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckAvailabilityRequest extends FormRequest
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
        if (is_string($this->input('label'))) {
            $this->merge(['label' => DomainLabel::normalize($this->input('label'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'label' => ['required', new DomainLabel],
            'domain_extension_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('domain_extensions', 'id')->where('is_active', true),
            ],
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
            'label.required' => 'Unesite naziv domena.',
            'domain_extension_id.required' => 'Izaberite ekstenziju.',
            'domain_extension_id.*' => 'Izabrana ekstenzija ne postoji ili nije aktivna.',
        ];
    }
}
