<?php

declare(strict_types=1);

use EventSourcing\EventSourcingExistingDoctrineConnectionFactory;
use Ssmiff\MezzioEventSourcing\ExistingDoctrineConnection;

return [
    'dependencies' => [
        'factories' => [
            ExistingDoctrineConnection::class => EventSourcingExistingDoctrineConnectionFactory::class,
        ],
    ],

    'event-sourcing' => [
        'cryptography' => [
            'enabled' => true,
        ],

        'event_bus' => [
            'enabled' => true,
        ],

        /*
         |--------------------------------------------------------------------------
         | Events, Aggregates, Headers
         |--------------------------------------------------------------------------
         |
         | Here you can define the paths where the package should look for
         | events, aggregates and headers.
         |
         */
        'events' => [
            dirname(__DIR__, 2) . '/modules',
        ],
        'aggregates' => [
            dirname(__DIR__, 2) . '/modules',
        ],
        'headers' => [],

        /*
         |--------------------------------------------------------------------------
         | Services
         |--------------------------------------------------------------------------
         |
         | Here you can define your own services.
         |
         | Upcaster: Upcasters are used to convert old events to new events.
         | Message Decorator: Message Decorators are used to decorate messages.
         | Listener: Listeners are used to listen to events in the event bus.
         | Subscriber: Subscribers are used to subscribe to events for subscription engine.
         | Argument Resolver: Argument Resolvers are used to resolve arguments for subscribers.
         |
         */
        'upcaster' => [
            // App\Upcaster\YourUpcaster::class
        ],
        'message_decorator' => [
            // App\MessageDecorator\YourMessageDecorator::class
        ],
        'listeners' => [
            // App\Listener\YourListener::class
        ],
        'subscribers' => [
            // App\Subscribers\YourSubscriber::class
        ],
        'argument_resolvers' => [
            // App\ArgumentResolvers\YourResolver::class
        ],
    ],
];
