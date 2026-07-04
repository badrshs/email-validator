<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Tests\Fakes;

use Badrshs\EmailValidator\Exceptions\SmtpConnectionException;
use Badrshs\EmailValidator\Smtp\SmtpConnector;
use Badrshs\EmailValidator\Smtp\SmtpResponse;

final class FakeSmtpConnector implements SmtpConnector
{
    /** @var array<string, true> */
    private readonly array $failOnOpenForHosts;

    /** @var list<SmtpResponse> */
    private array $responseQueue;

    /** @var list<string> */
    public array $writtenLines = [];

    /** @var list<string> */
    public array $openedHosts = [];

    /**
     * @param list<SmtpResponse> $responseQueue
     * @param list<string> $failOnOpenForHosts
     */
    public function __construct(array $responseQueue, array $failOnOpenForHosts = [])
    {
        $this->responseQueue = $responseQueue;
        $this->failOnOpenForHosts = array_fill_keys($failOnOpenForHosts, true);
    }

    public function open(string $host, int $port, int $timeoutSeconds): void
    {
        $this->openedHosts[] = $host;

        if (isset($this->failOnOpenForHosts[$host])) {
            throw new SmtpConnectionException("Simulated connection failure to {$host}");
        }
    }

    public function writeLine(string $line): void
    {
        $this->writtenLines[] = $line;
    }

    public function readResponse(): SmtpResponse
    {
        if ($this->responseQueue === []) {
            throw new SmtpConnectionException('No more scripted SMTP responses');
        }

        return array_shift($this->responseQueue);
    }

    public function close(): void
    {
    }
}
