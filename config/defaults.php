<?php

declare(strict_types=1);

return [
    'database' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'tasktrack',
        'user' => 'tasktrack',
        'password' => '',
        'ssl_ca' => '',
    ],
    'require_https' => false,
    'storage_path' => dirname(__DIR__) . '/storage',
];
