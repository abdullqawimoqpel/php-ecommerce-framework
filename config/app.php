<?php

/**
 * Application Configuration
 * Purpose: Centralizes all application-level settings.
 * Problem it solves: Provides a single source of truth for app configuration.
 * Internal working explanation: Returns configuration array with environment-based values.
 */

return [
    'name' => getenv('APP_NAME') ?: 'PHP Ecommerce Framework',
    'env' => getenv('APP_ENV') ?: 'production',
    'debug' => (bool) (getenv('APP_DEBUG') ?: false),
    'url' => getenv('APP_URL') ?: 'http://localhost',
    'timezone' => getenv('APP_TIMEZONE') ?: 'UTC',

    'cache' => [
        'driver' => getenv('CACHE_DRIVER') ?: 'file',
        'path' => __DIR__ . '/../storage/cache',
        'ttl' => 3600,
    ],

    'session' => [
        'lifetime' => 120, // minutes
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Strict',
    ],

    'auth' => [
        'table' => 'users',
        'password_algo' => PASSWORD_ARGON2ID,
    ],

    'rate_limit' => [
        'max_attempts' => 60,
        'decay_minutes' => 1,
    ],
];
