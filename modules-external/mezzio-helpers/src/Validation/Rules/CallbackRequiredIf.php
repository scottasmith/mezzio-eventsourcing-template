<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Validation\Rules;

use Closure;
use Somnambulist\Components\Validation\Rules\Required;

class CallbackRequiredIf extends Required
{
    protected bool $implicit = true;
    protected string $message = 'rule.required';

    public function __construct(private Closure $callback) {}

    public function check(mixed $value): bool
    {
        $requiredValidator = $this->validation->factory()->rule('required');
        $input = $this->validation->input();

        $callback = $this->callback->bindTo($this, $this);

        if ($callback($value, $input)) {
            $this->setAttributeAsRequired();

            return $requiredValidator->check($value);
        }

        return true;
    }
}
