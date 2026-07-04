<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Smtp;

use Badrshs\EmailValidator\Exceptions\SmtpConnectionException;
use Badrshs\EmailValidator\Exceptions\SmtpNegativeResponseException;

final class SmtpConversation
{
    public function __construct(private readonly SmtpConnector $connector)
    {
    }

    /**
     * @throws SmtpConnectionException
     * @throws SmtpNegativeResponseException
     */
    public function probe(
        string $mxHost,
        int $port,
        int $timeoutSeconds,
        string $dummySender,
        string $email,
        string $domain,
    ): SmtpProbeOutcome {
        $this->connector->open($mxHost, $port, $timeoutSeconds);

        try {
            $banner = $this->connector->readResponse();
            if ($banner->code !== 220) {
                throw new SmtpConnectionException("Unexpected banner from {$mxHost}: {$banner->code} {$banner->message}");
            }

            $this->sendExpectingSuccess('EHLO email-validator.local');
            $this->sendExpectingSuccess("MAIL FROM:<{$dummySender}>");

            $randomLocal = bin2hex(random_bytes(8));
            $catchAllProbe = $this->sendRcpt("RCPT TO:<{$randomLocal}@{$domain}>");
            $isCatchAll = in_array($catchAllProbe->code, [250, 251], true);

            $this->sendExpectingSuccess('RSET');
            $this->sendExpectingSuccess("MAIL FROM:<{$dummySender}>");

            $real = $this->sendRcpt("RCPT TO:<{$email}>");

            return new SmtpProbeOutcome($real->code, $real->message, $mxHost, $isCatchAll);
        } finally {
            $this->quit();
            $this->connector->close();
        }
    }

    /** @throws SmtpNegativeResponseException */
    private function sendExpectingSuccess(string $command): SmtpResponse
    {
        $this->connector->writeLine($command);
        $response = $this->connector->readResponse();

        if ($response->code >= 400) {
            throw new SmtpNegativeResponseException($response->code, $response->message);
        }

        return $response;
    }

    private function sendRcpt(string $command): SmtpResponse
    {
        $this->connector->writeLine($command);

        return $this->connector->readResponse();
    }

    private function quit(): void
    {
        try {
            $this->connector->writeLine('QUIT');
            $this->connector->readResponse();
        } catch (\Throwable) {
            // Best-effort — the probe result is already determined by this point.
        }
    }
}
