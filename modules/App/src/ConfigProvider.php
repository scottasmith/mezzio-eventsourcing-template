<?php

declare(strict_types=1);

namespace App;

use App\Commands\TestThingsCommand;

/**
 * The configuration provider for the App module
 *
 * @see https://docs.laminas.dev/laminas-component-installer/
 */
class ConfigProvider
{
    /**
     * Returns the configuration array
     *
     * To add a bit of a structure, each section is defined in a separate
     * method which returns an array with its configuration.
     */
    public function __invoke(): array
    {
        return [
            'dependencies' => $this->getDependencies(),
            'templates' => $this->getTemplates(),
            'laminas-cli' => $this->getCommands(),
        ];
    }

    /**
     * Returns the container dependencies
     */
    public function getDependencies(): array
    {
        return [
            'invokables' => [
                \App\Handler\PingHandler::class => \App\Handler\PingHandler::class,
                TestThingsCommand::class => TestThingsCommand::class,

            ],
            'factories' => [
                \App\Handler\HomePageHandler::class => \App\Handler\HomePageHandlerFactory::class,
            ],
        ];
    }

    /**
     * Returns the templates configuration
     */
    public function getTemplates(): array
    {
        return [
            'paths' => [
                'app' => [__DIR__ . '/../templates/app'],
                'error' => [__DIR__ . '/../templates/error'],
                'layout' => [__DIR__ . '/../templates/layout'],
            ],
        ];
    }

    private function getCommands(): array
    {
        return [
            'commands' => [
                'projections:things' => TestThingsCommand::class,
            ],
        ];
    }
}
