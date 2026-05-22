<?php

declare(strict_types=1);

$rootDir = dirname(__DIR__, 2);

return [
    'doctrine' => [
        'connections' => [
            'default' => [
                'driver' => 'pdo_pgsql',
                'host' => 'localhost',
                'port' => 5432,
                'dbname' => 'ddd',
                'user' => 'postgres',
                'password' => 'psql',
                'charset' => 'utf8',
            ],

            'event_sourcing' => [
                'driver' => 'pdo_pgsql',
                'host' => 'localhost',
                'port' => 5432,
                'dbname' => 'ddd',
                'user' => 'postgres',
                'password' => 'psql',
                'charset' => 'utf8',
                'search_path' => 'event_sourcing',
            ],
        ],

        'migrations' => [
            'default' => [
                'migrations_paths' => [
                    'Migrations\\App' => realpath($rootDir . '/modules/App/migrations'),
                ],
                'table_storage' => [
                    'table_name' => 'doctrine_migration_versions',
                ],
            ],

            'event_sourcing' => [
                'migrations_paths' => [
                    'Migrations\\EventSourcing' => realpath($rootDir . '/modules/EventSourcing/migrations'),
                ],
                'table_storage' => [
                    'table_name' => 'doctrine_migration_versions',
                ],
            ],
        ],

        'orm' => [
//            'default' => [
//                'mapping_driver' => 'attribute',
//                'entity_paths' => [
//                    realpath($rootDir . '/modules/Database/src/Entities'),
//                ],
//                'dev_mode' => true,
//                'proxy_dir' => $rootDir . '/data/cache/doctrine/proxy',
//            ],
        ],
    ],
];
