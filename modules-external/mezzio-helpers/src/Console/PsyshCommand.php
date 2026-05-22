<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Console;

use Psr\Container\ContainerInterface;
use Psy\Shell;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:psysh', description: 'Launch an interactive PsySH shell with Mezzio')]
class PsyshCommand extends Command
{
    public function __construct(private readonly ContainerInterface $container)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $variables = [
            'container' => $this->container,
        ];

        $shell = new Shell();
        $shell->setScopeVariables($variables);
        $shell->run();

        return Command::SUCCESS;
    }
}
