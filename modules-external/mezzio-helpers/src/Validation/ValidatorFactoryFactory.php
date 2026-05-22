<?php

declare(strict_types=1);

namespace Ssmiff\MezzioHelpers\Validation;

use Psr\Container\ContainerInterface;
use Somnambulist\Components\Validation\Factory;

class ValidatorFactoryFactory
{
    public function __invoke(ContainerInterface $container): Factory
    {
        /** @var array<class-string> $config */
        $rules = $container->get('config')['validation']['rules'] ?? [];

        $validator = new Factory();

        foreach ($rules as $ruleName => $rule) {
            $instance = null;

            if ($container->has($rule)) {
                $instance = $container->get($rule);
            }

            $instance ??= new $rule();

            $validator->addRule($ruleName, $instance);
        }

        $messages = $validator->messages();
        $messages->add(
            'en',
            $container->get('config')['validation']['messages'] ?? [],
        );

        return $validator;
    }
}
