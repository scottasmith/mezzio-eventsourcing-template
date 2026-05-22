<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Cache;

use Psr\SimpleCache\CacheInterface;

class SimpleArrayCacheManager implements CacheManager
{
    /** @var array<string, CacheInterface> */
    private array $stores = [];

    public function store(string $name): CacheInterface
    {
        if (!isset($this->stores[$name])) {
            $this->stores[$name] = new SimpleArrayCache();
        }

        return $this->stores[$name];
    }
}
