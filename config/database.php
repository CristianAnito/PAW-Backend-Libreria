<?php
declare(strict_types=1);

/**
 * Configuración de la base de datos relacional (MySQL / Aiven).
 * Los valores se leen desde variables de entorno o .env (ver .env.example).
 */
return [
    'host'       => env('DB_HOST', '127.0.0.1'),
    'port'       => (int) env('DB_PORT', 3306),
    'name'       => env('DB_NAME', 'defaultdb'),
    'user'       => env('DB_USER', 'root'),
    'password'   => env('DB_PASSWORD', ''),
    'charset'    => 'utf8mb4',
    // Para Aiven: ruta al archivo ca.pem (ej. /etc/secrets/ca.pem en Render o storage/certs/ca.pem en local).
    'ssl_ca'     => env('DB_SSL_CA'),
    'ssl_verify' => env('DB_SSL_VERIFY', true),
];
