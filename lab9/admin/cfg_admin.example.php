<?php
declare(strict_types=1);

$cfg_admin = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'db'   => 'moja_strona_lab9',
    'user' => 'admin_ms',
    'pass' => 'haslo',
];

$dsn_admin = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    $cfg_admin['host'],
    $cfg_admin['port'],
    $cfg_admin['db']
);

$pdo_admin = new PDO($dsn_admin, $cfg_admin['user'], $cfg_admin['pass'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

