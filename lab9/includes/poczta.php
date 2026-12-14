<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../cfg_mail.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

/**
 * Wysyła wiadomość tekstową (UTF-8) przez SMTP z cfg_mail.php (lokalnie Mailpit).
 *
 * Nadawca (From) zawsze pochodzi z konfiguracji. Adres klienta może trafić
 * wyłącznie do Reply-To, nigdy do From ani To.
 *
 * @param string      $odbiorca adres To (z konfiguracji albo z konta w bazie)
 * @param string      $temat    stały temat ustawiony przez aplikację
 * @param string      $tresc    treść czysto tekstowa
 * @param string|null $replyTo  sprawdzony adres klienta albo null
 * @return bool true, gdy serwer SMTP przyjął wiadomość; false przy awarii
 *              (błąd trafia do error_log bez treści wiadomości)
 *
 * Skutek uboczny: wysłanie poczty.
 */
function WyslijMailSMTP(
    string $odbiorca,
    string $temat,
    string $tresc,
    ?string $replyTo = null
): bool {
    global $cfg_mail;

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $cfg_mail['smtp_host'];
        $mail->Port = $cfg_mail['smtp_port'];
        $mail->SMTPAuth = false;     // Mailpit bez logowania
        $mail->SMTPAutoTLS = false;  // lokalnie bez STARTTLS
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        $mail->Timeout = 5;

        $mail->setFrom($cfg_mail['from_adres'], $cfg_mail['from_nazwa']);
        $mail->addAddress($odbiorca);
        if ($replyTo !== null && $replyTo !== '') {
            $mail->addReplyTo($replyTo);
        }

        $mail->isHTML(false);
        $mail->Subject = $temat;
        $mail->Body = $tresc;

        return $mail->send();
    } catch (PHPMailerException $e) {
        error_log('[demo-sklep][mail] Awaria SMTP: ' . $e->getMessage());
        return false;
    }
}
