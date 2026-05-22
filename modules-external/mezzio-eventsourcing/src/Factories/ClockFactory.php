<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use DateTimeImmutable;
use Patchlevel\EventSourcing\Clock\FrozenClock;
use Patchlevel\EventSourcing\Clock\SystemClock;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;

class ClockFactory
{
    public function __invoke(ContainerInterface $container): ClockInterface
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        $freeze = $config['clock.freeze'] ?? null;
        if ($freeze !== null) {
            return new FrozenClock(new DateTimeImmutable($freeze));
        }

        $service = $config['clock.service'] ?? null;
        if ($service !== null) {
            return $container->get($service);
        }

        return new SystemClock();
    }
}
