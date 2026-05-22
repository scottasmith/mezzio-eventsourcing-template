<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use DateInterval;
use Patchlevel\EventSourcing\Store\Store;
use Patchlevel\EventSourcing\Subscription\Engine\GapResolverStoreMessageLoader;
use Patchlevel\EventSourcing\Subscription\Engine\MessageLoader;
use Patchlevel\EventSourcing\Subscription\Engine\StoreMessageLoader;
use Psr\Container\ContainerInterface;

class MessageLoaderFactory
{
    public function __invoke(ContainerInterface $container): MessageLoader
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        if ($config['subscription']['gap_detection']['enabled'] ?? false) {
            return new GapResolverStoreMessageLoader(
                $container->get(Store::class),
                $container->get('event_sourcing.clock'),
                $config['subscription']['gap_detection']['retries_in_ms'] ?? [0, 5, 50, 500],
                new DateInterval(
                    $config['subscription']['gap_detection']['detection_window'] ?? 'PT5M',
                ),

            );
        }

        return new StoreMessageLoader($container->get(Store::class));
    }
}
