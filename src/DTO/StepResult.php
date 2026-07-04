<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\DTO;

use Badrshs\EmailValidator\Enums\StepName;

final class StepResult implements \JsonSerializable
{
    public function __construct(
        public readonly StepName $step,
        public readonly bool $passed,
        public readonly string $message,
        public readonly ?array $details = null,
    ) {
    }

    public function toArray(): array
    {
        return [
            'step' => $this->step->value,
            'passed' => $this->passed,
            'message' => $this->message,
            'details' => $this->details,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
