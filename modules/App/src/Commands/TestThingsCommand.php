<?php

declare(strict_types=1);

namespace App\Commands;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

#[AsCommand(name: 'projections:things')]
class TestThingsCommand extends Command
{
    public function __invoke(): int
    {

        return Command::SUCCESS;
    }
}