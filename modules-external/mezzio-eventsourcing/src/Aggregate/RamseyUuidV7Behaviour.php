<?php

namespace Ssmiff\MezzioEventSourcing\Aggregate;

use Patchlevel\EventSourcing\Aggregate\RamseyUuidV7Behaviour as BaseRamseyUuidV7Behaviour;

trait RamseyUuidV7Behaviour
{
    use BaseRamseyUuidV7Behaviour;

    public function __toString(): string
    {
        return $this->toString();
    }

    public function equalTo(self $other): bool
    {
        return $this->id->equals($other->id);
    }
}
