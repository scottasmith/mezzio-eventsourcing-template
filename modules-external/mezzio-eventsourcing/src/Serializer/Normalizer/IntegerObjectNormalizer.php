<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Serializer\Normalizer;

use Attribute;
use Ssmiff\MezzioEventSourcing\Aggregate\SimpleIntegerObject;
use Patchlevel\Hydrator\Normalizer\InvalidArgument;
use Patchlevel\Hydrator\Normalizer\InvalidType;
use Patchlevel\Hydrator\Normalizer\Normalizer;
use Patchlevel\Hydrator\Normalizer\TypeAwareNormalizer;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\NullableType;

use function is_int;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_CLASS)]
final class IntegerObjectNormalizer implements Normalizer, TypeAwareNormalizer
{
    public function __construct(
        /** @var class-string<SimpleIntegerObject>|null */
        private string|null $integerObjectClass = null,
    ) {
    }

    public function normalize(mixed $value): int|null
    {
        if ($value === null) {
            return null;
        }

        if (!$value instanceof SimpleIntegerObject) {
            throw InvalidArgument::withWrongType(SimpleIntegerObject::class, $value);
        }

        return $value->toInteger();
    }

    public function denormalize(mixed $value): SimpleIntegerObject|null
    {
        if ($value === null) {
            return null;
        }

        if (!is_int($value)) {
            throw InvalidArgument::withWrongType('int', $value);
        }

        $class = $this->integerObjectClass();

        return $class::fromInteger($value);
    }

    /** @return class-string<SimpleIntegerObject> */
    public function integerObjectClass(): string
    {
        if ($this->integerObjectClass === null) {
            throw InvalidType::missingType();
        }

        return $this->integerObjectClass;
    }

    public function handleType(?Type $type): void
    {
        if ($this->integerObjectClass !== null || $type === null) {
            return;
        }

        if ($type instanceof NullableType) {
            $type = $type->getWrappedType();
        }

        $this->integerObjectClass = $type->getClassName();
    }
}
