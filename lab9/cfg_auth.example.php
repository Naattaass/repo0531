<?php
declare(strict_types=1);


$cfg_auth = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'db'   => 'moja_strona_lab9',
    'user' => 'autho_ms',
    'pass' => 'BardzoSilneHaslo',
];

$dsn_auth = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    $cfg_auth['host'],
    $cfg_auth['port'],
    $cfg_auth['db']
);

$pdo_auth = new PDO($dsn_auth, $cfg_auth['user'], $cfg_auth['pass'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
