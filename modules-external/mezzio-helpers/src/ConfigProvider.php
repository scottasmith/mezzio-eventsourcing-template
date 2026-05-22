<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers;

use Dflydev\DotAccessData\Data;
use Laminas\ServiceManager\AbstractFactory\ReflectionBasedAbstractFactory;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Somnambulist\Components\Validation\Factory as ValidatorFactory;
use Ssmiff\MezzioHelpers\Clock\SystemClock;
use Ssmiff\MezzioHelpers\Console\PsyshCommand;
use Ssmiff\MezzioHelpers\Console\PsyshCommandFactory;
use Ssmiff\MezzioHelpers\Doctrine\ConnectionManager;
use Ssmiff\MezzioHelpers\Doctrine\Container\MigrationFactory;
use Ssmiff\MezzioHelpers\Doctrine\Container\MigrationFactoryFactory;
use Ssmiff\MezzioHelpers\Doctrine\Container\PostgresConnectionManagerFactory;
use Ssmiff\MezzioHelpers\Logging\LoggerFactory;
use Ssmiff\MezzioHelpers\Validation\Rules\Enum;
use Ssmiff\MezzioHelpers\Validation\Rules\Prohibits;
use Ssmiff\MezzioHelpers\Validation\ValidatorFactoryFactory;

class ConfigProvider
{
    public function __invoke(): array
    {
        return [
            'dependencies' => $this->getDependencies(),

            'laminas-cli' => $this->getLaminasCommands(),

            'logger' => [
                'handler' => 'stderr',
            ],

            'validation' => $this->getValidationConfig(),
        ];
    }

    private function getDependencies(): array
    {
        return [
            'abstract_factories' => [
                ReflectionBasedAbstractFactory::class,
            ],

            'factories' => [
                // Config
                Config::class => fn(
                    ContainerInterface $container,
                )
                    => new Config(new Data($container->get('config') ?? [])),

                // Clock
                ClockInterface::class => fn() => new SystemClock(),

                // Logger
                LoggerInterface::class => LoggerFactory::class,

                // Doctrine
                ConnectionManager::class => PostgresConnectionManagerFactory::class,
                MigrationFactory::class => MigrationFactoryFactory::class,

                // Command
                PsyshCommand::class => PsyshCommandFactory::class,

                // Validation
                ValidatorFactory::class => ValidatorFactoryFactory::class,
            ],
        ];
    }

    private function getLaminasCommands(): array
    {
        return [
            'commands' => [
                'psysh' => PsyshCommand::class,
            ],
        ];
    }

    private function getValidationConfig(): array
    {
        return [
            'rules' => [
                'enum' => Enum::class,
                'prohibits' => Prohibits::class,
                // 'rule-name' => CustomRule::class,
            ],

            'messages' => [
                'rule.enum' => ':attribute must be one of :allowed_values',
                'rule.prohibits' => ':attribute must not exist with :field',
            ],
        ];
    }
}
