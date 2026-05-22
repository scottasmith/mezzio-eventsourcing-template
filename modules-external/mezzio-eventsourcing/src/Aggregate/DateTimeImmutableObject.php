<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Aggregate;

use DateTimeImmutable;

interface DateTimeImmutableObject
{
    public function toString(): string;

    public static function fromDateTimeImmutable(DateTimeImmutable $value): self;
}
