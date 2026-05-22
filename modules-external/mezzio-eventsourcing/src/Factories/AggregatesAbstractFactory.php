<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Patchlevel\EventSourcing\EventBus\EventBus;
use Patchlevel\EventSourcing\Metadata\AggregateRoot\AggregateRootMetadataFactory;
use Patchlevel\EventSourcing\Metadata\AggregateRoot\AggregateRootRegistry;
use Patchlevel\EventSourcing\Metadata\AggregateRoot\AttributeAggregateRootRegistryFactory;
use Patchlevel\EventSourcing\Repository\DefaultRepositoryManager;
use Patchlevel\EventSourcing\Repository\MessageDecorator\MessageDecorator;
use Patchlevel\EventSourcing\Repository\RepositoryManager;
use Patchlevel\EventSourcing\Snapshot\SnapshotStore;
use Patchlevel\EventSourcing\Store\Store;
use Patchlevel\EventSourcing\Subscription\Engine\SubscriptionEngine;
use Patchlevel\EventSourcing\Subscription\Repository\RunSubscriptionEngineRepositoryManager;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

class AggregatesAbstractFactory implements AbstractFactoryInterface
{
    public function canCreate(ContainerInterface $container, string $requestedName): bool
    {
        return match ($requestedName) {
            AggregateRootRegistry::class,
            RepositoryManager::class => true,
            default => false,
        };
    }

    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): AggregateRootRegistry|RepositoryManager {
        $config = $container->get('config')['event-sourcing'] ?? [];

        return match ($requestedName) {
            AggregateRootRegistry::class => new AttributeAggregateRootRegistryFactory()->create(
                $config['aggregates'] ?? [],
            ),

            RepositoryManager::class => $this->createRepositoryManager($config, $container),

            default => throw new RuntimeException('Unknown service requested'),
        };
    }

    private function createRepositoryManager(mixed $config, ContainerInterface $container): RepositoryManager
    {
        $eventBus = ($config['event_bus.enabled'] ?? false)
            ? $container->get(EventBus::class)
            : null;

        $repositoryManager = new DefaultRepositoryManager(
            $container->get(AggregateRootRegistry::class),
            $container->get(Store::class),
            $eventBus,
            $container->get(SnapshotStore::class),
            $container->get(MessageDecorator::class),
            $container->get('event_sourcing.clock'),
            $container->get(AggregateRootMetadataFactory::class),
            $container->get(LoggerInterface::class),
        );

        if ($config['subscription']['run_after_aggregate_save']['enabled'] ?? false) {
            $repositoryManager = new RunSubscriptionEngineRepositoryManager(
                $repositoryManager,
                $container->get(SubscriptionEngine::class),
                $config['subscription']['run_after_aggregate_save']['ids'] ?? null,
                $config['subscription']['run_after_aggregate_save']['groups'] ?? null,
                $config['subscription']['run_after_aggregate_save']['limit'] ?? null,
            );
        }

        return $repositoryManager;
    }
}
