<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use InvalidArgumentException;
use Patchlevel\EventSourcing\Message\Serializer\HeadersSerializer;
use Patchlevel\EventSourcing\Metadata\Event\EventRegistry;
use Patchlevel\EventSourcing\Serializer\EventSerializer;
use Patchlevel\EventSourcing\Store\DoctrineDbalStore;
use Patchlevel\EventSourcing\Store\InMemoryStore;
use Patchlevel\EventSourcing\Store\ReadOnlyStore;
use Patchlevel\EventSourcing\Store\Store;
use Patchlevel\EventSourcing\Store\StreamDoctrineDbalStore;
use Patchlevel\EventSourcing\Store\StreamReadOnlyStore;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Ssmiff\MezzioEventSourcing\ExistingDoctrineConnection;

use function sprintf;

class StoreFactory
{
    public function __invoke(ContainerInterface $container): Store
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        /** @var string $type */
        $type = $config['store']['type'] ?? 'in_memory';

        if ($type === 'custom') {
            if ($config['store']['read_only'] ?? false) {
                throw new InvalidArgumentException('Custom store type does not support read only');
            }

            /** @var string $service */
            $service = $config['store']['service'];

            return $container->get($service);
        }

        if ($type === 'in_memory') {
            if ($config['store']['read_only'] ?? false) {
                throw new InvalidArgumentException('In memory store type does not support read only');
            }

            return new InMemoryStore(
                [],
                $container->get(EventRegistry::class),
                $container->get('event_sourcing.clock'),
            );
        }

        /** @var array<string, mixed> $options */
        $options = $config['store']['options'] ?? [];

        /** @var ExistingDoctrineConnection $existingDoctrineConnection */
        $existingDoctrineConnection = $container->get(ExistingDoctrineConnection::class);

        if ($type === 'dbal_aggregate') {
            $store = new DoctrineDbalStore(
                $existingDoctrineConnection->getConnection(),
                $container->get(EventSerializer::class),
                $container->get(HeadersSerializer::class),
                $options,
            );

            if ($config['store']['read_only'] ?? false) {
                $store = new ReadOnlyStore($store, $container->get(LoggerInterface::class));
            }

            return $store;
        }

        if ($type === 'dbal_stream') {
            $store = new StreamDoctrineDbalStore(
                $existingDoctrineConnection->getConnection(),
                $container->get(EventSerializer::class),
                $container->get(HeadersSerializer::class),
                $container->get('event_sourcing.clock'),
                $options,
            );

            if ($config['store']['read_only'] ?? false) {
                $store = new StreamReadOnlyStore($store, $container->get(LoggerInterface::class));
            }

            return $store;
        }

        throw new InvalidArgumentException(sprintf('Unknown store type "%s"', $type));
    }
}
