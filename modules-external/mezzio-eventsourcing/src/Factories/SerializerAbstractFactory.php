<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Factories;

use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Patchlevel\EventSourcing\Message\Serializer\DefaultHeadersSerializer;
use Patchlevel\EventSourcing\Message\Serializer\HeadersSerializer;
use Patchlevel\EventSourcing\Metadata\Event\AttributeEventRegistryFactory;
use Patchlevel\EventSourcing\Metadata\Event\EventRegistry;
use Patchlevel\EventSourcing\Metadata\Message\AttributeMessageHeaderRegistryFactory;
use Patchlevel\EventSourcing\Metadata\Message\MessageHeaderRegistry;
use Patchlevel\EventSourcing\Serializer\DefaultEventSerializer;
use Patchlevel\EventSourcing\Serializer\Encoder\Encoder;
use Patchlevel\EventSourcing\Serializer\EventSerializer;
use Patchlevel\EventSourcing\Serializer\Upcast\Upcaster;
use Patchlevel\Hydrator\Hydrator;
use Psr\Container\ContainerInterface;

use function in_array;

class SerializerAbstractFactory implements AbstractFactoryInterface
{
    public function canCreate(ContainerInterface $container, string $requestedName): bool
    {
        return in_array(
            $requestedName,
            [EventRegistry::class, EventSerializer::class, MessageHeaderRegistry::class, HeadersSerializer::class],
        );
    }

    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): EventRegistry|EventSerializer|MessageHeaderRegistry|HeadersSerializer {
        $config = $container->get('config')['event-sourcing'] ?? [];

        return match ($requestedName) {
            EventRegistry::class => new AttributeEventRegistryFactory()->create($config['events'] ?? []),
            EventSerializer::class => new DefaultEventSerializer(
                $container->get(EventRegistry::class),
                $container->get(Hydrator::class),
                $container->get(Encoder::class),
                $container->get(Upcaster::class),
            ),
            MessageHeaderRegistry::class => new AttributeMessageHeaderRegistryFactory()->create(
                $config['headers'] ?? [],
            ),
            HeadersSerializer::class => new DefaultHeadersSerializer(
                $container->get(MessageHeaderRegistry::class),
                $container->get(Hydrator::class),
                $container->get(Encoder::class),
            ),
        };
    }
}
