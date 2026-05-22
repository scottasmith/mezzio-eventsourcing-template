<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Logging;

use Monolog\Handler\AbstractHandler;
use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Ssmiff\MezzioHelpers\Config;

class LoggerFactory
{
    public function __invoke(ContainerInterface $container): LoggerInterface
    {
        $config = $container->get(Config::class);

        $config->get('logger');

        $logger = new Logger($config->get('app.name'));
        $logger->pushHandler($this->createHandler($config));

        return $logger;
    }

    private function createHandler(mixed $config): AbstractHandler
    {
        return match ($config->get('logger.handler')) {
            'stderr' => new StreamHandler('php://stderr', \Monolog\Level::Error),

            default => new NullHandler(),
        };
    }
}
