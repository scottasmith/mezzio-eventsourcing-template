<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Validation\Rules;

use BackedEnum;
use InvalidArgumentException;
use Somnambulist\Components\Validation\Rule;

class Enum extends Rule
{
    protected ?string $name = 'enum';
    protected string $message = 'rule.enum';

    public function fillParameters(array $params): self
    {
        if (1 !== count($params)) {
            throw new InvalidArgumentException('Enum rule requires exactly one parameter');
        }

        $enum = $params[0];

        $this->params['enum'] = $enum;
        $this->params['allowed_values'] = array_map(fn(BackedEnum $e) => $e->value, $enum::cases());

        return $this;
    }

    public function check(mixed $value): bool
    {
        $this->assertHasRequiredParameters(['allowed_values']);

        if (is_array($value)) {
            return (bool)array_all(
                $value,
                fn($v) => in_array($v, $this->parameter('allowed_values'), true),
            );
        }

        return in_array($value, $this->parameter('allowed_values'), true);
    }
}
