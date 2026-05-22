<?php

declare(strict_types=1);

namespace EventSourcing;

use Doctrine\DBAL\Connection;
use Ssmiff\Doctrine\Interfaces\ConnectionRegistryInterface;
use Ssmiff\MezzioEventSourcing\ExistingDoctrineConnection;
use Ssmiff\MezzioHelpers\Doctrine\ConnectionManager;

final readonly class EventSourcingExistingDoctrineConnection implements ExistingDoctrineConnection
{
    public function __construct(private ConnectionRegistryInterface $connectionRegistry) {}

    public function getConnection(?string $mame = null): Connection
    {
        return $this->connectionRegistry->get($mame ?? 'event_sourcing');
    }
}
