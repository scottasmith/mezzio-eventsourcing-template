<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use InvalidArgumentException;
use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Patchlevel\EventSourcing\Console\Command\SubscriptionBootCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionPauseCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionReactivateCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionRemoveCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionRunCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionSetupCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionStatusCommand;
use Patchlevel\EventSourcing\Console\Command\SubscriptionTeardownCommand;
use Patchlevel\EventSourcing\Metadata\Subscriber\SubscriberMetadataFactory;
use Patchlevel\EventSourcing\Store\Store;
use Patchlevel\EventSourcing\Subscription\Engine\CatchUpSubscriptionEngine;
use Patchlevel\EventSourcing\Subscription\Engine\DefaultSubscriptionEngine;
use Patchlevel\EventSourcing\Subscription\Engine\SubscriptionEngine;
use Patchlevel\EventSourcing\Subscription\Engine\ThrowOnErrorSubscriptionEngine;
use Patchlevel\EventSourcing\Subscription\RetryStrategy\ClockBasedRetryStrategy;
use Patchlevel\EventSourcing\Subscription\RetryStrategy\NoRetryStrategy;
use Patchlevel\EventSourcing\Subscription\RetryStrategy\RetryStrategyRepository;
use Patchlevel\EventSourcing\Subscription\Store\DoctrineSubscriptionStore;
use Patchlevel\EventSourcing\Subscription\Store\InMemorySubscriptionStore;
use Patchlevel\EventSourcing\Subscription\Store\SubscriptionStore;
use Patchlevel\EventSourcing\Subscription\Subscriber\ArgumentResolver\EventArgumentResolver;
use Patchlevel\EventSourcing\Subscription\Subscriber\ArgumentResolver\LookupResolver;
use Patchlevel\EventSourcing\Subscription\Subscriber\ArgumentResolver\MessageArgumentResolver;
use Patchlevel\EventSourcing\Subscription\Subscriber\ArgumentResolver\RecordedOnArgumentResolver;
use Patchlevel\EventSourcing\Subscription\Subscriber\MetadataSubscriberAccessorRepository;
use Patchlevel\EventSourcing\Subscription\Subscriber\SubscriberAccessorRepository;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Ssmiff\MezzioEventSourcing\Cache\CacheManager;
use Ssmiff\MezzioEventSourcing\Cache\SimpleArrayCacheManager;
use Ssmiff\MezzioEventSourcing\ExistingDoctrineConnection;
use Ssmiff\MezzioEventSourcing\Middleware\AutoSetupMiddleware;
use Ssmiff\MezzioEventSourcing\Middleware\EventSourcingMiddleware;
use Ssmiff\MezzioEventSourcing\Middleware\SubscriptionRebuildAfterFileChangeMiddleware;
use Ssmiff\MezzioEventSourcing\Subscription\StaticInMemorySubscriptionStoreFactory;

use function array_merge;
use function in_array;
use function sprintf;

class SubscriptionAbstractFactory implements AbstractFactoryInterface
{
    public function canCreate(ContainerInterface $container, string $requestedName): bool
    {
        return in_array($requestedName, [
            RetryStrategyRepository::class,
            SubscriptionStore::class,
            SubscriberAccessorRepository::class,
            SubscriptionEngine::class,
            AutoSetupMiddleware::class,
            SubscriptionRebuildAfterFileChangeMiddleware::class,
            EventSourcingMiddleware::class,
            SubscriptionSetupCommand::class,
            SubscriptionBootCommand::class,
            SubscriptionRunCommand::class,
            SubscriptionTeardownCommand::class,
            SubscriptionRemoveCommand::class,
            SubscriptionStatusCommand::class,
            SubscriptionPauseCommand::class,
            SubscriptionReactivateCommand::class,
        ]);
    }

    public function __invoke(ContainerInterface $container, string $requestedName, ?array $options = null): mixed
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        $strategies = $this->getRetryStrategies($config, $container);

        $get = fn(string $name) => $container->get($name);

        $mapSubscribers = fn() => array_map(
            fn(string $subscriber) => $container->get($subscriber),
            $config['subscribers'] ?? [],
        );

        return match ($requestedName) {
            RetryStrategyRepository::class => new RetryStrategyRepository(
                $strategies,
                $config['subscription']['default_retry_strategy'],
            ),

            SubscriptionStore::class => $this->getStore($config, $container),

            SubscriberAccessorRepository::class => new MetadataSubscriberAccessorRepository(
                $mapSubscribers(),
                $get(SubscriberMetadataFactory::class),
                $this->getArgumentResolvers($config, $container),
            ),

            SubscriptionEngine::class => $this->createSubscriptionEngine($config, $container),

            AutoSetupMiddleware::class => new AutoSetupMiddleware(
                $get(SubscriptionEngine::class),
                $config['subscription']['auto_setup']['ids'] ?? null,
                $config['subscription']['auto_setup']['.groups'] ?? null,
            ),

            SubscriptionRebuildAfterFileChangeMiddleware::class => $this
                ->createSubscriptionRebuildAfterFileChangeMiddleware($config, $container),

            EventSourcingMiddleware::class => $this->createEventSourcingMiddleware($config, $container),

            SubscriptionSetupCommand::class => new SubscriptionSetupCommand($get(SubscriptionEngine::class)),
            SubscriptionBootCommand::class => new SubscriptionBootCommand($get(SubscriptionEngine::class)),
            SubscriptionRunCommand::class => new SubscriptionRunCommand(
                $get(SubscriptionEngine::class),
                $get(Store::class),
            ),
            SubscriptionTeardownCommand::class => new SubscriptionTeardownCommand($get(SubscriptionEngine::class)),
            SubscriptionRemoveCommand::class => new SubscriptionRemoveCommand($get(SubscriptionEngine::class)),
            SubscriptionStatusCommand::class => new SubscriptionStatusCommand($get(SubscriptionEngine::class)),
            SubscriptionPauseCommand::class => new SubscriptionPauseCommand($get(SubscriptionEngine::class)),
            SubscriptionReactivateCommand::class => new SubscriptionReactivateCommand($get(SubscriptionEngine::class)),
        };
    }

    private function getRetryStrategies(array $config, ContainerInterface $container): array
    {
        if (isset($config['subscription']['retry_strategy']) && isset($config['subscription']['retry_strategies'])) {
            throw new InvalidArgumentException(
                'Cannot use "retry_strategies" and "retry_strategy" at the same time. Use only "retry_strategies".',
            );
        }

        $strategies = [];

        foreach ($config['subscription']['retry_strategies'] ?? [] as $name => $retryConfig) {
            if ($retryConfig['type'] === 'custom') {
                $strategies[$name] = $container->get($retryConfig['service']);
                continue;
            }

            if ($retryConfig['type'] === 'clock_based') {
                $strategies[$name] = new ClockBasedRetryStrategy(
                    $container->get('event_sourcing.clock'),
                    $retryConfig['options']['base_delay'] ?? 5,
                    $retryConfig['options']['delay_factor'] ?? 2,
                    $retryConfig['options']['max_attempts'] ?? 5,
                );
                continue;
            }

            if ($retryConfig['type'] === 'no_retry') {
                $strategies[$name] = new NoRetryStrategy();
                continue;
            }

            throw new InvalidArgumentException(sprintf('Unknown retry strategy type "%s"', $retryConfig['type']));
        }

        return $strategies;
    }

    private function getStore(mixed $config, ContainerInterface $container): SubscriptionStore
    {
        $subscriptionStoreType = $config['subscription']['store']['type'];

        if ($subscriptionStoreType === 'custom' && $config['subscription']['store']['service'] === null) {
            throw new InvalidArgumentException('Custom subscription store type requires a service');
        }

        /** @var ExistingDoctrineConnection $existingDoctrineConnection */
        $existingDoctrineConnection = $container->get(ExistingDoctrineConnection::class);

        return match ($subscriptionStoreType) {
            'custom' => $container->get($config['subscription']['store']['service']),

            'in_memory' => new InMemorySubscriptionStore([], $container->get('event_sourcing.clock')),

            'static_in_memory' => StaticInMemorySubscriptionStoreFactory::create(),

            'dbal' => new DoctrineSubscriptionStore(
                $existingDoctrineConnection->getConnection(),
                $container->get('event_sourcing.clock'),
                $config['subscription']['store']['options']['table_name'] ?? 'subscriptions',
            ),

            default => throw new InvalidArgumentException(
                sprintf('Unknown subscription store type "%s"', $subscriptionStoreType),
            ),
        };
    }

    /**
     * @returns class-string $class
     */
    private function getArgumentResolvers(array $config, ContainerInterface $container): array
    {
        return array_map(
            fn(string $resolverClass): object => $container->get($resolverClass),
            array_merge(
                [
                    LookupResolver::class,
                    RecordedOnArgumentResolver::class,
                    EventArgumentResolver::class,
                    MessageArgumentResolver::class,
                ],
                $config['argument_resolvers'] ?? [],
            ),
        );
    }

    private function createSubscriptionEngine(array $config, ContainerInterface $container): SubscriptionEngine
    {
        $engine = new DefaultSubscriptionEngine(
            $container->get(Store::class),
            $container->get(SubscriptionStore::class),
            $container->get(SubscriberAccessorRepository::class),
            $container->get(RetryStrategyRepository::class),
            $container->get(LoggerInterface::class),
        );

        if ($config['subscription']['throw_on_error'] ?? false) {
            $engine = new ThrowOnErrorSubscriptionEngine($engine);
        }

        if ($config['subscription']['catch_up'] ?? false) {
            $engine = new CatchUpSubscriptionEngine($engine, $config['subscription']['catch_up']['limit'] ?? null);
        }

        return $engine;
    }

    private function createSubscriptionRebuildAfterFileChangeMiddleware(
        array $config,
        ContainerInterface $container,
    ): SubscriptionRebuildAfterFileChangeMiddleware {
        $cacheStoreName = $config['subscription']['cache_store'] ?? 'default';

        $cacheManager = $container->has(CacheManager::class)
            ? $container->get(CacheManager::class)
            : new SimpleArrayCacheManager();

        $cacheStore = $cacheManager->store($cacheStoreName);

        $subscribers = array_map(
            fn(string $subscriber) => $container->get($subscriber),
            $config['subscribers'] ?? [],
        );

        return new SubscriptionRebuildAfterFileChangeMiddleware(
            $cacheStore,
            $container->get(SubscriptionEngine::class),
            $subscribers,
            $container->get(SubscriberMetadataFactory::class),
        );
    }

    private function createEventSourcingMiddleware(
        array $config,
        ContainerInterface $container,
    ): EventSourcingMiddleware {
        $autoSetup = $config['subscription']['auto_setup']['enabled'] ?? false;
        $rebuildAfterFileChange = $config['subscription']['rebuild_after_file_change']['enabled'] ?? false;

        return new EventSourcingMiddleware(
            $autoSetup
                ? $container->get(AutoSetupMiddleware::class)
                : null,
            $rebuildAfterFileChange
                ? $container->get(SubscriptionRebuildAfterFileChangeMiddleware::class)
                : null,
        );
    }
}
