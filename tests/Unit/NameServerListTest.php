<?php

namespace Tests\Unit;

use App\Rules\NameServerList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NameServerListTest extends TestCase
{
    /**
     * @return array<string, array{array<mixed>}>
     */
    public static function validLists(): array
    {
        return [
            'none' => [[]],
            'only empty fields' => [['', null]],
            'two' => [['ns1.alfapro.rs', 'ns2.alfapro.rs']],
            'three' => [['ns1.alfapro.rs', 'ns2.alfapro.rs', 'ns3.alfapro.rs']],
            'four' => [['ns1.alfapro.rs', 'ns2.alfapro.rs', 'ns3.alfapro.rs', 'ns-4.alfa-pro.co.rs']],
        ];
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function invalidLists(): array
    {
        $count = 'Unesite od 2 do 4 DNS servera ili nijedan.';
        $host = fn (string $server) => "DNS server „{$server}“ nije ispravan naziv hosta (npr. ns1.primer.rs).";
        $ip = 'DNS server mora biti naziv hosta (npr. ns1.primer.rs), a ne IP adresa.';
        $tooLong = implode('.', array_fill(0, 4, str_repeat('a', 63)));

        return [
            'one' => [['ns1.alfapro.rs'], $count],
            'five' => [array_map(fn (int $i) => "ns{$i}.alfapro.rs", range(1, 5)), $count],
            'duplicate in different case' => [
                ['ns1.alfapro.rs', 'NS1.Alfapro.RS'],
                'DNS server „ns1.alfapro.rs“ je naveden više puta.',
            ],
            'no dot' => [['ns1', 'ns2.alfapro.rs'], $host('ns1')],
            'leading hyphen in a part' => [['ns1.-alfapro.rs', 'ns2.alfapro.rs'], $host('ns1.-alfapro.rs')],
            'empty part' => [['ns1..rs', 'ns2.alfapro.rs'], $host('ns1..rs')],
            'invalid character' => [['ns_1.alfapro.rs', 'ns2.alfapro.rs'], $host('ns_1.alfapro.rs')],
            'IPv4 address' => [['192.168.1.1', 'ns2.alfapro.rs'], $ip],
            'IPv6 address' => [['2001:db8::1', 'ns2.alfapro.rs'], $ip],
            'digits in the last part' => [['ns1.primer.123', 'ns2.alfapro.rs'], $host('ns1.primer.123')],
            'last part of one letter' => [['ns1.primer.r', 'ns2.alfapro.rs'], $host('ns1.primer.r')],
            'over 253 characters' => [[$tooLong, 'ns2.alfapro.rs'], $host($tooLong)],
            'not a string' => [['ns1.alfapro.rs', ['x']], 'DNS server broj 2 mora da bude tekst.'],
            'not a list' => ['ns1.alfapro.rs', 'DNS serveri moraju da budu lista.'],
        ];
    }

    /**
     * @param  array<mixed>  $servers
     */
    #[DataProvider('validLists')]
    public function test_valid_list_passes(array $servers): void
    {
        $this->assertSame([], $this->errorsFor($servers));
    }

    #[DataProvider('invalidLists')]
    public function test_invalid_list_fails(mixed $servers, string $message): void
    {
        $this->assertSame([$message], $this->errorsFor($servers));
    }

    public function test_every_invalid_server_is_named(): void
    {
        $errors = $this->errorsFor(['ns1', 'ns2.alfapro.rs', 'ns3']);

        $this->assertCount(2, $errors);
        $this->assertStringContainsString('„ns1“', $errors[0]);
        $this->assertStringContainsString('„ns3“', $errors[1]);
    }

    public function test_servers_are_trimmed_lowercased_and_empty_ones_dropped(): void
    {
        $this->assertSame(
            ['ns1.alfapro.rs', 'ns2.alfapro.rs'],
            NameServerList::normalize([' NS1.alfapro.rs ', '', null, 'ns2.alfapro.rs']),
        );
    }

    /**
     * @return list<string>
     */
    private function errorsFor(mixed $servers): array
    {
        $errors = [];
        (new NameServerList)->validate('name_servers', $servers, function (string $message) use (&$errors) {
            $errors[] = $message;
        });

        return $errors;
    }
}
