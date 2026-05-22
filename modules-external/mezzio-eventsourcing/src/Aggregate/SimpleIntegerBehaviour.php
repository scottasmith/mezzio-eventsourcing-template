<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Aggregate;

trait SimpleIntegerBehaviour
{
    public function __construct(
        private readonly int $value,
    ) {
    }

    public static function fromInteger(int $value): self
    {
        return new self($value);
    }

    public function toInteger(): int
    {
        return $this->value;
    }
}
