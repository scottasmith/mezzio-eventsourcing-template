<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Patchlevel\EventSourcing\EventBus\AttributeListenerProvider;
use Patchlevel\EventSourcing\EventBus\DefaultConsumer;
use Patchlevel\EventSourcing\EventBus\DefaultEventBus;
use Patchlevel\EventSourcing\EventBus\EventBus;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

class EventBusAbstractFactory implements AbstractFactoryInterface
{
    public function canCreate(ContainerInterface $container, string $requestedName): bool
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        return EventBus::class === $requestedName && ($config['event_bus.enabled'] ?? false);
    }

    public function __invoke(ContainerInterface $container, string $requestedName, ?array $options = null): EventBus
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        $listenerProvider = new AttributeListenerProvider($config['listeners'] ?? []);
        $consumer = new DefaultConsumer($listenerProvider, $container->get(LoggerInterface::class));

        return new DefaultEventBus($consumer, $container->get(LoggerInterface::class));
    }
}
