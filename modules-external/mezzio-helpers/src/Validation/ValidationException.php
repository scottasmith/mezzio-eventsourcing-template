<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Validation;

use Exception;
use Somnambulist\Components\Validation\ErrorBag;

final class ValidationException extends Exception
{
    public function __construct(
        public readonly ErrorBag $errors,
        string $message = 'Validation failed',
        int $code = 422,
    ) {
        parent::__construct($message, $code);
    }

    public function getErrors(): ErrorBag
    {
        return $this->errors;
    }
}
