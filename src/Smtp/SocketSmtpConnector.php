<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Smtp;

use Badrshs\EmailValidator\Exceptions\SmtpConnectionException;

final class SocketSmtpConnector implements SmtpConnector
{
    /** @var resource|null */
    private $stream;

    public function open(string $host, int $port, int $timeoutSeconds): void
    {
        $stream = @stream_socket_client(
            "tcp://{$host}:{$port}",
            $errno,
            $errstr,
            $timeoutSeconds,
        );

        if ($stream === false) {
            throw new SmtpConnectionException("Could not connect to {$host}:{$port} — {$errstr} ({$errno})");
        }

        stream_set_timeout($stream, $timeoutSeconds);
        $this->stream = $stream;
    }

    public function writeLine(string $line): void
    {
        if ($this->stream === null) {
            throw new SmtpConnectionException('SMTP connection is not open');
        }

        if (@fwrite($this->stream, $line . "\r\n") === false) {
            throw new SmtpConnectionException("Failed to write to SMTP connection: {$line}");
        }
    }

    public function readResponse(): SmtpResponse
    {
        if ($this->stream === null) {
            throw new SmtpConnectionException('SMTP connection is not open');
        }

        $lines = [];
        $code = null;

        do {
            $line = @fgets($this->stream, 1024);

            $meta = stream_get_meta_data($this->stream);
            if ($meta['timed_out']) {
                throw new SmtpConnectionException('Timed out waiting for SMTP response');
            }

            if ($line === false) {
                throw new SmtpConnectionException('SMTP connection closed unexpectedly while reading response');
            }

            $line = rtrim($line, "\r\n");
            if (!preg_match('/^(\d{3})([- ])(.*)$/', $line, $matches)) {
                throw new SmtpConnectionException("Malformed SMTP response line: {$line}");
            }

            $code = (int) $matches[1];
            $lines[] = $matches[3];
            $isFinalLine = $matches[2] === ' ';
        } while (!$isFinalLine);

        return new SmtpResponse($code, implode(' ', $lines), $lines);
    }

    public function close(): void
    {
        if ($this->stream !== null) {
            @fclose($this->stream);
            $this->stream = null;
        }
    }
}
