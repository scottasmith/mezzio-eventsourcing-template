<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Middleware;

use Patchlevel\EventSourcing\Subscription\Engine\SubscriptionEngine;
use Patchlevel\EventSourcing\Subscription\Engine\SubscriptionEngineCriteria;
use Patchlevel\EventSourcing\Subscription\Status;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class AutoSetupMiddleware implements MiddlewareInterface
{
    /**
     * @param list<string>|null $ids
     * @param list<string>|null $groups
     */
    public function __construct(
        private readonly SubscriptionEngine $subscriptionEngine,
        private readonly array|null $ids,
        private readonly array|null $groups,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $subscriptions = $this->subscriptionEngine->subscriptions(
            new SubscriptionEngineCriteria(
                $this->ids,
                $this->groups,
            ),
        );

        $ids = [];

        foreach ($subscriptions as $subscription) {
            if ($subscription->status() !== Status::New) {
                continue;
            }

            $ids[] = $subscription->id();
        }

        $this->subscriptionEngine->setup(
            new SubscriptionEngineCriteria($ids),
            true,
        );

        return $handler->handle($request);
    }
}
