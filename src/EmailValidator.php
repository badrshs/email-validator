<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator;

use Badrshs\EmailValidator\Config\ValidatorConfig;
use Badrshs\EmailValidator\DTO\BulkResult;
use Badrshs\EmailValidator\DTO\StepResult;
use Badrshs\EmailValidator\DTO\ValidationResult;
use Badrshs\EmailValidator\Enums\Placement;
use Badrshs\EmailValidator\Enums\ValidationStatus;
use Badrshs\EmailValidator\Steps\DnsChecker;
use Badrshs\EmailValidator\Steps\MxChecker;
use Badrshs\EmailValidator\Steps\SmtpChecker;
use Badrshs\EmailValidator\Steps\SyntaxChecker;
use Badrshs\EmailValidator\Support\EmailRangeGenerator;

final class EmailValidator
{
    private readonly SmtpChecker $smtpChecker;

    public function __construct(
        private readonly ValidatorConfig $config = new ValidatorConfig(),
        private readonly SyntaxChecker $syntaxChecker = new SyntaxChecker(),
        private readonly DnsChecker $dnsChecker = new DnsChecker(),
        private readonly MxChecker $mxChecker = new MxChecker(),
        ?SmtpChecker $smtpChecker = null,
    ) {
        $this->smtpChecker = $smtpChecker ?? new SmtpChecker($this->config);
    }

    public function validate(string $email): ValidationResult
    {
        $steps = [];

        $syntax = $this->syntaxChecker->check($email);
        $steps[] = $syntax;
        if (!$syntax->passed) {
            return new ValidationResult($email, false, ValidationStatus::Invalid, $steps);
        }

        $domain = substr($email, strrpos($email, '@') + 1);

        $dns = $this->dnsChecker->check($domain);
        $steps[] = $dns;
        if (!$dns->passed) {
            return new ValidationResult($email, false, ValidationStatus::Invalid, $steps);
        }

        $mx = $this->mxChecker->check($domain);
        $steps[] = $mx;
        if (!$mx->passed) {
            return new ValidationResult($email, false, ValidationStatus::Invalid, $steps);
        }

        $mxHosts = array_column($mx->details['mx_records'] ?? [], 'host');

        $smtp = $this->smtpChecker->check($email, $mxHosts);
        $steps[] = $smtp;

        [$isValid, $status] = $this->deriveFinalStatus($smtp);

        return new ValidationResult($email, $isValid, $status, $steps);
    }

    /**
     * @param list<string> $emails
     */
    public function validateMany(array $emails): BulkResult
    {
        $results = [];
        $counters = ['valid' => 0, 'invalid' => 0, 'inconclusive' => 0];

        foreach ($emails as $email) {
            $result = $this->validate($email);
            $results[] = $result;
            $counters[$result->status->value]++;
        }

        return new BulkResult(
            $results,
            count($emails),
            $counters['valid'],
            $counters['invalid'],
            $counters['inconclusive'],
        );
    }

    public function validateRange(
        string $baseEmail,
        int $start,
        int $end,
        Placement|string $placement = Placement::Append,
    ): BulkResult {
        $placement = is_string($placement) ? Placement::from($placement) : $placement;
        $emails = EmailRangeGenerator::generate($baseEmail, $start, $end, $placement);

        return $this->validateMany($emails);
    }

    /**
     * @return array{0: bool, 1: ValidationStatus}
     */
    private function deriveFinalStatus(StepResult $smtp): array
    {
        if (!$smtp->passed) {
            return [false, ValidationStatus::Invalid];
        }

        if (($smtp->details['catch_all'] ?? false) === true) {
            return [true, ValidationStatus::Inconclusive];
        }

        if (in_array($smtp->details['code'] ?? null, [252, 450, 451], true)) {
            return [true, ValidationStatus::Inconclusive];
        }

        return [true, ValidationStatus::Valid];
    }
}
