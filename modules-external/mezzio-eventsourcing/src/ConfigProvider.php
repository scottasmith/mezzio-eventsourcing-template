<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing;

use Patchlevel\EventSourcing\Console\Command\DebugCommand;
use Patchlevel\EventSourcing\Console\Command\SchemaCreateCommand;
use Patchlevel\EventSourcing\Console\Command\SchemaDropCommand;
use Patchlevel\EventSourcing\Console\Command\SchemaUpdateCommand;
use Patchlevel\EventSourcing\Console\Command\ShowAggregateCommand;
use Patchlevel\EventSourcing\Console\Command\ShowCommand;
use Patchlevel\EventSourcing\Console\Command\StoreMigrateCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionBootCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionPauseCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionReactivateCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionRemoveCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionRunCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionSetupCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionStatusCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionTeardownCommand;
use Patchlevel\EventSourcing\Console\Command\WatchCommand;
use Patchlevel\EventSourcing\Metadata\AggregateRoot\AggregateRootMetadataAwareMetadataFactory;
use Patchlevel\EventSourcing\Metadata\AggregateRoot\AggregateRootMetadataFactory;
use Patchlevel\EventSourcing\Metadata\Event\AttributeEventMetadataFactory;
use Patchlevel\EventSourcing\Metadata\Event\EventMetadataFactory;
use Patchlevel\EventSourcing\Metadata\Message\AttributeMessageHeaderRegistryFactory;
use Patchlevel\EventSourcing\Metadata\Message\MessageHeaderRegistryFactory;
use Patchlevel\EventSourcing\Metadata\Subscriber\AttributeSubscriberMetadataFactory;
use Patchlevel\EventSourcing\Metadata\Subscriber\SubscriberMetadataFactory;
use Patchlevel\EventSourcing\Serializer\Encoder\Encoder;
use Patchlevel\EventSourcing\Serializer\Encoder\JsonEncoder;
use Patchlevel\EventSourcing\Serializer\Upcast\Upcaster;
use Patchlevel\EventSourcing\Snapshot\SnapshotStore;
use Patchlevel\EventSourcing\Store\Store;
use Patchlevel\EventSourcing\Subscription\Engine\MessageLoader;
use Ssmiff\MezzioEventSourcing\Factories\AggregatesAbstractFactory;
use Ssmiff\MezzioEventSourcing\Factories\ClockFactory;
use Ssmiff\MezzioEventSourcing\Factories\CommandBusAbstractFactory;
use Ssmiff\MezzioEventSourcing\Factories\CryptographyAbstractFactory;
use Ssmiff\MezzioEventSourcing\Factories\DebugCommandsAbstractFactory;
use Ssmiff\MezzioEventSourcing\Factories\EventBusAbstractFactory;
use Ssmiff\MezzioEventSourcing\Factories\HydratorAbstractFactory;
use Ssmiff\MezzioEventSourcing\Factories\MessageDecoratorAbstractFactory;
use Ssmiff\MezzioEventSourcing\Factories\MessageLoaderFactory;
use Ssmiff\MezzioEventSourcing\Factories\QueryBusAbstractFactory;
use Ssmiff\MezzioEventSourcing\Factories\SchemaAbstractFactory;
use Ssmiff\MezzioEventSourcing\Factories\SerializerAbstractFactory;
use Ssmiff\MezzioEventSourcing\Factories\SnapshotStoreFactory;
use Ssmiff\MezzioEventSourcing\Factories\StoreFactory;
use Ssmiff\MezzioEventSourcing\Factories\StoreMigrationAbstractFactory;
use Ssmiff\MezzioEventSourcing\Factories\SubscriptionAbstractFactory;
use Ssmiff\MezzioEventSourcing\Factories\UpcasterFactory;

class ConfigProvider
{
    public function __invoke(): array
    {
        $eventSourcingConfig = require __DIR__ . '/../config/event-sourcing.php';

        return [
            'dependencies' => $this->getDependencies(),

            'laminas-cli' => $this->getCommands($eventSourcingConfig),

            'event-sourcing' => $eventSourcingConfig,
        ];
    }

    private function getDependencies(): array
    {
        return [
            'abstract_factories' => [
                AggregatesAbstractFactory::class,
                CommandBusAbstractFactory::class,
                CryptographyAbstractFactory::class,
                DebugCommandsAbstractFactory::class,
                EventBusAbstractFactory::class,
                HydratorAbstractFactory::class,
                MessageDecoratorAbstractFactory::class,
                QueryBusAbstractFactory::class,
                SchemaAbstractFactory::class,
                SerializerAbstractFactory::class,
                StoreMigrationAbstractFactory::class,
                SubscriptionAbstractFactory::class,
            ],

            'factories' => [
                'event_sourcing.clock' => ClockFactory::class,

                MessageLoader::class => MessageLoaderFactory::class,
                SnapshotStore::class => SnapshotStoreFactory::class,
                Store::class => StoreFactory::class,
                Upcaster::class => UpcasterFactory::class,

                // This must be implemented in the application
                // ExistingDoctrineConnection::class => ...
            ],

            'invokables' => [
                EventMetadataFactory::class => AttributeEventMetadataFactory::class,
                Encoder::class => JsonEncoder::class,
                MessageHeaderRegistryFactory::class => AttributeMessageHeaderRegistryFactory::class,
                AggregateRootMetadataFactory::class => AggregateRootMetadataAwareMetadataFactory::class,
                SubscriberMetadataFactory::class => AttributeSubscriberMetadataFactory::class,
            ],
        ];
    }

    private function getCommands(array $config): array
    {
        $commands = [
            'event-sourcing:schema:create' => SchemaCreateCommand::class,
            'event-sourcing:schema:update' => SchemaUpdateCommand::class,
            'event-sourcing:schema:drop' => SchemaDropCommand::class,
            'event-sourcing:show' => ShowCommand::class,
            'event-sourcing:show-aggregate' => ShowAggregateCommand::class,
            'event-sourcing:watch' => WatchCommand::class,
            'event-sourcing:debug' => DebugCommand::class,
            'event-sourcing:subscription:setup' => SubscriptionSetupCommand::class,
            'event-sourcing:subscription:boot' => SubscriptionBootCommand::class,
            'event-sourcing:subscription:run' => SubscriptionRunCommand::class,
            'event-sourcing:subscription:teardown' => SubscriptionTeardownCommand::class,
            'event-sourcing:subscription:remove' => SubscriptionRemoveCommand::class,
            'event-sourcing:subscription:status' => SubscriptionStatusCommand::class,
            'event-sourcing:subscription:pause' => SubscriptionPauseCommand::class,
            'event-sourcing:subscription:reactivate' => SubscriptionReactivateCommand::class,
        ];

        if ($config['migrate_to_new_store']['enabled'] ?? false) {
            $commands += [
                'event-sourcing:store:migrate' => StoreMigrateCommand::class,
            ];
        }

        return ['commands' => $commands];
    }
}
