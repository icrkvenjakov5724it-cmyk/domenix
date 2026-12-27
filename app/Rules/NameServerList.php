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
            } elseif (! $this->isHostName($server)) {
                $fail("DNS server „{$server}“ nije ispravan naziv hosta (npr. ns1.primer.rs).");
            } elseif (isset($seen[$server])) {
                $fail("DNS server „{$server}“ je naveden više puta.");
            } else {
                $seen[$server] = true;
            }
        }
    }

    private function isHostName(string $server): bool
    {
        $parts = explode('.', $server);

        if (strlen($server) > 253 || count($parts) < 2) {
            return false;
        }

        foreach ($parts as $part) {
            if (! preg_match('/^(?!-)[a-z0-9-]{1,63}(?<!-)$/D', $part)) {
                return false;
            }
        }

        // A numeric last part means an IP address, not a host name.
        return ! ctype_digit(end($parts));
    }
}
