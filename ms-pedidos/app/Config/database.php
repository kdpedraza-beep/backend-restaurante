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
$capsule->addConnection($base + ['database' => $_ENV['DB_NAME'] ?? 'ms_pedidos_db']);

// Conexiones de SOLO LECTURA hacia las bases de otros microservicios:
//  - auth:      validar el token del usuario
//  - productos: obtener el nombre y el precio reales de cada producto
//  - reservas:  consultar el estado de la mesa
$capsule->addConnection($base + ['database' => $_ENV['AUTH_DB_NAME'] ?? 'ms_auth_db'], 'auth');
$capsule->addConnection($base + ['database' => $_ENV['PRODUCTOS_DB_NAME'] ?? 'ms_productos_db'], 'productos');
$capsule->addConnection($base + ['database' => $_ENV['RESERVAS_DB_NAME'] ?? 'ms_reservas_db'], 'reservas');

$capsule->setAsGlobal();
$capsule->bootEloquent();
