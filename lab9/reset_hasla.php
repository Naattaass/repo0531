<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/sesja.php';
require_once __DIR__ . '/contact.php';     // PrzypomnijHaslo (+ csrf.php, poczta.php)
require_once __DIR__ . '/cfg_auth.php';    // $pdo_auth

// Zadanie 4: nagłówki dla widoków z kodem resetu (dla całej strony)
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

const ZMIEN_AKCJA = 'zmien_haslo';

/**
 * Sprawdza format kodu z linku: dokładnie 64 znaki szesnastkowe (małe litery).
 * Odrzuca tablice i inne typy, zanim kod trafi do hash() i zapytania.
 */
function KodResetuMaPoprawnyFormat(mixed $kod): bool
{
    return is_string($kod) && preg_match('/^[0-9a-f]{64}$/', $kod) === 1;
}

/**
 * Sprawdza, czy kod z linku jest aktualny (pasuje do skrótu w bazie i nie wygasł).
 *
 * Dlaczego samo otwarcie linku (GET) NIE zużywa kodu: GET ma być bezpieczne
 * i powtarzalne — link mogą otworzyć skaner poczty, podgląd w kliencie
 * pocztowym albo przeglądarka przy odświeżeniu. Gdyby GET czyścił
 * reset_token_hash, taki automat zużyłby kod, zanim administrator ustawi
 * hasło. Dlatego tu jest tylko SELECT, a kod zużywa wyłącznie POST
 * z tokenem CSRF w UstawNoweHasloKodem().
 *
 * @param PDO    $pdo_auth połączenie z prawem SELECT na admin_accounts
 * @param string $kod      kod z linku (format sprawdzony wcześniej)
 * @return bool true, gdy istnieje konto z tym kodem i reset_expires_at > teraz (UTC)
 */
function KodResetuAktywny(PDO $pdo_auth, string $kod): bool
{
    $stmt = $pdo_auth->prepare(
        'SELECT id FROM admin_accounts
         WHERE reset_token_hash = :hash
           AND reset_expires_at > UTC_TIMESTAMP()
         LIMIT 1'
    );
    $stmt->execute([':hash' => hash('sha256', $kod)]);
    return $stmt->fetch() !== false;
}

/**
 * Ustawia nowe hasło kodem z linku — jednym UPDATE.
 *
 * Ten sam UPDATE: zapisuje skrót nowego hasła (password_hash), czyści
 * reset_token_hash i reset_expires_at (kod jest jednorazowy) oraz podnosi
 * session_version, co wylogowuje wszystkie otwarte sesje panelu.
 * WHERE dopuszcza tylko zgodny i ważny kod, więc sprawdzenie i zużycie
 * kodu dzieją się atomowo — dwa równoległe POST nie użyją kodu dwa razy.
 *
 * @param PDO    $pdo_auth połączenie z prawem UPDATE na admin_accounts
 * @param string $kod      kod z linku (format sprawdzony wcześniej)
 * @param string $haslo    nowe hasło po walidacji (12+ znaków, do 72 bajtów)
 * @return bool true, gdy zmieniono dokładnie jeden wiersz; false, gdy kod
 *              jest niepoprawny, zużyty albo wygasł
 */
function UstawNoweHasloKodem(PDO $pdo_auth, string $kod, string $haslo): bool
{
    $upd = $pdo_auth->prepare(
        'UPDATE admin_accounts
         SET password_hash    = :hash,
             reset_token_hash = NULL,
             reset_expires_at = NULL,
             session_version  = session_version + 1
         WHERE reset_token_hash = :hash_kodu
           AND reset_expires_at > UTC_TIMESTAMP()'
    );
    $upd->execute([
        ':hash' => password_hash($haslo, PASSWORD_DEFAULT),
        ':hash_kodu' => hash('sha256', $kod),
    ]);
    return $upd->rowCount() === 1;
}

/* ---------- logika ---------- */

$widok = 'prosba';                    // prosba|komunikat|zmiana|blad
$blad_reset = ['kod' => 0, 'komunikat' => ''];
$bledy_zmiany = [];
$token_view = '';
$email_view = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

    $akcja = $_POST['akcja'] ?? '';
    if (!is_string($akcja) || !in_array($akcja, ['prosba_reset', ZMIEN_AKCJA], true)) {
        http_response_code(400);
        $widok = 'blad';
        $blad_reset = ['kod' => 400, 'komunikat' => 'Nieznana akcja.'];
    } elseif ($akcja === 'prosba_reset') {
        PrzypomnijHaslo();            // sukces: 303 + exit; tu tylko błędy 403/429/400
        $widok = 'prosba';            // kod HTTP i komunikaty ustawiła funkcja
        $email_view = $reset_form['email'];
    } else { // zmien_haslo — kod wyłącznie w POST, bez parametrów w adresie

        if (!TokenCsrfPoprawny('csrf_reset')) {
            http_response_code(403);
            $widok = 'blad';
            $blad_reset = ['kod' => 403, 'komunikat' => 'Dostęp zabroniony.'];
        } else {
            $token_post = $_POST['token'] ?? null;
            if (!KodResetuMaPoprawnyFormat($token_post)) {
                http_response_code(400);
                $widok = 'blad';
                $blad_reset = ['kod' => 400,
                    'komunikat' => 'Kod jest niepoprawny, zużyty albo wygasł.'];
            } else {
                $h1 = $_POST['haslo'] ?? null;
                $h2 = $_POST['haslo2'] ?? null;
                $bledy = [];

                if (!is_string($h1) || !is_string($h2)) {
                    $bledy[] = 'Błędne dane formularza.';
                } else {
                    if ($h1 !== $h2) {
                        $bledy[] = 'Hasła nie są identyczne.';
                    }
                    if (mb_strlen($h1, 'UTF-8') < 12) {
                        $bledy[] = 'Hasło musi mieć co najmniej 12 znaków.';
                    }
                    if (strlen($h1) > 72) {
                        $bledy[] = 'Hasło jest zbyt długie (limit 72 bajtów).';
                    }
                }

                if ($bledy !== []) {
                    http_response_code(400);
                    $widok = 'zmiana';          // formularz wraca z błędami
                    $token_view = (string) $token_post;
                    $bledy_zmiany = $bledy;
                } else {
                    if (UstawNoweHasloKodem($pdo_auth, $token_post, $h1)) {
                        header('Location: admin/admin.php?reset=ok', true, 303);
                        exit;
                    }

                    http_response_code(400);
                    $widok = 'blad';
                    $blad_reset = ['kod' => 400,
                        'komunikat' => 'Kod jest niepoprawny, zużyty albo wygasł.'];
                }
            }
        }
    }

} else { // GET

    if (array_key_exists('token', $_GET)) {
        $token_get = $_GET['token'];
        // GET tylko sprawdza kod (SELECT) i NIE zużywa go — uzasadnienie
        // w opisie KodResetuAktywny(); kod zużywa dopiero POST zmien_haslo
        $kod_aktywny = KodResetuMaPoprawnyFormat($token_get)
            && KodResetuAktywny($pdo_auth, $token_get);

        if ($kod_aktywny) {
            $widok = 'zmiana';
            $token_view = (string) $token_get;
        } else {
            http_response_code(400);
            $widok = 'blad';
            $blad_reset = ['kod' => 400,
                'komunikat' => 'Kod jest niepoprawny, zużyty albo wygasł.'];
        }

    } elseif (($_GET['info'] ?? '') === '1') {
        $widok = 'komunikat';
    }
}

$tytul = 'Reset hasła';
?>
<!doctype html>
<html lang="pl" data-theme="light">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="./css/style.css" />
    <title><?php echo htmlspecialchars($tytul, ENT_QUOTES, 'UTF-8'); ?></title>
  </head>
  <body>
    <header>
      <h1>Reset hasła panelu CMS</h1>
    </header>
    <main>
    <?php if ($widok === 'prosba'): ?>

      <section class="contact">
        <h2 class="section_title">Nie pamiętam hasła</h2>

        <?php if ($reset_form['ogolny'] !== ''): ?>
          <p class="f_error" role="alert">
            <?php echo htmlspecialchars($reset_form['ogolny'], ENT_QUOTES, 'UTF-8'); ?>
          </p>
        <?php endif; ?>

        <?php if ($reset_form['bledy'] !== []): ?>
          <ul class="f_error" role="alert">
            <?php foreach ($reset_form['bledy'] as $b): ?>
              <li><?php echo htmlspecialchars($b, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <p>Podaj adres e-mail przypisany do konta — wyślemy link do ustawienia nowego hasła.</p>

        <form method="post" action="reset_hasla.php" class="form_kontakt">
          <?php echo PoleTokenuCsrf('csrf_reset'); ?>
          <input type="hidden" name="akcja" value="prosba_reset" />

          <label for="r-email">Adres e-mail:</label>
          <input type="email" id="r-email" name="email"
                 value="<?php echo htmlspecialchars($email_view, ENT_QUOTES, 'UTF-8'); ?>"
                 required />

          <button type="submit">Wyślij link</button>
        </form>
      </section>

    <?php elseif ($widok === 'komunikat'): ?>

      <section class="contact">
        <h2 class="section_title">Nie pamiętam hasła</h2>
        <p class="f_status" role="status">
          Jeśli adres należy do konta, sprawdź skrzynkę.
        </p>
        <p><a href="admin/admin.php">Powrót do logowania</a></p>
      </section>

    <?php elseif ($widok === 'zmiana'): ?>

      <section class="contact">
        <h2 class="section_title">Ustaw nowe hasło</h2>

        <?php if ($bledy_zmiany !== []): ?>
          <ul class="f_error" role="alert">
            <?php foreach ($bledy_zmiany as $b): ?>
              <li><?php echo htmlspecialchars($b, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <form method="post" action="reset_hasla.php" class="form_kontakt">
          <?php echo PoleTokenuCsrf('csrf_reset'); ?>
          <input type="hidden" name="akcja" value="<?php echo ZMIEN_AKCJA; ?>" />
          <input type="hidden" name="token" value="<?php echo htmlspecialchars($token_view, ENT_QUOTES, 'UTF-8'); ?>" />

          <label for="r-haslo1">Nowe hasło (co najmniej 12 znaków):</label>
          <input type="password" id="r-haslo1" name="haslo"
                 autocomplete="new-password" required />

          <label for="r-haslo2">Powtórz nowe hasło:</label>
          <input type="password" id="r-haslo2" name="haslo2"
                 autocomplete="new-password" required />

          <button type="submit">Ustaw hasło</button>
        </form>
      </section>

    <?php else: /* blad */ ?>

      <section class="contact">
        <h2 class="section_title">Reset hasła</h2>
        <p class="f_error" role="alert">
          <?php echo htmlspecialchars($blad_reset['komunikat'], ENT_QUOTES, 'UTF-8'); ?>
        </p>
        <p><a href="admin/admin.php">Powrót do logowania</a></p>
      </section>

    <?php endif; ?>
    </main>
<?php require __DIR__ . '/includes/stopka.php'; ?>
  </body>
</html>
