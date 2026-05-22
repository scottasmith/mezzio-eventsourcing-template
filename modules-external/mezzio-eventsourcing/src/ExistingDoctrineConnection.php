<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing;

use Doctrine\DBAL\Connection;

interface ExistingDoctrineConnection
{
    public function getConnection(?string $mame = null): Connection;
}
