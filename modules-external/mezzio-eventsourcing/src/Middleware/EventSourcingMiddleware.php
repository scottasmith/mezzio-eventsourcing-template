<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Middleware;

use Laminas\Diactoros\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class EventSourcingMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly AutoSetupMiddleware|null $autoSetupMiddleware = null,
        private readonly SubscriptionRebuildAfterFileChangeMiddleware|null $subscriptionRebuildAfterFileChangeMiddleware = null,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $dummyHandler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response();
            }
        };

        $this->autoSetupMiddleware?->process($request, $dummyHandler);
        $this->subscriptionRebuildAfterFileChangeMiddleware?->process($request, $dummyHandler);

        return $handler->handle($request);
    }
}
