<?php
declare(strict_types=1);

/*
 * LOKALNA konfiguracja panelu administratora.
 * Ten plik jest wykluczony z Gita (patrz .gitignore).
 * W repo figuruje tylko cfg_admin.example.php.
 *
 * Konto MySQL utworzone wyłącznie dla panelu — prawa tylko do page_list:
 *   CREATE USER IF NOT EXISTS 'a_moja_strona'@'localhost' IDENTIFIED BY '...';
 *   GRANT SELECT, INSERT, UPDATE, DELETE
 *     ON moja_strona.page_list TO 'a_moja_strona'@'localhost';
 *   FLUSH PRIVILEGES;
 */

define('ADMIN_LOGIN', 'admin');

// Skrót wygenerowany przez password_hash('TwojeHaslo', PASSWORD_DEFAULT)
// Wygeneruj własny:  php -r "echo password_hash('TwojeHaslo', PASSWORD_DEFAULT), PHP_EOL;"
define('ADMIN_HASH', '$2y$12$nTzF7Xf6gGD10DzENr3MSO9Y77.v7VuSbnSNboaHBxjZCmdXqTdSy');

$cfg_admin = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'db'   => 'moja_strona',
    'user' => 'admin_ms',      // konto panelu: SELECT/INSERT/UPDATE/DELETE na page_list
    'pass' => 'Admin_!1',
];

$dsn_admin = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    $cfg_admin['host'],
    $cfg_admin['port'],
    $cfg_admin['db']
);

// Osobne połączenie PDO dla panelu — ustawienia jak w labie 6
$pdo_admin = new PDO($dsn_admin, $cfg_admin['user'], $cfg_admin['pass'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

