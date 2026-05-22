<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Aggregate;

use Ssmiff\MezzioEventSourcing\Serializer\Normalizer\IntegerObjectNormalizer;

#[IntegerObjectNormalizer]
interface SimpleIntegerObject
{
    public function toInteger(): int;

    public static function fromInteger(int $value): self;
}
