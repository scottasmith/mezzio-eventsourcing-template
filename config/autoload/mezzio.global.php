<?php

declare(strict_types=1);

use Ssmiff\MezzioHelpers\Environment;
use Symfony\Component\VarDumper\Command\ServerDumpCommand;

return [
    'mezzio' => [
        // Provide templates for the error handling middleware to use when
        // generating responses.
        'error_handler' => [
            'template_404'   => 'error::404',
            'template_error' => 'error::error',
        ],
    ],

    'app' => [
        'name' => env('APP_NAME', 'mezzio-app'),
        'env' => env('APP_ENV', Environment::Production->value),
        'url' => env('APP_URL'),
    ],
];
