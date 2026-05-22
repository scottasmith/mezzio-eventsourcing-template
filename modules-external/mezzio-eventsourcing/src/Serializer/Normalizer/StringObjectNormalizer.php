<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Serializer\Normalizer;

use Attribute;
use Ssmiff\MezzioEventSourcing\Aggregate\SimpleStringObject;
use Patchlevel\Hydrator\Normalizer\InvalidArgument;
use Patchlevel\Hydrator\Normalizer\InvalidType;
use Patchlevel\Hydrator\Normalizer\Normalizer;
use Patchlevel\Hydrator\Normalizer\TypeAwareNormalizer;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\NullableType;

use function is_string;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_CLASS)]
final class StringObjectNormalizer implements Normalizer, TypeAwareNormalizer
{
    public function __construct(
        /** @var class-string<SimpleStringObject>|null */
        private string|null $stringObjectClass = null,
    ) {
    }

    public function normalize(mixed $value): string|null
    {
        if ($value === null) {
            return null;
        }

        if (!$value instanceof SimpleStringObject) {
            throw InvalidArgument::withWrongType(SimpleStringObject::class, $value);
        }

        return $value->toString();
    }

    public function denormalize(mixed $value): SimpleStringObject|null
    {
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            throw InvalidArgument::withWrongType('string', $value);
        }

        $class = $this->stringObjectClass();

        return $class::fromString($value);
    }

    /** @return class-string<SimpleStringObject> */
    public function stringObjectClass(): string
    {
        if ($this->stringObjectClass === null) {
            throw InvalidType::missingType();
        }

        return $this->stringObjectClass;
    }

    public function handleType(?Type $type): void
    {
        if ($this->stringObjectClass !== null || $type === null) {
            return;
        }

        if ($type instanceof NullableType) {
            $type = $type->getWrappedType();
        }

        $this->stringObjectClass = $type->getClassName();
    }
}
