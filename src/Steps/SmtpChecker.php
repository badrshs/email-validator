<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Steps;

use Badrshs\EmailValidator\Config\ValidatorConfig;
use Badrshs\EmailValidator\DTO\StepResult;
use Badrshs\EmailValidator\Enums\StepName;
use Badrshs\EmailValidator\Exceptions\SmtpConnectionException;
use Badrshs\EmailValidator\Exceptions\SmtpNegativeResponseException;
use Badrshs\EmailValidator\Smtp\SmtpConnector;
use Badrshs\EmailValidator\Smtp\SmtpConversation;
use Badrshs\EmailValidator\Smtp\SocketSmtpConnector;

final class SmtpChecker
{
    private readonly SmtpConnector $connector;

    public function __construct(
        private readonly ValidatorConfig $config = new ValidatorConfig(),
        ?SmtpConnector $connector = null,
    ) {
        $this->connector = $connector ?? new SocketSmtpConnector();
    }

    /** @param list<string> $mxHosts */
    public function check(string $email, array $mxHosts): StepResult
    {
        if ($mxHosts === []) {
            return new StepResult(StepName::Smtp, false, 'No MX hosts to check');
        }

        $atPos = strrpos($email, '@');
        $domain = $atPos === false ? '' : substr($email, $atPos + 1);
        $conversation = new SmtpConversation($this->connector);
        $lastError = '';

        foreach ($mxHosts as $mxHost) {
            try {
                $outcome = $conversation->probe(
                    $mxHost,
                    $this->config->smtpPort,
                    $this->config->smtpTimeout,
                    $this->config->dummySender,
                    $email,
                    $domain,
                );

                return $this->interpretResponse($outcome->code, $outcome->message, $email, $mxHost, $outcome->isCatchAll);
            } catch (SmtpNegativeResponseException $e) {
                // Mirrors the original behavior: a negative response to EHLO/MAIL/RSET
                // is interpreted immediately, with catch-all forced to false since it
                // couldn't be reliably determined for this attempt.
                return $this->interpretResponse($e->smtpCode, $e->response, $email, $mxHost, false);
            } catch (SmtpConnectionException $e) {
                $lastError = "Could not connect to {$mxHost} — {$e->getMessage()}";

                continue;
            }
        }

        return new StepResult(
            StepName::Smtp,
            false,
            "All MX hosts failed — {$lastError}",
            ['last_error' => $lastError],
        );
    }

    private function interpretResponse(
        int $code,
        string $message,
        string $email,
        string $mxHost,
        bool $isCatchAll,
    ): StepResult {
        $details = ['code' => $code, 'response' => $message, 'mx_host' => $mxHost];

        if ($isCatchAll) {
            return new StepResult(
                StepName::Smtp,
                true,
                "Catch-all domain detected on {$mxHost} — cannot confirm individual mailbox",
                [...$details, 'catch_all' => true],
            );
        }

        if (in_array($code, [250, 251], true)) {
            return new StepResult(StepName::Smtp, true, "Mailbox <{$email}> verified on {$mxHost} (code {$code})", $details);
        }

        if ($code === 252) {
            return new StepResult(StepName::Smtp, true, "Mailbox <{$email}> likely valid — server cannot verify (code 252)", $details);
        }

        if (in_array($code, [450, 451], true)) {
            return new StepResult(StepName::Smtp, true, "Greylisting/temporary issue on {$mxHost} (code {$code}) — inconclusive", $details);
        }

        if ($code === 552) {
            return new StepResult(StepName::Smtp, true, "Mailbox <{$email}> exists but is full (code 552)", $details);
        }

        if (in_array($code, [550, 553], true)) {
            return new StepResult(StepName::Smtp, false, "Mailbox <{$email}> not found on {$mxHost} (code {$code})", $details);
        }

        if (in_array($code, [421, 554], true)) {
            return new StepResult(StepName::Smtp, false, "Connection rejected/blocked by {$mxHost} (code {$code})", $details);
        }

        return new StepResult(StepName::Smtp, false, "Unexpected SMTP response from {$mxHost}: {$code} {$message}", $details);
    }
}
