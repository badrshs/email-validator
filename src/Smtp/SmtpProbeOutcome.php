<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Smtp;

final class SmtpProbeOutcome
{
    public function __construct(
        public readonly int $code,
        public readonly string $message,
        public readonly string $mxHost,
        public readonly bool $isCatchAll,
    ) {
    }
}
