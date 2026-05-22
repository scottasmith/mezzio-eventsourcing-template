<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Cache;

use Psr\SimpleCache\CacheInterface;

interface CacheManager
{
    public function store(string $name): CacheInterface;
}
