<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Exceptions;

final class SmtpNegativeResponseException extends \RuntimeException
{
    public function __construct(
        public readonly int $smtpCode,
        public readonly string $response,
    ) {
        parent::__construct("SMTP command rejected: {$smtpCode} {$response}");
    }
}
