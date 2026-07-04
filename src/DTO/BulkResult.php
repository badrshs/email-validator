<?php

declare(strict_types=1);

namespace Badrshs\EmailValidator\DTO;

final class BulkResult implements \JsonSerializable
{
    /** @param list<ValidationResult> $results */
    public function __construct(
        public readonly array $results,
        public readonly int $total,
        public readonly int $valid,
        public readonly int $invalid,
        public readonly int $inconclusive,
    ) {
    }

    public function toArray(): array
    {
        return [
            'results' => array_map(static fn (ValidationResult $result) => $result->toArray(), $this->results),
            'total' => $this->total,
            'valid' => $this->valid,
            'invalid' => $this->invalid,
            'inconclusive' => $this->inconclusive,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
