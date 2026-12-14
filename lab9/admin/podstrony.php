<?php

declare(strict_types=1);

function ListaPodstron(PDO $pdo): array

{
    $stmt = $pdo->query(
        'SELECT id, alias, page_title, status
         FROM page_list
         ORDER BY id'
    );

    $strony = [];
    while (($wiersz = $stmt->fetch()) !== false) {
        $strony[] = $wiersz;
    }
    return $strony;
}

function PobierzPodstrone(PDO $pdo, int $id): ?array

{
    $stmt = $pdo->prepare(
        'SELECT id, alias, page_title, page_content, status
         FROM page_list
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);

    $wiersz = $stmt->fetch();
    return $wiersz === false ? null : $wiersz;
}

function ZapiszPodstrone(PDO $pdo, int $id, string $tytul, string $tresc, int $status): bool

{
    $stmt = $pdo->prepare(
        'UPDATE page_list
         SET page_title = :tytul,
             page_content = :tresc,
             status = :status
         WHERE id = :id'
    );

    $stmt->execute([
        ':tytul'  => $tytul,
        ':tresc'  => $tresc,
        ':status' => $status,
        ':id'     => $id,
    ]);

    return true;
}

function DodajNowaPodstrone(
    PDO $pdo,
    string $alias,
    string $tytul,
    string $tresc,
    int $status
): int {
    $stmt = $pdo->prepare(
        'INSERT INTO page_list (alias, page_title, page_content, status)
         VALUES (:alias, :tytul, :tresc, :status)'
    );
    $stmt->execute([
        ':alias'  => $alias,
        ':tytul'  => $tytul,
        ':tresc'  => $tresc,
        ':status' => $status,
    ]);

    return (int) $pdo->lastInsertId();
}

function UsunPodstrone(PDO $pdo, int $id): void

{
    $stmt = $pdo->prepare(
        'DELETE FROM page_list
         WHERE id = :id'
    );
    $stmt->execute([':id' => $id]);
}

