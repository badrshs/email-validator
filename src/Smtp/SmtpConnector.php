<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Smtp;

use Badrshs\EmailValidator\Exceptions\SmtpConnectionException;

interface SmtpConnector
{
    /** @throws SmtpConnectionException */
    public function open(string $host, int $port, int $timeoutSeconds): void;

    public function writeLine(string $line): void;

    /** @throws SmtpConnectionException */
    public function readResponse(): SmtpResponse;

    public function close(): void;
}
