<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

/**
 * Conexión PDO compartida por petición.
 * Se conecta recién cuando un repositorio pide la conexión.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $cfg = Config::get('database');

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            (int) $cfg['port'],
            $cfg['name'],
            $cfg['charset'] ?? 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        if (!empty($cfg['ssl_ca'])) {
            $caPath = (string) $cfg['ssl_ca'];
            $isAbsolute = str_starts_with($caPath, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $caPath) === 1;
            if (!$isAbsolute) {
                $caPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . $caPath;
            }
            $sslCaAttr = defined('Pdo\\Mysql::ATTR_SSL_CA')
                ? \Pdo\Mysql::ATTR_SSL_CA
                : PDO::MYSQL_ATTR_SSL_CA;
            $options[$sslCaAttr] = $caPath;
        }
        if ($cfg['ssl_verify'] === false) {
            $sslVerifyAttr = defined('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')
                ? \Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT
                : PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;
            $options[$sslVerifyAttr] = false;
        }

        self::$pdo = new PDO($dsn, (string) $cfg['user'], (string) ($cfg['password'] ?? ''), $options);

        // MySQL corre en UTC: sin esto, created_at (TIMESTAMP) y NOW() salen 3 horas adelantados.
        // Se usa el desfasaje de la zona de la app (config/app.php), así no depende de que el
        // servidor MySQL tenga cargadas las tablas de zonas horarias.
        $offset = (new DateTimeImmutable('now', new DateTimeZone((string) Config::get('app.timezone'))))->format('P');
        self::$pdo->exec("SET time_zone = '{$offset}'");

        return self::$pdo;
    }
}
