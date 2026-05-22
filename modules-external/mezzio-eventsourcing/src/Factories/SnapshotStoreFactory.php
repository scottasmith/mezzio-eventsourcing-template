<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use Patchlevel\EventSourcing\Metadata\AggregateRoot\AggregateRootMetadataFactory;
use Patchlevel\EventSourcing\Snapshot\DefaultSnapshotStore;
use Patchlevel\EventSourcing\Snapshot\SnapshotStore;
use Patchlevel\Hydrator\Hydrator;
use Psr\Container\ContainerInterface;
use Ssmiff\MezzioEventSourcing\Cache\CacheManager;
use Ssmiff\MezzioEventSourcing\Cache\SimpleArrayCacheManager;
use Ssmiff\MezzioEventSourcing\MezzioSnapshotAdapterRepository;

class SnapshotStoreFactory
{
    public function __invoke(ContainerInterface $container): SnapshotStore
    {
        $cacheManager = $container->has(CacheManager::class)
            ? $container->get(CacheManager::class)
            : new SimpleArrayCacheManager();

        return new DefaultSnapshotStore(
            new MezzioSnapshotAdapterRepository($cacheManager),
            $container->get(Hydrator::class),
            $container->get(AggregateRootMetadataFactory::class),
        );
    }
}
