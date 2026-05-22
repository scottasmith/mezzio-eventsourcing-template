<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Validation;

use Somnambulist\Components\Validation\Factory;

abstract class AbstractRequestValidator
{
    public Payload $validData;

    public function __construct(private readonly Factory $factory) {}

    abstract public function rules(): array;

    /**
     * @throws ValidationException
     */
    public function validate(array $input): Payload
    {
        $validation = $this->factory->make($input, $this->rules());
        $validation->validate();

        if ($validation->fails()) {
            throw new ValidationException($validation->errors());
        }

        $this->validData = new Payload($validation->getValidData());
        return $this->validData;
    }
}
