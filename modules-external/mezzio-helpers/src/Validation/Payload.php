<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Validation;

use ArrayAccess;

final readonly class Payload
{
    public function __construct(private array $data) {}

    public function has(string $name): bool
    {
        return isset($this->data[$name]);
    }

    public function get(string $name): mixed
    {
        return $this->data[$name] ?? null;
    }
}
