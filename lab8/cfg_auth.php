<?php
declare(strict_types=1);

/*
 * Lab 8: połączenie do obsługi konta administratora.
 * Konto MySQL 'auth_moja_strona' ma wyłącznie SELECT i UPDATE
 * na tabeli admin_accounts — nic więcej.
 */

$cfg_auth = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'db'   => 'moja_strona',
    'user' => 'autho_ms',
    'pass' => '$ilneHaslo4utho',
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
