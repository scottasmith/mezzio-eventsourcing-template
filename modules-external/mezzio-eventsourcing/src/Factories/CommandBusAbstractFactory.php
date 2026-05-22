<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Patchlevel\EventSourcing\CommandBus\AggregateHandlerProvider;
use Patchlevel\EventSourcing\CommandBus\ChainHandlerProvider;
use Patchlevel\EventSourcing\CommandBus\CommandBus;
use Patchlevel\EventSourcing\CommandBus\InstantRetryCommandBus;
use Patchlevel\EventSourcing\CommandBus\ServiceHandlerProvider;
use Patchlevel\EventSourcing\CommandBus\SyncCommandBus;
use Patchlevel\EventSourcing\Metadata\AggregateRoot\AggregateRootRegistry;
use Patchlevel\EventSourcing\Repository\AggregateOutdated;
use Patchlevel\EventSourcing\Repository\RepositoryManager;
use Psr\Container\ContainerInterface;

class CommandBusAbstractFactory implements AbstractFactoryInterface
{
    public function canCreate(ContainerInterface $container, string $requestedName): bool
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        return ($config['command_bus']['enabled'] ?? false)
            && (
                CommandBus::class === $requestedName
                || AggregateHandlerProvider::class == $requestedName
            );
    }

    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): CommandBus|AggregateHandlerProvider {
        $config = $container->get('config')['event-sourcing'] ?? [];

        if (AggregateHandlerProvider::class === $requestedName) {
            return new AggregateHandlerProvider(
                $container->get(AggregateRootRegistry::class),
                $container->get(RepositoryManager::class),
                $container,
            );
        }

        $services = array_map(
            fn(string $serviceClass) => $container->get($serviceClass),
            $config['command_handlers'] ?? [],
        );

        $providers = new ChainHandlerProvider([
            $container->get(AggregateHandlerProvider::class),
            new ServiceHandlerProvider($services),
        ]);

        return new InstantRetryCommandBus(
            new SyncCommandBus($providers),
            $config['command_bus']['instant_retry']['max_retries'] ?? 3,
            $config['command_bus']['instant_retry']['exceptions'] ?? [AggregateOutdated::class],
        );
    }
}
