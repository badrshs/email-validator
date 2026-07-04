<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Steps;

use Badrshs\EmailValidator\DTO\StepResult;
use Badrshs\EmailValidator\Enums\StepName;
use Badrshs\EmailValidator\Support\SuppressesDnsWarnings;

final class MxChecker
{
    use SuppressesDnsWarnings;

    public function check(string $domain): StepResult
    {
        $records = $this->withoutDnsWarnings(static fn () => dns_get_record($domain, DNS_MX));

        if ($records === false) {
            return new StepResult(StepName::Mx, false, "MX lookup failed for '{$domain}'");
        }

        if ($records === []) {
            return new StepResult(StepName::Mx, false, "No MX records for '{$domain}' (NoAnswer)");
        }

        // PHP's dns_get_record() doesn't guarantee priority order.
        usort($records, static fn (array $a, array $b) => $a['pri'] <=> $b['pri']);

        $details = array_map(
            static fn (array $record) => [
                'priority' => $record['pri'],
                'host' => rtrim($record['target'], '.'),
            ],
            $records,
        );

        return new StepResult(
            StepName::Mx,
            true,
            'Found ' . count($details) . " MX record(s) for '{$domain}'",
            ['mx_records' => $details],
        );
    }
}
