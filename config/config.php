<?php

return [
    'database' => [
        'driver' => 'pgsql',
        'host' => 'localhost',
        'port' => '5432',
        'database' => 'sunfinance',
        'username' => 'sunfinance',
        'password' => 'sunfinance123',
        'charset' => 'utf8',
    ],
    'logging' => [
        'path' => __DIR__ . '/../storage/logs/app.log',
        'level' => 'info', // debug, info, warning, error
    ],
];
