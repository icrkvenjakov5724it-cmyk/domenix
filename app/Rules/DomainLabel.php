<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A domain name without its extension, e.g. "alfapro" in alfapro.rs.
 */
class DomainLabel implements ValidationRule
{
    /**
     * The form in which labels are checked and should be stored.
     */
    public static function normalize(string $label): string
    {
        return strtolower(trim($label));
    }

    /**
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Naziv domena mora da bude tekst.');

            return;
        }

        $label = self::normalize($value);

        if (preg_match('/\s/u', $label)) {
            $fail('Naziv ne sme da sadrži razmak.');
        } elseif (! preg_match('/^[a-z0-9-]*$/D', $label)) {
            $fail('Naziv domena sme da sadrži samo slova a–z, cifre i crticu.');
        } elseif (strlen($label) < 2 || strlen($label) > 63) {
            $fail('Naziv domena mora da ima od 2 do 63 znaka.');
        } elseif (str_starts_with($label, '-') || str_ends_with($label, '-')) {
            $fail('Naziv domena ne sme da počinje ni da se završava crticom.');
        } elseif (substr($label, 2, 2) === '--') {
            $fail('Naziv domena ne sme da ima dve crtice na trećem i četvrtom mestu.');
        }
    }
}
