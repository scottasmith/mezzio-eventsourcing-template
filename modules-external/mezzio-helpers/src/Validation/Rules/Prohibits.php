<?php
declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Validation\Rules;

use BackedEnum;
use Somnambulist\Components\Validation\Rule;

class Prohibits extends Rule
{
    protected ?string $name = 'prohibits';
    protected string $message = 'rule.prohibits';
    protected bool $implicit = true;

    public function fillParameters(array $params): Rule
    {
        $this->params['field'] = array_shift($params);

        return $this;
    }

    public function field(string $field): self
    {
        $this->params['field'] = $field;

        return $this;
    }

    public function check(mixed $value): bool
    {
        $this->assertHasRequiredParameters(['field']);

        $anotherAttribute = $this->parameter('field');
        $anotherValue = $this->attribute()->value($anotherAttribute);

        if (null === $value) {
            return true;
        }
        
        return null === $anotherValue;
    }
}
