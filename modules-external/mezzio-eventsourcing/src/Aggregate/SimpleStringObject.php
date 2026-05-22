<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Aggregate;

use Ssmiff\MezzioEventSourcing\Serializer\Normalizer\StringObjectNormalizer;

#[StringObjectNormalizer]
interface SimpleStringObject
{
    public function toString(): string;

    public static function fromString(string $value): self;
}
