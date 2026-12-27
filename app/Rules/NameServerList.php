<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * The DNS servers of a domain: either none, or two to four different host names.
 */
class NameServerList implements ValidationRule
{
    private const MIN = 2;

    private const MAX = 4;

    /**
     * At most 253 characters; parts of a-z, digits and inner hyphens; the last part only of letters.
     *
     * The patterns and messages are also used by the registration form in the browser,
     * so the patterns must mean the same in PHP and JavaScript.
     */
    public const HOST_PATTERN = '^(?=.{1,253}$)(?:(?!-)[a-z0-9-]{1,63}(?<!-)\.)+[a-z]{2,63}$';

    /**
     * Anything that looks like an IPv4 or IPv6 address.
     */
    public const IP_PATTERN = '^(?:\d{1,3}(?:\.\d{1,3}){3}|[0-9a-f.]*:[0-9a-f.]*:[0-9a-f:.]*)$';

    public const MESSAGES = [
        'ip' => 'DNS server mora biti naziv hosta (npr. ns1.primer.rs), a ne IP adresa.',
        'host' => 'DNS server „:server“ nije ispravan naziv hosta (npr. ns1.primer.rs).',
        'duplicate' => 'DNS server „:server“ je naveden više puta.',
    ];

    /**
     * The form in which servers are checked and should be stored; empty form fields are dropped.
     *
     * @param  array<mixed>  $servers
     * @return list<mixed>
     */
    public static function normalize(array $servers): array
    {
        $servers = array_map(
            fn (mixed $server) => is_string($server) ? strtolower(trim($server)) : $server,
            $servers,
        );

        return array_values(array_filter($servers, fn (mixed $server) => $server !== null && $server !== ''));
    }

    /**
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            $fail('DNS serveri moraju da budu lista.');

            return;
        }

        $servers = self::normalize($value);
        $count = count($servers);

        if ($count !== 0 && ($count < self::MIN || $count > self::MAX)) {
            $fail('Unesite od 2 do 4 DNS servera ili nijedan.');
        }

        $seen = [];

        foreach ($servers as $index => $server) {
            if (! is_string($server)) {
                $fail('DNS server broj '.($index + 1).' mora da bude tekst.');
            } elseif (preg_match('/'.self::IP_PATTERN.'/D', $server)) {
                $fail(self::MESSAGES['ip']);
            } elseif (! preg_match('/'.self::HOST_PATTERN.'/D', $server)) {
                $fail(str_replace(':server', $server, self::MESSAGES['host']));
            } elseif (isset($seen[$server])) {
                $fail(str_replace(':server', $server, self::MESSAGES['duplicate']));
            } else {
                $seen[$server] = true;
            }
        }
    }
}
