<?php

declare(strict_types=1);

return [
    'event_sourcing' => [
        'doctrine' => [
            'connections' => [
                // Example connection — override in local config
                // 'default' => [
                //     'driver' => 'pdo_pgsql',
                //     'host'   => 'localhost',
                //     'port'   => 5432,
                //     'dbname' => 'event_store',
                //     'user'   => 'postgres',
                //     'password' => '',
                // ],
            ],

            'migrations' => [
                // Keyed by connection name, each entry configures doctrine/migrations for that connection
                // 'default' => [
                //     'migrations_paths' => [
                //         'EventSourcing\\Migration' => __DIR__ . '/../migrations',
                //     ],
                //     'table_storage' => [
                //         'table_name' => 'doctrine_migration_versions',
                //     ],
                // ],
            ],
        ],
    ],
];
