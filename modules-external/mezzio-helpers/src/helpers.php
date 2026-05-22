<?php

declare(strict_types=1);

use Ssmiff\MezzioHelpers\Env;

if (!function_exists('env')) {
    function env(string $key, $default = null)
    {
        return Env::get($key, $default);
    }
}
