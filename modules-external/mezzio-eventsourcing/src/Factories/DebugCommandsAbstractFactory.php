<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Patchlevel\EventSourcing\Console\Command\DebugCommand;
use Patchlevel\EventSourcing\Console\Command\ShowAggregateCommand;
use Patchlevel\EventSourcing\Console\Command\ShowCommand;
use Patchlevel\EventSourcing\Console\Command\WatchCommand;
use Patchlevel\EventSourcing\Message\Serializer\HeadersSerializer;
use Patchlevel\EventSourcing\Metadata\AggregateRoot\AggregateRootRegistry;
use Patchlevel\EventSourcing\Metadata\Event\EventRegistry;
use Patchlevel\EventSourcing\Serializer\EventSerializer;
use Patchlevel\EventSourcing\Store\Store;
use Psr\Container\ContainerInterface;

class DebugCommandsAbstractFactory implements AbstractFactoryInterface
{
    public function canCreate(ContainerInterface $container, string $requestedName): bool
    {
        $knownCommands = [ShowCommand::class, ShowAggregateCommand::class, WatchCommand::class, DebugCommand::class];

        return in_array($requestedName, $knownCommands);
    }

    public function __invoke(ContainerInterface $container, string $requestedName, ?array $options = null): mixed
    {
        $store = $container->get(Store::class);
        $eventSerializer = $container->get(EventSerializer::class);
        $headersSerializer = $container->get(HeadersSerializer::class);
        $aggregateRootRegistry = $container->get(AggregateRootRegistry::class);

        return match ($requestedName) {
            ShowCommand::class => new ShowCommand($store, $eventSerializer, $headersSerializer),

            ShowAggregateCommand::class => new ShowAggregateCommand(
                $store,
                $eventSerializer,
                $headersSerializer,
                $aggregateRootRegistry,
            ),

            WatchCommand::class => new WatchCommand($store, $eventSerializer, $headersSerializer),
            DebugCommand::class => new DebugCommand($aggregateRootRegistry, $container->get(EventRegistry::class)),
        };
    }
}
