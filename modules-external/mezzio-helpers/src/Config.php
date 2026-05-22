<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers;

use Dflydev\DotAccessData\Data;

final readonly class Config
{
    public function __construct(private Data $data) {}

    public function has(string $key): bool
    {
        return $this->data->has($key);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data->get($key, $default);
    }
}
