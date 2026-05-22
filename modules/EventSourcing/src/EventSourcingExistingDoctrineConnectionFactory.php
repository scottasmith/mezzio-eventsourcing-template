<?php

declare(strict_types=1);

namespace EventSourcing;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Ssmiff\Doctrine\Interfaces\ConnectionRegistryInterface;
use Ssmiff\MezzioEventSourcing\ExistingDoctrineConnection;

class EventSourcingExistingDoctrineConnectionFactory
{
    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(ContainerInterface $container): ExistingDoctrineConnection
    {
        return new EventSourcingExistingDoctrineConnection($container->get(ConnectionRegistryInterface::class));
    }
}
