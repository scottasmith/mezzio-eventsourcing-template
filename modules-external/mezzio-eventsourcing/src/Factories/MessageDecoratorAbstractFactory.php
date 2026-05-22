<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Patchlevel\EventSourcing\Metadata\Event\EventMetadataFactory;
use Patchlevel\EventSourcing\Repository\MessageDecorator\ChainMessageDecorator;
use Patchlevel\EventSourcing\Repository\MessageDecorator\MessageDecorator;
use Patchlevel\EventSourcing\Repository\MessageDecorator\SplitStreamDecorator;
use Psr\Container\ContainerInterface;

use function in_array;
use function array_merge;

class MessageDecoratorAbstractFactory implements AbstractFactoryInterface
{
    public function canCreate(ContainerInterface $container, string $requestedName): bool
    {
        $config = $container->get('config')['event-sourcing'] ?? [];

        return in_array(
            $requestedName,
            [
                MessageDecorator::class,
                SplitStreamDecorator::class,
            ] + $config['message_decorator'] ?? [],
        );
    }

    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): mixed {
        if (SplitStreamDecorator::class === $requestedName) {
            return new SplitStreamDecorator($container->get(EventMetadataFactory::class));
        }

        $config = $container->get('config')['event-sourcing'] ?? [];

        $messageDecorators = array_merge(
            $config['message_decorator'] ?? [],
            [SplitStreamDecorator::class],
        );

        if (MessageDecorator::class === $requestedName) {
            $decorators = array_map(
                fn(string $name): callable => $container->get($name),
                $messageDecorators,
            );

            return new ChainMessageDecorator($decorators);
        }

        if (in_array($requestedName, $messageDecorators, true)) {
            return $container->get($requestedName);
        }
    }
}
