<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/sesja.php';
require_once __DIR__ . '/includes/csrf.php';    // PobierzTokenCsrf, PoleTokenuCsrf, TokenCsrfPoprawny
require_once __DIR__ . '/includes/poczta.php';  // WyslijMailSMTP, $cfg_mail

const KONTAKT_AKCJA          = 'wyslij_kontakt';
const KONTAKT_TEMAT_NAGLOWEK = 'Zapytanie z formularza kontaktowego — Cheap-ish Audio';
const KONTAKT_LIMIT_SEKUND   = 30;
const RESET_LIMIT_SEKUND = 30;
const RESET_TEMAT        = 'Reset hasła — Cheap-ish Audio';

// stan prośby o reset (analogicznie do $kontakt_form)
$reset_form = ['bledy' => [], 'ogolny' => '', 'email' => ''];

/* ---------- stan formularza dla widoku ---------- */

// bledy: lista komunikatów walidacji; ogolny: 403/429/503;
// email/temat/tresc: wartości do ponownego wyświetlenia
$kontakt_form = ['bledy' => [], 'ogolny' => '', 'email' => '', 'temat' => '', 'tresc' => ''];

/**
 * Sprawdza pola formularza kontaktowego (reguły walidacji z labu 8).
 *
 * Funkcja nie czyta $_POST ani nie zmienia stanu: dostaje surowe wartości
 * pól i zwraca wynik, więc da się ją sprawdzić niezależnie od wysyłki.
 * Wartość inna niż string (np. tablica z name="email[]") jest błędem.
 *
 * @param mixed $email_raw adres e-mail klienta, wymagany poprawny format
 * @param mixed $temat_raw temat, 3–120 znaków po trim()
 * @param mixed $tresc_raw treść, 10–2000 znaków po trim()
 * @return array{dane: array{email: string, temat: string, tresc: string}|null, bledy: list<string>}
 *         dane po trim(), gdy wszystko poprawne (bledy puste);
 *         dane = null i lista komunikatów, gdy którekolwiek pole jest błędne
 */
function SprawdzDaneKontaktu(mixed $email_raw, mixed $temat_raw, mixed $tresc_raw): array
{
    $bledy = [];

    if (!is_string($email_raw)) {
        $bledy[] = 'Błędny adres e-mail.';
    } elseif (filter_var(trim($email_raw), FILTER_VALIDATE_EMAIL) === false) {
        $bledy[] = 'Podaj poprawny adres e-mail.';
    }

    if (!is_string($temat_raw)) {
        $bledy[] = 'Błędny temat.';
    } else {
        $dl = mb_strlen(trim($temat_raw), 'UTF-8');
        if ($dl < 3 || $dl > 120) {
            $bledy[] = 'Temat musi mieć od 3 do 120 znaków.';
        }
    }

    if (!is_string($tresc_raw)) {
        $bledy[] = 'Błędna treść wiadomości.';
    } else {
        $dl = mb_strlen(trim($tresc_raw), 'UTF-8');
        if ($dl < 10 || $dl > 2000) {
            $bledy[] = 'Treść musi mieć od 10 do 2000 znaków.';
        }
    }

    if ($bledy !== []) {
        return ['dane' => null, 'bledy' => $bledy];
    }

    return [
        'dane' => [
            'email' => trim($email_raw),
            'temat' => trim($temat_raw),
            'tresc' => trim($tresc_raw),
        ],
        'bledy' => [],
    ];
}

/**
 * Zapamiętuje w $kontakt_form wartości wpisane przez klienta, aby formularz
 * po błędzie (400/503) pokazał je ponownie. Tablice zamienia na pusty tekst.
 */
function ZachowajWpisaneWKontakcie(mixed $email_raw, mixed $temat_raw, mixed $tresc_raw): void
{
    global $kontakt_form;

    $kontakt_form['email'] = is_string($email_raw) ? $email_raw : '';
    $kontakt_form['temat'] = is_string($temat_raw) ? $temat_raw : '';
    $kontakt_form['tresc'] = is_string($tresc_raw) ? $tresc_raw : '';
}

/**
 * Obsługuje POST formularza kontaktowego (akcja wyslij_kontakt).
 *
 * Kolejność: CSRF (403), limit 30 s w sesji (429), SprawdzDaneKontaktu() (400),
 * wysyłka przez WyslijMailSMTP() (503 przy awarii), sukces: 303 na
 * index.php?idp=kontakt&wyslano=1 i exit. Przy GET albo innej akcji nic nie robi.
 * Wywoływana przy dołączeniu pliku, przed wyjściem HTML.
 *
 * Skutki: wysłanie jednej wiadomości na adres z konfiguracji (adres klienta
 * tylko jako Reply-To), zapis czasu wysyłki w $_SESSION['kontakt_limit_czas'],
 * ustawienie $kontakt_form i kodu HTTP przy błędzie.
 */
function WyslijMailKontakt(): void
{
    global $cfg_mail, $kontakt_form;

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    if (($_POST['akcja'] ?? '') !== KONTAKT_AKCJA) {
        return;
    }

    if (!TokenCsrfPoprawny('csrf_kontakt')) {
        http_response_code(403);
        $kontakt_form['ogolny'] = 'Dostęp zabroniony.';
        return;
    }

    // limit liczony tylko od udanej wysyłki (krok niżej)
    $ostatnia = $_SESSION['kontakt_limit_czas'] ?? null;
    if (is_int($ostatnia) && (time() - $ostatnia) < KONTAKT_LIMIT_SEKUND) {
        http_response_code(429);
        $kontakt_form['ogolny'] = 'Kolejną wiadomość można wysłać za chwilę. Spróbuj ponownie później.';
        return;
    }

    $email_raw = $_POST['email'] ?? null;
    $temat_raw = $_POST['temat'] ?? null;
    $tresc_raw = $_POST['tresc'] ?? null;

    $wynik = SprawdzDaneKontaktu($email_raw, $temat_raw, $tresc_raw);
    if ($wynik['dane'] === null) {
        http_response_code(400);
        $kontakt_form['bledy'] = $wynik['bledy'];
        ZachowajWpisaneWKontakcie($email_raw, $temat_raw, $tresc_raw);
        return;
    }

    $dane = $wynik['dane'];

    // temat klienta w treści, stały temat w nagłówku, adres klienta tylko w Reply-To
    $tresc_maila = "Wiadomość z formularza kontaktowego\n"
        . "-----------------------------------\n"
        . 'E-mail nadawcy: ' . $dane['email'] . "\n"
        . 'Temat: ' . $dane['temat'] . "\n\n"
        . $dane['tresc'] . "\n";

    $wyslano = WyslijMailSMTP(
        $cfg_mail['kontakt_odbiorca'],
        KONTAKT_TEMAT_NAGLOWEK,
        $tresc_maila,
        $dane['email']
    );

    if (!$wyslano) {
        http_response_code(503);
        $kontakt_form['ogolny'] = 'Nie udało się wysłać wiadomości. Spróbuj ponownie później.';
        ZachowajWpisaneWKontakcie($email_raw, $temat_raw, $tresc_raw);
        return;
    }

    // dopiero udana wysyłka "zjada" limit; 303 sprawia, że odświeżenie robi GET
    $_SESSION['kontakt_limit_czas'] = time();
    header('Location: index.php?idp=kontakt&wyslano=1', true, 303);
    exit;
}

/**
 * Obsługuje POST prośby o link resetu hasła (akcja prosba_reset, z reset_hasla.php).
 *
 * Kolejność: CSRF 'csrf_reset' (403), limit 30 s osobny od kontaktu (429),
 * format e-mail (400). Potem zawsze ten sam wynik — 303 na
 * reset_hasla.php?info=1 — bez względu na to, czy konto istnieje.
 * Wymaga $pdo_auth z cfg_auth.php.
 *
 * Skutki, gdy konto o tym adresie istnieje: nowy losowy kod (do bazy trafia
 * tylko jego SHA-256 i termin UTC + 15 min, poprzedni kod przestaje działać)
 * oraz wysłanie linku na adres z konta przez WyslijMailSMTP().
 * Link nie jest logowany.
 */
function PrzypomnijHaslo(): void
{
    global $pdo_auth, $cfg_mail, $reset_form;

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    if (($_POST['akcja'] ?? '') !== 'prosba_reset') {
        return;
    }

    // 1. CSRF — osobny token sesji dla resetu, wzór z labu 7; brak/błąd: 403
    if (!TokenCsrfPoprawny('csrf_reset')) {
        http_response_code(403);
        $reset_form['ogolny'] = 'Dostęp zabroniony.';
        return;
    }

    // 2. Limit: jedna próba na 30 sekund, licznik osobny od kontaktu; 429
    $ostatnia = $_SESSION['reset_limit_czas'] ?? null;
    if (is_int($ostatnia) && (time() - $ostatnia) < RESET_LIMIT_SEKUND) {
        http_response_code(429);
        $reset_form['ogolny'] = 'Kolejną prośbę można wysłać za chwilę. Spróbuj ponownie później.';
        return;
    }

    // 3. Poprawność adresu — zły format: 400 (nie zdradza, czy konto istnieje)
    $email_raw = $_POST['email'] ?? null;
    $email = is_string($email_raw) ? trim($email_raw) : '';
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        http_response_code(400);
        $reset_form['bledy'][] = 'Podaj poprawny adres e-mail.';
        $reset_form['email'] = is_string($email_raw) ? $email_raw : '';
        return;
    }

    // kontrola przeszła — limit liczony od teraz (także dla nieistniejącego konta)
    $_SESSION['reset_limit_czas'] = time();

    // 4. Konto po adresie; brak konta musi wyglądać identycznie
    $stmt = $pdo_auth->prepare(
        'SELECT id, email FROM admin_accounts
         WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $konto = $stmt->fetch();

    if ($konto !== false) {
        // kod z linku; do bazy trafia wyłącznie jego skrót SHA-256
        $kod  = bin2hex(random_bytes(32));
        $hash = hash('sha256', $kod);

        // termin ważności: zegar bazy w UTC, 15 minut od wystawienia;
        // nowa prośba nadpisuje poprzedni kod
        $upd = $pdo_auth->prepare(
            'UPDATE admin_accounts
             SET reset_token_hash = :hash,
                 reset_expires_at = UTC_TIMESTAMP() + INTERVAL 15 MINUTE
             WHERE id = :id'
        );
        $upd->execute([':hash' => $hash, ':id' => (int) $konto['id']]);

        // link z bazowym adresem z konfiguracji, tylko na adres z konta;
        // nigdy nie wysyłamy hasła ani nie logujemy linku
        $tresc =
            "Otrzymano prośbę o ustawienie nowego hasła.\n" .
            "Link ważny 15 minut:\n" .
            $cfg_mail['bazowy_adres'] . '/reset_hasla.php?token=' . $kod . "\n\n" .
            "Jeśli to nie Ty prosiłeś o zmianę, zignoruj tę wiadomość.\n";

        WyslijMailSMTP((string) $konto['email'], RESET_TEMAT, $tresc);
        // awarię SMTP loguje WyslijMailSMTP; użytkownik i tak zobaczy
        // ten sam komunikat — bez ujawniania, czy konto istnieje
    }

    // 5. Zawsze ten sam wynik: 303 i jednolity komunikat po GET
    header('Location: reset_hasla.php?info=1', true, 303);
    exit;
}

/**
 * Widok formularza kontaktowego na stronie Kontakt.
 */
function PokazKontakt(): void
{
    global $kontakt_form;
    ?>
    <section class="contact">
      <h2 class="section_title">Napisz do nas</h2>

      <?php if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST'
                && ($_GET['wyslano'] ?? '') === '1'): ?>
        <p class="f_status" role="status">
          Wiadomość została wysłana. Odpowiemy na podany adres e-mail.
        </p>
      <?php endif; ?>

      <?php if ($kontakt_form['ogolny'] !== ''): ?>
        <p class="f_error" role="alert">
          <?php echo htmlspecialchars($kontakt_form['ogolny'], ENT_QUOTES, 'UTF-8'); ?>
        </p>
      <?php endif; ?>

      <?php if ($kontakt_form['bledy'] !== []): ?>
        <ul class="f_error" role="alert">
          <?php foreach ($kontakt_form['bledy'] as $b): ?>
            <li><?php echo htmlspecialchars($b, ENT_QUOTES, 'UTF-8'); ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <form method="post" action="index.php?idp=kontakt" class="form_kontakt">
        <?php echo PoleTokenuCsrf('csrf_kontakt'); ?>
        <input type="hidden" name="akcja" value="<?php echo KONTAKT_AKCJA; ?>" />

        <label for="k-email">Twój adres e-mail:</label>
        <input type="email" id="k-email" name="email"
               value="<?php echo htmlspecialchars($kontakt_form['email'], ENT_QUOTES, 'UTF-8'); ?>"
               required />

        <label for="k-temat">Temat (3–120 znaków):</label>
        <input type="text" id="k-temat" name="temat" maxlength="120"
               value="<?php echo htmlspecialchars($kontakt_form['temat'], ENT_QUOTES, 'UTF-8'); ?>"
               required />

        <label for="k-tresc">Treść wiadomości (10–2000 znaków):</label>
        <textarea id="k-tresc" name="tresc" rows="8"
                  required><?php echo htmlspecialchars($kontakt_form['tresc'], ENT_QUOTES, 'UTF-8'); ?></textarea>

        <button type="submit">Wyślij wiadomość</button>
      </form>
    </section>
    <?php
}

// obsługa POST zaraz po dołączeniu, przed wyjściem HTML
WyslijMailKontakt();
