<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Steps;

use Badrshs\EmailValidator\DTO\StepResult;
use Badrshs\EmailValidator\Enums\StepName;
use Badrshs\EmailValidator\Support\SuppressesDnsWarnings;

final class DnsChecker
{
    use SuppressesDnsWarnings;

    public function check(string $domain): StepResult
    {
        $aRecords = $this->resolve($domain, DNS_A, 'ip');
        if ($aRecords !== null) {
            return new StepResult(
                StepName::Dns,
                true,
                "Domain '{$domain}' resolves — " . count($aRecords) . ' A record(s)',
                ['a_records' => $aRecords],
            );
        }

        $aaaaRecords = $this->resolve($domain, DNS_AAAA, 'ipv6');
        if ($aaaaRecords !== null) {
            return new StepResult(
                StepName::Dns,
                true,
                "Domain '{$domain}' resolves — " . count($aaaaRecords) . ' AAAA record(s)',
                ['aaaa_records' => $aaaaRecords],
            );
        }

        // PHP's DNS functions don't distinguish NXDOMAIN/no-answer/timeout the way
        // dnspython's exceptions do. Best-effort: no NS records either -> treat as
        // nonexistent domain, otherwise report no A/AAAA records.
        if ($this->withoutDnsWarnings(static fn () => checkdnsrr($domain, 'NS')) === false) {
            return new StepResult(StepName::Dns, false, "Domain '{$domain}' does not exist (NXDOMAIN)");
        }

        return new StepResult(StepName::Dns, false, "Domain '{$domain}' has no A/AAAA records");
    }

    /**
     * @return list<string>|null
     */
    private function resolve(string $domain, int $type, string $field): ?array
    {
        $records = $this->withoutDnsWarnings(static fn () => dns_get_record($domain, $type));

        if ($records === false || $records === []) {
            return null;
        }

        $values = array_values(array_filter(array_map(
            static fn (array $record) => $record[$field] ?? null,
            $records,
        )));

        return $values === [] ? null : $values;
    }
}
