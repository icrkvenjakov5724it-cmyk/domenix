<?php

namespace Tests\Unit;

use App\Rules\DomainLabel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DomainLabelTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function validLabels(): array
    {
        return [
            'letters' => ['alfapro'],
            'hyphen' => ['kafe-dunav'],
            'two characters' => ['a1'],
            '63 characters' => [str_repeat('a', 63)],
            'uppercase and surrounding spaces' => [' AlfaPro '],
            'double hyphen elsewhere' => ['abc--d'],
            'samo jedno' => ['a'],
        ];
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function invalidLabels(): array
    {
        $characters = 'Naziv domena sme da sadrži samo slova a–z, cifre i crticu.';
        $length = 'Naziv domena mora da ima od 2 do 63 znaka.';
        $hyphen = 'Naziv domena ne sme da počinje ni da se završava crticom.';

        return [
            'one character' => ['a', $length],
            '64 characters' => [str_repeat('a', 64), $length],
            'leading hyphen' => ['-alfa', $hyphen],
            'trailing hyphen' => ['alfa-', $hyphen],
            'hyphens in third and fourth place' => [
                'ab--cd',
                'Naziv domena ne sme da ima dve crtice na trećem i četvrtom mestu.',
            ],
            'letters outside a-z' => ['čačak', $characters],
            'inner space' => ['alfa pro', 'Naziv ne sme da sadrži razmak.'],
            'dot' => ['alfa.pro', $characters],
            'not a string' => [['alfa'], 'Naziv domena mora da bude tekst.'],
        ];
    }

    #[DataProvider('validLabels')]
    public function test_valid_label_passes(string $label): void
    {
        $this->assertSame([], $this->errorsFor($label));
    }

    #[DataProvider('invalidLabels')]
    public function test_invalid_label_fails(mixed $label, string $message): void
    {
        $this->assertSame([$message], $this->errorsFor($label));
    }

    public function test_label_is_trimmed_and_lowercased(): void
    {
        $this->assertSame('alfapro', DomainLabel::normalize(' AlfaPro '));
    }

    /**
     * @return list<string>
     */
    private function errorsFor(mixed $label): array
    {
        $errors = [];
        (new DomainLabel)->validate('label', $label, function (string $message) use (&$errors) {
            $errors[] = $message;
        });

        return $errors;
    }
}
