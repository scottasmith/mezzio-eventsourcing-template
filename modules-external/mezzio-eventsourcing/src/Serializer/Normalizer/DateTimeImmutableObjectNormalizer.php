<?php

declare(strict_types=1);

namespace Ssmiff\MezzioEventSourcing\Serializer\Normalizer;

use Attribute;
use DateTimeImmutable;
use Ssmiff\MezzioEventSourcing\Aggregate\DateTimeImmutableObject;
use Patchlevel\Hydrator\Normalizer\InvalidArgument;
use Patchlevel\Hydrator\Normalizer\InvalidType;
use Patchlevel\Hydrator\Normalizer\Normalizer;
use Patchlevel\Hydrator\Normalizer\TypeAwareNormalizer;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\NullableType;

use function is_string;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_CLASS)]
final class DateTimeImmutableObjectNormalizer implements Normalizer, TypeAwareNormalizer
{
    /**
     * @param string $format
     * @param class-string|null $objectClass
     */
    public function __construct(
        private readonly string $format = DateTimeImmutable::ATOM,
        private ?string $objectClass = null,
    ) {}

    public function normalize(mixed $value): string|null
    {
        if ($value === null) {
            return null;
        }

        if (!$value instanceof DateTimeImmutableObject) {
            throw InvalidArgument::withWrongType('DateTimeImmutableObject|null', $value);
        }

        return $value->toString($this->format);
    }

    public function denormalize(mixed $value): DateTimeImmutableObject|null
    {
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            throw InvalidArgument::withWrongType('string|null', $value);
        }

        $class = $this->objectClass();

        $date = DateTimeImmutable::createFromFormat($this->format, $value);

        if ($date === false) {
            throw new InvalidArgument();
        }

        return $class::fromDateTimeImmutable($date);
    }

    /** @return class-string<DateTimeImmutableObject> */
    public function objectClass(): string
    {
        if ($this->objectClass === null) {
            throw InvalidType::missingType();
        }

        return $this->objectClass;
    }

    public function handleType(?Type $type): void
    {
        if ($this->objectClass !== null || $type === null) {
            return;
        }

        if ($type instanceof NullableType) {
            $type = $type->getWrappedType();
        }

        $this->objectClass = $type->getClassName();
    }
}
