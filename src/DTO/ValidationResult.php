<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\DTO;

use Badrshs\EmailValidator\Enums\ValidationStatus;

final class ValidationResult implements \JsonSerializable
{
    /** @param list<StepResult> $steps */
    public function __construct(
        public readonly string $email,
        public readonly bool $isValid,
        public readonly ValidationStatus $status,
        public readonly array $steps,
        public readonly ?string $error = null,
    ) {
    }

    public function toArray(): array
    {
        return [
            'email' => $this->email,
            'isValid' => $this->isValid,
            'status' => $this->status->value,
            'steps' => array_map(static fn (StepResult $step) => $step->toArray(), $this->steps),
            'error' => $this->error,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
