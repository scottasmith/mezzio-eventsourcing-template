<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Middleware;

use Patchlevel\EventSourcing\Metadata\Subscriber\AttributeSubscriberMetadataFactory;
use Patchlevel\EventSourcing\Metadata\Subscriber\SubscriberMetadataFactory;
use Patchlevel\EventSourcing\Subscription\Engine\SubscriptionEngine;
use Patchlevel\EventSourcing\Subscription\Engine\SubscriptionEngineCriteria;
use Patchlevel\EventSourcing\Subscription\RunMode;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\SimpleCache\CacheInterface;
use ReflectionClass;

use function filemtime;

final class SubscriptionRebuildAfterFileChangeMiddleware implements MiddlewareInterface
{
    /** @param iterable<object> $subscribers */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly SubscriptionEngine $subscriptionEngine,
        private readonly iterable $subscribers,
        private readonly SubscriberMetadataFactory $metadataFactory = new AttributeSubscriberMetadataFactory(),
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $toRemove = [];
        $cacheData = [];

        foreach ($this->subscribers as $subscriber) {
            $metadata = $this->metadataFactory->metadata($subscriber::class);

            if ($metadata->runMode !== RunMode::FromBeginning) {
                continue;
            }

            /** @var int|null $lastModified */
            $lastModified = $this->cache->get($metadata->id);

            if ($lastModified === null) {
                $this->cache->set($metadata->id, $this->getLastModifiedTime($subscriber));

                continue;
            }

            $currentModified = $this->getLastModifiedTime($subscriber);

            if ($lastModified === $currentModified) {
                continue;
            }

            $toRemove[] = $metadata->id;
            $cacheData[$metadata->id] = $currentModified;
        }

        $criteria = new SubscriptionEngineCriteria($toRemove);

        $this->subscriptionEngine->remove($criteria);
        $this->subscriptionEngine->setup($criteria);
        $this->subscriptionEngine->boot($criteria);

        foreach ($cacheData as $id => $lastModified) {
            $this->cache->set($id, $lastModified);
        }

        return $handler->handle($request);
    }

    private function getLastModifiedTime(object $subscriber): int|null
    {
        $filename = new ReflectionClass($subscriber)->getFileName();

        if ($filename === false) {
            return null;
        }

        $lastModified = filemtime($filename);

        if ($lastModified === false) {
            return null;
        }

        return $lastModified;
    }
}
