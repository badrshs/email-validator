<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Smtp;

final class SmtpResponse
{
    /** @param list<string> $lines */
    public function __construct(
        public readonly int $code,
        public readonly string $message,
        public readonly array $lines = [],
    ) {
    }
}
