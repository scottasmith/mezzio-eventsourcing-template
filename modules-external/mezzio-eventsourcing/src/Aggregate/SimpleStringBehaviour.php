<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Aggregate;

trait SimpleStringBehaviour
{
    public function __construct(
        private readonly string $value,
    ) {
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function equalTo(self $other): bool
    {
        return $this->value === $other->value;
    }
}
