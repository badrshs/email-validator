<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Steps;

use Badrshs\EmailValidator\DTO\StepResult;
use Badrshs\EmailValidator\Enums\StepName;
use Egulias\EmailValidator\EmailValidator as EguliasValidator;
use Egulias\EmailValidator\Validation\RFCValidation;

final class SyntaxChecker
{
    public function check(string $email): StepResult
    {
        $validator = new EguliasValidator();

        if ($validator->isValid($email, new RFCValidation())) {
            $normalized = $this->normalize($email);

            return new StepResult(
                StepName::Syntax,
                true,
                "Syntax valid — normalized: {$normalized}",
                ['normalized' => $normalized],
            );
        }

        $reason = $validator->getError()?->description() ?? 'invalid email address';

        return new StepResult(StepName::Syntax, false, "Syntax invalid — {$reason}");
    }

    /**
     * Best-effort normalization: trims whitespace and lowercases the domain.
     * Unlike Python's `email-validator`, egulias/email-validator has no IDNA/NFC
     * normalization API, so this is not a full equivalent.
     */
    private function normalize(string $email): string
    {
        $email = trim($email);
        $atPos = strrpos($email, '@');

        if ($atPos === false) {
            return $email;
        }

        $local = substr($email, 0, $atPos);
        $domain = strtolower(substr($email, $atPos + 1));

        return "{$local}@{$domain}";
    }
}
