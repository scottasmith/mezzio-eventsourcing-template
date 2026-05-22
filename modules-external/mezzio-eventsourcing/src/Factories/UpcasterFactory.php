<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use Patchlevel\EventSourcing\Serializer\Upcast\Upcaster;
use Patchlevel\EventSourcing\Serializer\Upcast\UpcasterChain;
use Psr\Container\ContainerInterface;

class UpcasterFactory
{
    public function __invoke(ContainerInterface $container): Upcaster
    {
        return new UpcasterChain($container->get('config')['event-sourcing']['upcaster'] ?? []);
    }
}
