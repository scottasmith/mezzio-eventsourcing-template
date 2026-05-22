<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Validation;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Psr\Container\ContainerInterface;
use Somnambulist\Components\Validation\Factory;

class InputValidationFactory implements FactoryInterface
{
    public function __invoke(
        ContainerInterface $container,
        string $requestedName,
        ?array $options = null,
    ): AbstractRequestValidator {
        $validator = $container->get(Factory::class);

        return new $requestedName($validator);
    }
}
