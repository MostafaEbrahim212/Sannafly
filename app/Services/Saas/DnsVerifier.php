<?php

namespace App\Services\Saas;

class DnsVerifier
{
    public function hasTxtRecord(string $domain, string $expectedToken): bool
    {
        if (! function_exists('dns_get_record')) {
            return false;
        }

        $records = @dns_get_record($domain, DNS_TXT);
        if (! is_array($records)) {
            return false;
        }

        foreach ($records as $record) {
            if (isset($record['txt']) && str_contains((string) $record['txt'], $expectedToken)) {
                return true;
            }
        }

        return false;
    }
}
