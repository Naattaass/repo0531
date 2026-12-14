<?php

declare(strict_types=1);

/*
 * Test reguł walidacji formularza kontaktowego po wydzieleniu
 * SprawdzDaneKontaktu(). Uruchomienie z katalogu lab9:
 *     php tests/test_kontakt.php
 * Nie wysyła poczty: przy GET WyslijMailKontakt() kończy się od razu.
 */

$_SERVER['REQUEST_METHOD'] = 'GET';
require __DIR__ . '/../contact.php';

$przypadki = [
    // [opis, email, temat, tresc, oczekiwana liczba błędów]
    ['poprawne dane', 'klient@example.com', 'Pytanie', 'Czy jest w magazynie?', 0],
    ['spacje wokół pól są obcinane', '  klient@example.com ', '  Abc  ', '  0123456789  ', 0],
    ['zły e-mail', 'klient@', 'Pytanie', 'Czy jest w magazynie?', 1],
    ['tablica zamiast e-mail', ['a@b.pl'], 'Pytanie', 'Czy jest w magazynie?', 1],
    ['brak pola (null)', null, 'Pytanie', 'Czy jest w magazynie?', 1],
    ['temat 2 znaki', 'klient@example.com', 'Ab', 'Czy jest w magazynie?', 1],
    ['temat 121 znaków', 'klient@example.com', str_repeat('t', 121), 'Czy jest w magazynie?', 1],
    ['temat 120 znaków (granica)', 'klient@example.com', str_repeat('ż', 120), 'Czy jest w magazynie?', 0],
    ['treść 9 znaków', 'klient@example.com', 'Pytanie', '123456789', 1],
    ['treść 2001 znaków', 'klient@example.com', 'Pytanie', str_repeat('x', 2001), 1],
    ['wszystko błędne', 'x', '', '', 3],
];

$bledne = 0;
foreach ($przypadki as [$opis, $email, $temat, $tresc, $oczekiwane]) {
    $wynik = SprawdzDaneKontaktu($email, $temat, $tresc);
    $liczba = count($wynik['bledy']);
    $spojny = ($liczba === 0) === ($wynik['dane'] !== null);
    $ok = $liczba === $oczekiwane && $spojny;
    if (!$ok) {
        $bledne++;
    }
    printf("  [%s] %s (błędów: %d, oczekiwano: %d)\n", $ok ? 'OK' : 'BŁĄD', $opis, $liczba, $oczekiwane);
}

$wynik = SprawdzDaneKontaktu('  klient@example.com ', '  Abc  ', '  0123456789  ');
$obciete = $wynik['dane'] === ['email' => 'klient@example.com', 'temat' => 'Abc', 'tresc' => '0123456789'];
printf("  [%s] zwracane dane są po trim()\n", $obciete ? 'OK' : 'BŁĄD');
if (!$obciete) {
    $bledne++;
}

echo $bledne === 0 ? "Wszystkie przypadki OK\n" : "Błędne przypadki: $bledne\n";
exit($bledne === 0 ? 0 : 1);
