<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing;

use InvalidArgumentException;
use Patchlevel\EventSourcing\Snapshot\Adapter\Psr16SnapshotAdapter;
use Patchlevel\EventSourcing\Snapshot\Adapter\SnapshotAdapter;
use Patchlevel\EventSourcing\Snapshot\AdapterNotFound;
use Patchlevel\EventSourcing\Snapshot\AdapterRepository;
use Ssmiff\MezzioEventSourcing\Cache\CacheManager;

class MezzioSnapshotAdapterRepository implements AdapterRepository
{
    /** @var array<string, SnapshotAdapter> */
    private array $adapterCache = [];

    public function __construct(private readonly CacheManager $existingCacheStore) {}

    public function get(string $name): SnapshotAdapter
    {
        if ($this->adapterCache[$name] ?? null) {
            return $this->adapterCache[$name];
        }

        try {
            $this->adapterCache[$name] = new Psr16SnapshotAdapter(
                $this->existingCacheStore->store($name),
            );

            return $this->adapterCache[$name];
        } catch (InvalidArgumentException) {
            throw new AdapterNotFound($name);
        }
    }
}
