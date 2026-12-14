<?php

declare(strict_types=1);

/**
 * Pobiera opublikowaną podstronę po aliasie.
 *
 * @param PDO    $pdo   połączenie tylko do odczytu (SELECT na page_list)
 * @param string $alias alias po sprawdzeniu formatu ^[a-z0-9-]{1,20}$ w index.php
 * @return array|null rekord (id, page_title, page_content) albo null, gdy nie ma
 *                    opublikowanej strony (status = 1) o danym aliasie
 */
function PokazPodstrone(PDO $pdo, string $alias): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, page_title, page_content
         FROM page_list
         WHERE alias = :alias AND status = 1
         LIMIT 1'
    );
    $stmt->execute([':alias' => $alias]);

    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

/**
 * Pobiera pozycje menu: wszystkie opublikowane podstrony w kolejności id.
 * Bez LIMIT — menu ma pokazać każdą opublikowaną stronę; szkice (status = 0)
 * pomija WHERE.
 *
 * @param PDO $pdo połączenie tylko do odczytu
 * @return list<array{alias: string, page_title: string}>
 */
function PobierzMenu(PDO $pdo): array
{
    $stmt = $pdo->prepare(
        'SELECT alias, page_title FROM page_list
         WHERE status = 1
         ORDER BY id'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}
