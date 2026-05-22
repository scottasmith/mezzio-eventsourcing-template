<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Console;

use Psr\Container\ContainerInterface;

class PsyshCommandFactory
{
    public function __invoke(ContainerInterface $container): PsyshCommand {
        return new PsyshCommand($container);
    }
}
