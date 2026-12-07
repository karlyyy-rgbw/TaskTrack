<?php

declare(strict_types=1);

namespace TaskTrack\Support;

use PDO;
use PDOException;

final class Database
{
    private ?PDO $pdo = null;

    public function __construct(private array $config)
    {
    }

    public function connection(): PDO
    {
        if ($this->pdo === null) {
            $config = $this->config;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_FOUND_ROWS => true,
                PDO::ATTR_TIMEOUT => 4,
            ];
            $ca = $config['ssl_ca'] ?? '';
            $pem = trim(str_replace(['\\r\\n', '\\n'], "\n", $config['ssl_ca_pem'] ?? ''));
            $host = trim($config['host']);
            $port = trim((string) $config['port']);
            $temporaryCa = null;
            try {
                if ($pem !== '') {
                    if (@openssl_x509_read($pem) === false) {
                        error_log('TaskTrack database connection: TASKTRACK_DB_SSL_CA_PEM does not contain a readable certificate.');
                        throw new PDOException('Invalid database CA certificate text.');
                    }
                    $temporaryCa = tmpfile();
                    if ($temporaryCa === false || fwrite($temporaryCa, $pem . "\n") !== strlen($pem) + 1 || !fflush($temporaryCa)) {
                        throw new PDOException('Could not prepare the database CA certificate.');
                    }
                    $ca = stream_get_meta_data($temporaryCa)['uri'];
                }
                if ($ca !== '') {
                    if (!is_file($ca) || !is_readable($ca)) {
                        throw new PDOException('The database CA certificate is missing or unreadable.');
                    }
                    $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
                }

                try {
                    $pdo = new PDO(
                        "mysql:host={$host};port={$port};dbname={$config['name']};charset=utf8mb4",
                        $config['user'],
                        $config['password'],
                        $options
                    );
                } catch (PDOException $exception) {
                    self::logConnectionFailure($exception);
                    throw $exception;
                }
            } finally {
                if (is_resource($temporaryCa)) {
                    fclose($temporaryCa);
                }
            }

            if ($ca !== '' && !$pdo->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetchColumn(1)) {
                throw new PDOException('The database connection did not negotiate TLS.');
            }

            $pdo->exec("SET SESSION time_zone = '+08:00', sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,ONLY_FULL_GROUP_BY'");
            $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $this->pdo = $pdo;
        }

        return $this->pdo;
    }

    private static function logConnectionFailure(PDOException $exception): void
    {
        $message = strtolower($exception->getMessage());
        $reason = match (true) {
            str_contains($message, 'getaddrinfo'), str_contains($message, 'name or service not known'),
                str_contains($message, 'no such host') => 'hostname lookup failed',
            str_contains($message, 'no such file or directory') => 'local socket unavailable; check TASKTRACK_DB_HOST',
            str_contains($message, 'connection refused'), str_contains($message, 'actively refused') => 'remote port refused the connection',
            str_contains($message, 'timed out'), str_contains($message, 'timeout') => 'connection timed out',
            str_contains($message, 'unreachable'), str_contains($message, 'no route to host') => 'network route unavailable',
            str_contains($message, 'ssl'), str_contains($message, 'tls'), str_contains($message, 'certificate') => 'TLS negotiation failed',
            str_contains($message, 'access denied') => 'MySQL rejected credentials or access to the database',
            str_contains($message, 'unknown database') => 'database name was not found',
            default => 'connection failed during setup',
        };

        error_log('TaskTrack database connection: ' . $reason . '.');
    }
}
