<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesExtensionName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DomainExtensionUpdateRequest extends FormRequest
{
    use NormalizesExtensionName;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:63',
                self::NAME_FORMAT,
                Rule::unique('domain_extensions', 'name')->ignore($this->route('domain_extension')),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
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
            'name.required' => 'Unesite naziv ekstenzije.',
            'name.max' => 'Naziv može da ima najviše :max znakova.',
            'name.regex' => self::NAME_FORMAT_MESSAGE,
            'name.unique' => 'Ekstenzija sa tim nazivom već postoji.',
            'description.max' => 'Opis može da ima najviše :max znakova.',
            'is_active.*' => 'Stanje ekstenzije nije ispravno.',
        ];
    }
}
