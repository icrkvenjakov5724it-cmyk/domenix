<?php

namespace App\Http\Requests;

use App\Services\RenewalCalculator;
use Illuminate\Foundation\Http\FormRequest;

class StoreRenewalRequest extends FormRequest
{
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
            'years' => ['bail', 'required', 'integer', 'between:'.RenewalCalculator::MIN_YEARS.','.RenewalCalculator::MAX_YEARS],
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
            'years.required' => 'Izaberite period produženja.',
            'years.*' => RenewalCalculator::INVALID_YEARS,
        ];
    }
}
