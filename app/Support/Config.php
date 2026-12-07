<?php

declare(strict_types=1);

namespace TaskTrack\Support;

final class Config
{
    public static function load(): array
    {
        $directory = dirname(__DIR__, 2) . '/config';
        $config = require $directory . '/defaults.php';

        if (is_file($directory . '/local.php')) {
            $config = array_replace_recursive($config, require $directory . '/local.php');
        }

        $environment = [
            'host' => 'TASKTRACK_DB_HOST',
            'port' => 'TASKTRACK_DB_PORT',
            'name' => 'TASKTRACK_DB_NAME',
            'user' => 'TASKTRACK_DB_USER',
            'password' => 'TASKTRACK_DB_PASSWORD',
            'ssl_ca' => 'TASKTRACK_DB_SSL_CA',
            'ssl_ca_pem' => 'TASKTRACK_DB_SSL_CA_PEM',
        ];
        foreach ($environment as $key => $variable) {
            $value = getenv($variable);
            if ($value !== false) {
                $config['database'][$key] = $value;
            }
        }

        $storagePath = getenv('TASKTRACK_STORAGE_PATH');
        if ($storagePath !== false && $storagePath !== '') {
            $config['storage_path'] = $storagePath;
        }

        $config['on_render'] = getenv('RENDER') === 'true';
        if ($config['on_render'] && $config['database']['ssl_ca'] === '') {
            $config['database']['ssl_ca'] = '/etc/secrets/aiven-ca.pem';
        }

        return $config;
    }
}
