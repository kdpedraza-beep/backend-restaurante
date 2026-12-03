<?php

use Illuminate\Database\Capsule\Manager as Capsule;

$capsule = new Capsule;

$base = [
    'driver'    => 'mysql',
    'host'      => $_ENV['DB_HOST'] ?? '127.0.0.1',
    'port'      => $_ENV['DB_PORT'] ?? '3306',
    'username'  => $_ENV['DB_USER'] ?? 'root',
    'password'  => $_ENV['DB_PASS'] ?? '',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix'    => '',
];

// Conexión principal: base de datos propia de este microservicio
$capsule->addConnection($base + ['database' => $_ENV['DB_NAME'] ?? 'ms_productos_db']);

// Conexión "auth": solo se usa para LEER la tabla usuarios y validar el token
$capsule->addConnection($base + ['database' => $_ENV['AUTH_DB_NAME'] ?? 'ms_auth_db'], 'auth');

$capsule->setAsGlobal();
$capsule->bootEloquent();
