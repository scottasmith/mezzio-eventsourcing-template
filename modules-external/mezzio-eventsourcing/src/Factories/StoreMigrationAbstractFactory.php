<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use InvalidArgumentException;
use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Patchlevel\EventSourcing\Console\Command\StoreMigrateCommand;
use Patchlevel\EventSourcing\Message\Serializer\HeadersSerializer;
use Patchlevel\EventSourcing\Metadata\Event\EventRegistry;
use Patchlevel\EventSourcing\Serializer\EventSerializer;
use Patchlevel\EventSourcing\Store\DoctrineDbalStore;
use Patchlevel\EventSourcing\Store\InMemoryStore;
use Patchlevel\EventSourcing\Store\Store;
use Patchlevel\EventSourcing\Store\StreamDoctrineDbalStore;
use Psr\Container\ContainerInterface;

use function in_array;
use function sprintf;

class StoreMigrationAbstractFactory implements AbstractFactoryInterface
{
    public const string TYPE_CUSTOM = 'custom';
    public const string TYPE_IN_MEMORY = 'in_memory';
    public const string TYPE_DBAL_AGGREGATE = 'dbal_aggregate';
    public const string TYPE_DBAL_STREAM = 'dbal_stream';

    public const string ID = 'event_sourcing.store.new_store';

    public function canCreate(ContainerInterface $container, string $requestedName): bool
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        return ($config['migrate_to_new_store']['enabled'] ?? false)
            && in_array($requestedName, [StoreMigrateCommand::class, self::ID]);
    }

    /**
     * @param ContainerInterface $container
     * @param string $requestedName
     * @param array|null $options
     * @return Store|StoreMigrateCommand|'event_sourcing.store.new_store'
     */
    public function __invoke(ContainerInterface $container, string $requestedName, ?array $options = null): mixed
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        if (StoreMigrateCommand::class === $requestedName) {
            return new StoreMigrateCommand(
                $container->get(Store::class),
                $container->get(self::ID),
                $config['migrate_to_new_store']['translators'] ?? [],
            );
        }

        $storeType = $config['migrate_to_new_store']['type'];

        if ($storeType === 'custom' && $config['migrate_to_new_store']['service'] === null) {
            throw new InvalidArgumentException('Custom store type requires a service');
        }

        return match ($storeType) {
            self::TYPE_CUSTOM => $container->get($config['migrate_to_new_store']['service']),
            self::TYPE_IN_MEMORY => new InMemoryStore(
                [],
                $container->get(EventRegistry::class),
                $container->get('event_sourcing.clock'),
            ),
            self::TYPE_DBAL_AGGREGATE => new DoctrineDbalStore(
                $container->get('event_sourcing.dbal_connection'),
                $container->get(EventSerializer::class),
                $container->get(HeadersSerializer::class),
                $config['migrate_to_new_store']['options'] ?? [],
            ),
            self::TYPE_DBAL_STREAM => new StreamDoctrineDbalStore(
                $container->get('event_sourcing.dbal_connection'),
                $container->get(EventSerializer::class),
                $container->get(HeadersSerializer::class),
                $container->get('event_sourcing.clock'),
                $config['migrate_to_new_store']['options'] ?? [],
            ),
            default => throw new InvalidArgumentException(sprintf('Unknown store type "%s"', $storeType)),
        };
    }
}
