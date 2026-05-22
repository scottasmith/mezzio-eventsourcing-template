<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Patchlevel\EventSourcing\CommandBus\CommandBus;
use Patchlevel\Hydrator\Cryptography\PayloadCryptographer;
use Patchlevel\Hydrator\Hydrator;
use Patchlevel\Hydrator\Metadata\AttributeMetadataFactory;
use Patchlevel\Hydrator\MetadataHydrator;
use Psr\Container\ContainerInterface;

class HydratorAbstractFactory implements AbstractFactoryInterface
{
    public function canCreate(ContainerInterface $container, string $requestedName): bool
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        return ($config['command_bus']['enabled'] ?? false)
            && Hydrator::class === $requestedName;
    }

    public function __invoke(ContainerInterface $container, string $requestedName, ?array $options = null): Hydrator
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        return new MetadataHydrator(
            new AttributeMetadataFactory(),
            ($config['cryptography']['enabled'] ?? false)
                ? $container->get(PayloadCryptographer::class)
                : null,
        );
    }
}
