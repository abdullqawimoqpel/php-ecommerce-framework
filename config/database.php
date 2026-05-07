<?php

/**
 * Database Configuration
 * Purpose: Centralizes all database connection settings.
 * Problem it solves: Separates configuration from code, allowing easy environment-specific setup.
 * Internal working explanation: Returns an array of connection parameters loaded from
 * environment variables with sensible defaults for development.
 */

return [
    'default' => getenv('DB_CONNECTION') ?: 'mysql',

    'connections' => [
        'mysql' => [
            'driver' => 'mysql',
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => getenv('DB_PORT') ?: '3306',
            'database' => getenv('DB_DATABASE') ?: 'ecommerce',
            'username' => getenv('DB_USERNAME') ?: 'root',
            'password' => getenv('DB_PASSWORD') ?: '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'persistent' => false,
        ],

        'sqlite' => [
            'driver' => 'sqlite',
            'database' => getenv('DB_DATABASE') ?: __DIR__ . '/../storage/database.sqlite',
        ],
    ],
];
