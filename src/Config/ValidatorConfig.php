<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\Config;

final class ValidatorConfig
{
    public function __construct(
        public readonly int $smtpTimeout = 10,
        public readonly string $dummySender = 'verify@emailchecker.local',
        public readonly int $smtpPort = 25,
    ) {
    }

    public static function fromArray(array $config): self
    {
        return new self(
            smtpTimeout: $config['smtp_timeout'] ?? 10,
            dummySender: $config['dummy_sender'] ?? 'verify@emailchecker.local',
            smtpPort: $config['smtp_port'] ?? 25,
        );
    }
}
