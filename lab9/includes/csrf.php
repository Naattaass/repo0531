<?php

declare(strict_types=1);

/*
 * Tokeny CSRF (wzór z labu 7) wspólne dla kontaktu, resetu hasła i panelu.
 * Każdy formularz ma własny klucz w sesji ('csrf_kontakt', 'csrf_reset',
 * 'csrf_admin'), więc wylogowanie z panelu nie unieważnia tokenu kontaktu.
 * Wcześniej te same trzy funkcje były skopiowane w trzech plikach.
 */

/**
 * Zwraca token CSRF zapisany w sesji pod danym kluczem; tworzy go, gdy brak.
 *
 * @param string $klucz klucz w $_SESSION, np. 'csrf_kontakt'
 * @return string 64 znaki szesnastkowe
 */
function PobierzTokenCsrf(string $klucz): string
{
    if (!isset($_SESSION[$klucz]) || !is_string($_SESSION[$klucz])) {
        $_SESSION[$klucz] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$klucz];
}

/**
 * Zwraca ukryte pole formularza z tokenem CSRF (wartość zakodowana do HTML).
 */
function PoleTokenuCsrf(string $klucz): string
{
    return '<input type="hidden" name="csrf" value="'
        . htmlspecialchars(PobierzTokenCsrf($klucz), ENT_QUOTES, 'UTF-8')
        . '">';
}

/**
 * Sprawdza, czy pole csrf z POST zgadza się z tokenem w sesji.
 * Porównanie hash_equals() w stałym czasie; tablica w POST jest odrzucana.
 */
function TokenCsrfPoprawny(string $klucz): bool
{
    $wyslany = $_POST['csrf'] ?? null;
    return is_string($wyslany)
        && isset($_SESSION[$klucz])
        && is_string($_SESSION[$klucz])
        && hash_equals($_SESSION[$klucz], $wyslany);
}
