<?php

declare(strict_types=1);

use Laminas\ServiceManager\ServiceManager;

// Initialise HTML var-dumper
require __DIR__ . '/var-dumper.php';

// Load configuration
$config = require __DIR__ . '/config.php';

$dependencies = $config['dependencies'];
$dependencies['services']['config'] = $config;

// Build container
return new ServiceManager($dependencies);
