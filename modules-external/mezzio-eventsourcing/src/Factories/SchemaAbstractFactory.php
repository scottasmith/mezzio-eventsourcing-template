<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Patchlevel\EventSourcing\Console\Command\SchemaCreateCommand;
use Patchlevel\EventSourcing\Console\Command\SchemaDropCommand;
use Patchlevel\EventSourcing\Console\Command\SchemaUpdateCommand;
use Patchlevel\EventSourcing\Schema\ChainDoctrineSchemaConfigurator;
use Patchlevel\EventSourcing\Schema\DoctrineSchemaDirector;
use Patchlevel\EventSourcing\Store\Store;
use Patchlevel\EventSourcing\Subscription\Store\SubscriptionStore;
use Patchlevel\Hydrator\Cryptography\Store\CipherKeyStore;
use Psr\Container\ContainerInterface;
use Ssmiff\MezzioEventSourcing\ExistingDoctrineConnection;

use function in_array;
use function str_starts_with;

class SchemaAbstractFactory implements AbstractFactoryInterface
{
    public function canCreate(ContainerInterface $container, string $requestedName): bool
    {
        return in_array(
            $requestedName,
            [SchemaCreateCommand::class, SchemaUpdateCommand::class, SchemaDropCommand::class],
        );
    }

    public function __invoke(ContainerInterface $container, string $requestedName, ?array $options = null): mixed
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        $configurators = [
            $container->get(SubscriptionStore::class)
        ];

        if ($config['cryptography']['enabled'] ?? false) {
            $configurators[] = $container->get(CipherKeyStore::class);
        }

        /** @var string $type */
        $type = $config['store']['type'] ?? '';

        if (str_starts_with($type, 'dbal_')) {
            $configurators[] = $container->get(Store::class);
        }

        $getSchemaDirector = function () use ($container, $configurators) {
            /** @var ExistingDoctrineConnection $existingDoctrineConnection */
            $existingDoctrineConnection = $container->get(ExistingDoctrineConnection::class);

            $configurator = new ChainDoctrineSchemaConfigurator($configurators);

            return new DoctrineSchemaDirector(
                $existingDoctrineConnection->getConnection(),
                $configurator,
            );
        };

        return match ($requestedName) {
            SchemaCreateCommand::class => new SchemaCreateCommand($getSchemaDirector()),
            SchemaUpdateCommand::class => new SchemaUpdateCommand($getSchemaDirector()),
            SchemaDropCommand::class => new SchemaDropCommand($getSchemaDirector()),
        };
    }
}
