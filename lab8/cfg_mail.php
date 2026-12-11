<?php
declare(strict_types=1);

/*
 * Lokalna konfiguracja poczty (Lab 8).
 * Figuruje w .gitignore; w repo tylko cfg_mail.example.php.
 */

$cfg_mail = [
    // lokalny SMTP (Mailpit), bez logowania
    'smtp_host' => '127.0.0.1',
    'smtp_port' => 1025,

    // fikcyjny adres nadawcy (From)
    'from_adres' => 'kontakt@sklep.test',
    'from_nazwa' => 'Cheap-ish Audio',

    // odbiorca wiadomości z formularza kontaktowego (To)
    'kontakt_odbiorca' => 'kontakt@sklep.test',

    // bazowy adres aplikacji (potrzebny w zad. 4 do linku resetu hasła)
    'bazowy_adres' => 'http://localhost/lab8',
];
