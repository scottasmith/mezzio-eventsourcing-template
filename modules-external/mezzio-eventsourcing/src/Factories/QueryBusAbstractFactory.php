<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Patchlevel\EventSourcing\QueryBus\QueryBus;
use Patchlevel\EventSourcing\QueryBus\ServiceHandlerProvider;
use Patchlevel\EventSourcing\QueryBus\SyncQueryBus;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

class QueryBusAbstractFactory implements AbstractFactoryInterface
{
    public function canCreate(ContainerInterface $container, string $requestedName): bool
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        return QueryBus::class === $requestedName && ($config['query_bus']['enabled'] ?? false);
    }

    public function __invoke(ContainerInterface $container, string $requestedName, ?array $options = null): QueryBus
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        $services = array_map(
            fn(string $serviceClass) => $container->get($serviceClass),
            $config['query_handlers'] ?? [],
        );

        return new SyncQueryBus(
            new ServiceHandlerProvider($services),
            $container->get(LoggerInterface::class),
        );
    }
}
