<?php

declare(strict_types=1);

/*
 * Lab 8: panel CMS
 * - konto administratora w bazie (admin_accounts) zamiast stałych konfiguracyjnych,
 * - weryfikacja wersji sesji przy każdym chronionym widoku i zapisie,
 * - link „Nie pamiętam hasła" prowadzi do reset_hasla.php.
 *
 * Połączenia PDO:
 *   $pdo_admin (cfg_admin.php)  — SELECT/INSERT/UPDATE/DELETE na page_list,
 *   $pdo_auth  (cfg_auth.php)   — SELECT/UPDATE na admin_accounts.
 */

require_once __DIR__ . '/../includes/sesja.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/cfg_admin.php';
require_once __DIR__ . '/../cfg_auth.php';
require_once __DIR__ . '/podstrony.php';
require_once __DIR__ . '/oczyszczanie.php';

$tytul = 'Panel CMS';

/**
 * Usuwa z sesji wyłącznie stan logowania panelu: flagę, id konta, wersję
 * sesji i token CSRF panelu. Pozostałe dane sesji, m.in. wybór produktu
 * z katalogu ($_SESSION['ostatni_wybor']) i token kontaktu, zostają.
 * Wcześniej ten sam unset() był powtórzony w trzech miejscach.
 */
function WyczyscLogowaniePanelu(): void
{
    unset(
        $_SESSION['admin_zalogowany'],
        $_SESSION['admin_id'],
        $_SESSION['admin_ver_sesji'],
        $_SESSION['csrf_admin']
    );
}

/**
 * Jedno miejsce sprawdzania, czy sesja panelu jest ważna. Wywoływana przed
 * każdym chronionym widokiem (GET) i przed każdym zapisem (POST) — po
 * sprawdzeniu tokenu CSRF.
 *
 * Sesja jest ważna, gdy jest flaga zalogowania, konto o admin_id istnieje
 * w admin_accounts, a jego session_version równa się wersji zapisanej
 * w sesji przy logowaniu. Reset hasła podnosi session_version, więc
 * wszystkie wcześniejsze sesje przestają być ważne przy następnym żądaniu.
 *
 * @param PDO $pdo_auth połączenie z prawem SELECT na admin_accounts
 * @return bool true, gdy administrator jest zalogowany i sesja aktualna
 *
 * Skutek: przy nieważnej sesji WyczyscLogowaniePanelu(); przy awarii bazy
 * odpowiedź 500 i koniec skryptu.
 */
function SprawdzSesjeAdministratora(PDO $pdo_auth): bool
{
    if (empty($_SESSION['admin_zalogowany'])) {
        return false;
    }

    $id = $_SESSION['admin_id'] ?? null;
    $ver = $_SESSION['admin_ver_sesji'] ?? null;
    if (!is_int($id) || !is_int($ver)) {
        WyczyscLogowaniePanelu();
        return false;
    }

    try {
        $stmt = $pdo_auth->prepare(
            'SELECT session_version FROM admin_accounts
             WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
    } catch (Throwable $e) {
        error_log('[demo-sklep][admin] Blad bazy: ' . $e->getMessage());
        blad(500, 'Awaria bazy danych.');
    }

    if ($row === false || (int) $row['session_version'] !== $ver) {
        WyczyscLogowaniePanelu();
        return false;
    }
    return true;
}

function FormularzLogowania(string $komunikat = ''): void

{
    ?>
    <section class="admin_login">
      <h2>Logowanie</h2>
      <?php if (($_GET['reset'] ?? '') === 'ok'): ?>
        <p class="f_status" role="status">
          Hasło zostało zmienione. Zaloguj się nowym hasłem.
        </p>
      <?php endif; ?>
      <?php if ($komunikat !== ''): ?>
        <p class="f_error" role="alert">
          <?php echo htmlspecialchars($komunikat, ENT_QUOTES, 'UTF-8'); ?>
        </p>
      <?php endif; ?>
      <form method="post" action="admin.php" class="form_admin">
        <?php echo PoleTokenuCsrf('csrf_admin'); ?>
        <input type="hidden" name="akcja" value="login" />
        <label for="admin-login">Login:</label>
        <input type="text" id="admin-login" name="login"
               autocomplete="username" required />
        <label for="admin-haslo">Hasło:</label>
        <input type="password" id="admin-haslo" name="haslo"
               autocomplete="current-password" required />
        <button type="submit">Zaloguj</button>
      </form>
      <p><a href="../reset_hasla.php">Nie pamiętam hasła</a></p>
    </section>
    <?php
}

function FormularzPodstrony(string $tryb, ?array $rekord = null): void

{
    $nowa = ($tryb === 'nowa');

    $id       = $rekord !== null ? (int) $rekord['id'] : 0;
    $alias    = $rekord !== null ? (string) $rekord['alias'] : '';
    $tytul    = $rekord !== null ? (string) $rekord['page_title'] : '';
    $tresc    = $rekord !== null ? (string) $rekord['page_content'] : '';
    $status   = $rekord !== null ? (int) $rekord['status'] : 1;

    $tytul = is_string($_POST['tytul'] ?? null) ? (string) $_POST['tytul'] : $tytul;
    $tresc = is_string($_POST['tresc'] ?? null) ? (string) $_POST['tresc'] : $tresc;
    if ($nowa && is_string($_POST['alias'] ?? null)) {
        $alias = (string) $_POST['alias'];
    }
    $status_post = $_POST['status'] ?? null;
    if (is_string($status_post) && $status_post === '1') {
        $status = 1;
    } elseif (array_key_exists('status', $_POST)) {
        $status = 0;
    }

    $chroniona = (!$nowa && $alias === 'glowna');
    ?>
    <section class="admin_edycja">
      <h2><?php echo $nowa ? 'Nowa podstrona' : 'Edycja podstrony'; ?></h2>

      <form method="post" action="admin.php" class="form_admin">
        <?php echo PoleTokenuCsrf('csrf_admin'); ?>
        <?php if ($nowa): ?>
          <input type="hidden" name="akcja" value="nowa_podstrona" />
        <?php else: ?>
          <input type="hidden" name="akcja" value="zapisz_edytuj" />
          <input type="hidden" name="id" value="<?php echo $id; ?>" />
        <?php endif; ?>

        <label for="fp-alias">Alias (małe litery a-z, cyfry, łączniki; 1–20 znaków):</label>
        <?php if ($nowa): ?>
          <input type="text" id="fp-alias" name="alias" maxlength="20"
                 pattern="[a-z0-9-]{1,20}"
                 value="<?php echo htmlspecialchars($alias, ENT_QUOTES, 'UTF-8'); ?>"
                 required />
        <?php else: ?>
          <p>Alias: <code><?php echo htmlspecialchars($alias, ENT_QUOTES, 'UTF-8'); ?></code>
           <small>(niezmienny — tylko do odczytu)</small></p>
        <?php endif; ?>

        <label for="fp-tytul">Tytuł:</label>
        <input type="text" id="fp-tytul" name="tytul" maxlength="255"
               value="<?php echo htmlspecialchars($tytul, ENT_QUOTES, 'UTF-8'); ?>"
               required />

        <label for="fp-tresc">Treść (HTML):</label>
        <textarea id="fp-tresc" name="tresc" rows="20"
          ><?php echo htmlspecialchars($tresc, ENT_QUOTES, 'UTF-8'); ?></textarea>

        <label for="fp-status">
          <input type="checkbox" id="fp-status" name="status" value="1"
            <?php if ($status === 1 || $chroniona): ?>checked<?php endif; ?>
            <?php if ($chroniona): ?>disabled<?php endif; ?> />
          Opublikowana<?php if ($chroniona): ?> (strona główna — zawsze publikowana)<?php endif; ?>
        </label>

        <button type="submit"><?php echo $nowa ? 'Utwórz podstronę' : 'Zapisz zmiany'; ?></button>
      </form>
      <p><a href="admin.php">&larr; Wróć do listy</a></p>
    </section>
    <?php
}

function EdytujPodstrone(array $rekord): void

{
    FormularzPodstrony('edytuj', $rekord);
}

function PotwierdzUsuniecie(array $rekord): void

{
    $id    = (int) $rekord['id'];
    $alias = (string) $rekord['alias'];
    $tytul = (string) $rekord['page_title'];
    ?>
    <section class="admin_usun">
      <h2>Usuwanie podstrony</h2>

      <p>Czy na pewno usunąć podstronę
        <strong>#<?php echo $id; ?> — „<?php echo htmlspecialchars($tytul, ENT_QUOTES, 'UTF-8'); ?>”</strong>
        (alias: <code><?php echo htmlspecialchars($alias, ENT_QUOTES, 'UTF-8'); ?></code>)?
      </p>
      <p class="f_error">Operacja jest nieodwracalna.</p>

      <form method="post" action="admin.php" class="form_admin">
        <?php echo PoleTokenuCsrf('csrf_admin'); ?>
        <input type="hidden" name="akcja" value="usun_podstrone" />
        <input type="hidden" name="id" value="<?php echo $id; ?>" />
        <button type="submit">Tak, usuń</button>
      </form>
      <form method="post" action="admin.php" class="form_admin">
        <?php echo PoleTokenuCsrf('csrf_admin'); ?>
        <input type="hidden" name="akcja" value="anuluj" />
        <button type="submit" class="admin_anuluj">Anuluj</button>
      </form>

      <p><a href="admin.php">&larr; Wróć do listy</a></p>
    </section>
    <?php
}

function flash_ustaw(string $tekst): void

{
    $_SESSION['flash_admin'] = $tekst;
}

function flash_wez(): string

{
    if (isset($_SESSION['flash_admin']) && is_string($_SESSION['flash_admin'])) {
        $tekst = $_SESSION['flash_admin'];
        unset($_SESSION['flash_admin']);
        return $tekst;
    }
    return '';
}

function blad(int $kod, string $komunikat): never

{
    http_response_code($kod);
    exit(htmlspecialchars($komunikat, ENT_QUOTES, 'UTF-8'));
}

/**
 * Sprawdza identyfikator podstrony z żądania i pobiera jej rekord.
 * Zastępuje trzy powtórzone bloki (zapis, usunięcie, widok edycji/usunięcia).
 *
 * @param PDO   $pdo    połączenie panelu (SELECT na page_list)
 * @param mixed $id_raw surowa wartość $_GET['id'] albo $_POST['id']
 * @return array rekord podstrony (id, alias, page_title, page_content, status)
 *
 * Skutek: kończy skrypt kodem 400 (id nie jest liczbą całkowitą >= 1, np. 0),
 * 404 (brak rekordu) albo 500 (awaria bazy).
 */
function PobierzPodstroneLubZakoncz(PDO $pdo, mixed $id_raw): array
{
    $id = filter_var($id_raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        blad(400, 'Błędny identyfikator podstrony.');
    }

    try {
        $rekord = PobierzPodstrone($pdo, $id);
    } catch (Throwable $e) {
        error_log('[demo-sklep][admin] Blad bazy: ' . $e->getMessage());
        blad(500, 'Awaria bazy danych.');
    }

    if ($rekord === null) {
        blad(404, 'Nie ma takiej podstrony.');
    }
    return $rekord;
}

function waliduj_alias(mixed $alias_raw): ?string

{
    if (!is_string($alias_raw)) {
        return null;
    }
    $alias = trim($alias_raw);
    if (!preg_match('/^[a-z0-9-]{1,20}$/', $alias)) {
        return null;
    }
    return $alias;
}

/**
 * Sprawdza tytuł, treść i pole publikacji podstrony przed zapisem.
 *
 * Treść HTML jest oczyszczana przez HTML Purifier (OczyscHtml()); zapisywana
 * jest wersja oczyszczona. Brak checkboxa status oznacza szkic (0).
 *
 * @param mixed $tytul_raw    $_POST['tytul'], 1–255 znaków po trim()
 * @param mixed $tresc_raw    $_POST['tresc'], niepusta po oczyszczeniu, do 60 000 bajtów
 * @param mixed $status_raw   $_POST['status'] albo null, gdy pola nie wysłano
 * @param array $bledy        lista, do której trafiają komunikaty błędów
 * @return array|null [tytuł, oczyszczona treść, status 0|1] albo null przy błędach
 */
function waliduj_dane(mixed $tytul_raw, mixed $tresc_raw, mixed $status_raw, array &$bledy): ?array
{
    if (!is_string($tytul_raw)) {
        $bledy[] = 'Błędny tytuł.';
        $tytul = null;
    } else {
        $tytul = trim($tytul_raw);
        if ($tytul === '' || mb_strlen($tytul, 'UTF-8') > 255) {
            $bledy[] = 'Tytuł musi mieć od 1 do 255 znaków.';
            $tytul = null;
        }
    }

    if (!is_string($tresc_raw)) {
        $bledy[] = 'Błędna treść.';
    } else {
        $oczyszczona = OczyscHtml($tresc_raw);
        if (trim($oczyszczona) === '') {
            $bledy[] = 'Treść nie może być pusta.';
        } elseif (strlen($oczyszczona) > 60000) {
            $bledy[] = 'Treść jest zbyt długa (limit 60 000 bajtów).';
        }
        $tresc_raw = $oczyszczona;
    }

    if ($status_raw === null) {
        $status = 0;
    } elseif (is_string($status_raw) && $status_raw === '1') {
        $status = 1;
    } else {
        $bledy[] = 'Błędna wartość pola publikacji.';
        $status = null;
    }

    if ($bledy !== []) {
        return null;
    }
    return [$tytul, $tresc_raw, $status];
}

$blad_logowania = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

    $akcja = $_POST['akcja'] ?? '';
    if (!is_string($akcja)
        || !in_array($akcja, [
            'login', 'wyloguj', 'zapisz_edytuj', 'nowa_podstrona',
            'usun_podstrone', 'anuluj',
        ], true)) {
        blad(400, 'Nieznana akcja.');
    }

    if (!TokenCsrfPoprawny('csrf_admin')) {
        blad(403, 'Dostęp zabroniony.');
    }

    if ($akcja === 'login') {

        if (!empty($_SESSION['admin_zalogowany'])) {
            header('Location: admin.php', true, 303);
            exit;
        }

        // Lab 8: konto pobierane z bazy zamiast stałych konfiguracyjnych
        $login = $_POST['login'] ?? null;
        $haslo = $_POST['haslo'] ?? null;

        // fetch() zwraca false, gdy loginu nie ma w bazie — dlatego porównanie z false
        $konto = false;
        if (is_string($login) && is_string($haslo)) {
            try {
                $stmt = $pdo_auth->prepare(
                    'SELECT id, password_hash, session_version
                     FROM admin_accounts
                     WHERE login = :login LIMIT 1'
                );
                $stmt->execute([':login' => $login]);
                $konto = $stmt->fetch();
            } catch (Throwable $e) {
                error_log('[demo-sklep][admin] Blad bazy: ' . $e->getMessage());
                blad(500, 'Awaria bazy danych.');
            }
        }

        if ($konto === false || !is_string($haslo)
            || !password_verify($haslo, $konto['password_hash'])) {
            $blad_logowania = 'Nieprawidłowy login lub hasło';
        } else {
            session_regenerate_id(true);
            $_SESSION['admin_zalogowany']  = true;
            $_SESSION['admin_id']          = (int) $konto['id'];
            $_SESSION['admin_ver_sesji']   = (int) $konto['session_version'];
            $_SESSION['csrf_admin']        = bin2hex(random_bytes(32));
            header('Location: admin.php', true, 303);
            exit;
        }
    } elseif ($akcja === 'wyloguj') {

        WyczyscLogowaniePanelu();
        header('Location: admin.php', true, 303);
        exit;
    } elseif ($akcja === 'anuluj') {
        header('Location: admin.php', true, 303);
        exit;
    } else {

        // Lab 8: ochrona zapisu z weryfikacją konta i wersji sesji w bazie
        if (!SprawdzSesjeAdministratora($pdo_auth)) {
            blad(403, 'Brak dostępu.');
        }

        // zapisz edycje
        if ($akcja === 'zapisz_edytuj') {

            $rekord = PobierzPodstroneLubZakoncz($pdo_admin, $_POST['id'] ?? null);
            $id = (int) $rekord['id'];

            $bledy = [];
            $dane = waliduj_dane($_POST['tytul'] ?? null, $_POST['tresc'] ?? null,
                $_POST['status'] ?? null, $bledy);

            if ($dane === null) {
                blad(400, implode(' ', $bledy));
            }

            [$tytul_n, $tresc_n, $status_n] = $dane;

            if ((string) $rekord['alias'] === 'glowna' && $status_n !== 1) {
                blad(409, 'Strony głównej nie wolno wyłączać.');
            }

            try {
                ZapiszPodstrone($pdo_admin, $id, $tytul_n, $tresc_n, $status_n);
            } catch (Throwable $e) {
                error_log('[demo-sklep][admin] Blad zapisu: ' . $e->getMessage());
                blad(500, 'Awaria bazy danych.');
            }

            flash_ustaw('Zapisano zmiany podstrony.');
            header('Location: admin.php?akcja=edytuj&id=' . $id, true, 303);
            exit;
        }

        // dodaj podstrone
        if ($akcja === 'nowa_podstrona') {

            $alias = waliduj_alias($_POST['alias'] ?? null);
            if ($alias === null) {
                blad(400, 'Alias musi mieć 1–20 znaków: małe litery a-z, cyfry lub łączniki.');
            }

            $bledy = [];
            $dane = waliduj_dane($_POST['tytul'] ?? null, $_POST['tresc'] ?? null,
                $_POST['status'] ?? null, $bledy);

            if ($dane === null) {
                blad(400, implode(' ', $bledy));
            }

            [$tytul_n, $tresc_n, $status_n] = $dane;

            try {
                $nowe_id = DodajNowaPodstrone($pdo_admin, $alias, $tytul_n, $tresc_n, $status_n);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    blad(409, 'Podstrona o takim aliasie już istnieje.');
                }
                error_log('[demo-sklep][admin] Blad INSERT: ' . $e->getMessage());
                blad(500, 'Awaria bazy danych.');
            } catch (Throwable $e) {
                error_log('[demo-sklep][admin] Blad INSERT: ' . $e->getMessage());
                blad(500, 'Awaria bazy danych.');
            }

            flash_ustaw('Utworzono podstronę „' . $alias . '”.');
            header('Location: admin.php?akcja=edytuj&id=' . $nowe_id, true, 303);
            exit;
        }

        // usuń podstrone
        $rekord = PobierzPodstroneLubZakoncz($pdo_admin, $_POST['id'] ?? null);
        $id = (int) $rekord['id'];

        // nie usuwaj głównej
        if ((string) $rekord['alias'] === 'glowna') {
            blad(409, 'Strony głównej nie wolno usuwać.');
        }

        try {
            UsunPodstrone($pdo_admin, $id);
        } catch (Throwable $e) {
            error_log('[demo-sklep][admin] Blad DELETE: ' . $e->getMessage());
            blad(500, 'Awaria bazy danych.');
        }

        flash_ustaw('Usunięto podstronę „'
            . (string) $rekord['page_title'] . '”.');
        header('Location: admin.php', true, 303);
        exit;
    }
}

// Lab 8: ochrona widoków z weryfikacją konta i wersji sesji w bazie
$zalogowany = SprawdzSesjeAdministratora($pdo_auth);

$widok = 'lista';
$rekord_edycji = null;
$rekord_usun = null;

if ($zalogowany) {
    $akcja_get = $_GET['akcja'] ?? '';
    if ($akcja_get === '') {
        $akcja_get = 'lista';
    }
    if (!is_string($akcja_get)
        || !in_array($akcja_get, ['lista', 'edytuj', 'nowa', 'usun'], true)) {
        blad(400, 'Nieznana akcja.');
    }
    $widok = $akcja_get;

    if ($widok === 'edytuj' || $widok === 'usun') {
        $szukany = PobierzPodstroneLubZakoncz($pdo_admin, $_GET['id'] ?? null);
        if ($widok === 'edytuj') {
            $rekord_edycji = $szukany;
        } else {
            $rekord_usun = $szukany;
        }
    }
}

$strony = [];
$widok_blad = '';
if ($zalogowany && $widok === 'lista') {
    try {
        $strony = ListaPodstron($pdo_admin);
    } catch (Throwable $e) {
        error_log('[demo-sklep][admin] Blad bazy: ' . $e->getMessage());
        http_response_code(500);
        $widok_blad = 'Wystąpił błąd serwera. Szczegóły w logu.';
    }
}

$flash = $zalogowany ? flash_wez() : '';
?>
<!doctype html>
<html lang="pl" data-theme="light">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="../css/style.css" />
    <title><?php echo htmlspecialchars($tytul, ENT_QUOTES, 'UTF-8'); ?></title>
  </head>
  <body>
    <header>
      <h1>Panel CMS</h1>
    </header>
    <main>
      <?php if (!$zalogowany): ?>

        <?php FormularzLogowania($blad_logowania); ?>

      <?php elseif ($widok === 'edytuj' && $rekord_edycji !== null): ?>

        <?php if ($flash !== ''): ?>
          <p class="f_status" role="status">
            <?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?>
          </p>
        <?php endif; ?>

        <?php EdytujPodstrone($rekord_edycji); ?>

      <?php elseif ($widok === 'nowa'): ?>

        <?php if ($flash !== ''): ?>
          <p class="f_status" role="status">
            <?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?>
          </p>
        <?php endif; ?>

        <?php FormularzPodstrony('nowa'); ?>

      <?php elseif ($widok === 'usun' && $rekord_usun !== null): ?>

        <?php PotwierdzUsuniecie($rekord_usun); ?>

      <?php elseif ($widok === 'lista'): ?>

        <?php if ($flash !== ''): ?>
          <p class="f_status" role="status">
            <?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?>
          </p>
        <?php endif; ?>

       <nav class="admin_toolbar" aria-label="Narzędzia panelu">
        <a class="admin_action" href="admin.php?akcja=nowa">Nowa podstrona</a>
        <a class="admin_action" href="../index.php">Wróć do sklepu</a>
       </nav>
        <?php if ($widok_blad !== ''): ?>
          <p class="f_error" role="alert">
            <?php echo htmlspecialchars($widok_blad, ENT_QUOTES, 'UTF-8'); ?>
          </p>
        <?php else: ?>

          <table class="admin_lista">
            <caption>Podstrony i szkice</caption>
            <thead>
              <tr>
                <th scope="col">ID</th>
                <th scope="col">Alias</th>
                <th scope="col">Tytuł</th>
                <th scope="col">Status</th>
                <th scope="col">Akcje</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($strony as $strona): ?>
              <?php $sid = (int) $strona['id']; ?>
              <tr>
                <td><?php echo $sid; ?></td>
                <td><code><?php echo htmlspecialchars($strona['alias'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                <td><?php echo htmlspecialchars($strona['page_title'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td>
                  <?php if ((int) $strona['status'] === 1): ?>
                    <span class="status_pub">Opublikowana</span>
                  <?php else: ?>
                    <span class="status_szkic">Szkic</span>
                  <?php endif; ?>
                </td>
                <td>
                  <a class="admin_action" href="admin.php?akcja=edytuj&amp;id=<?php echo $sid; ?>">Edytuj</a>
                  <a class="admin_action admin_danger" href="admin.php?akcja=usun&amp;id=<?php echo $sid; ?>">Usuń</a>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>

        <?php endif; ?>

        <form method="post" action="admin.php" class="form_admin">
          <?php echo PoleTokenuCsrf('csrf_admin'); ?>
          <input type="hidden" name="akcja" value="wyloguj" />
          <button type="submit">Wyloguj</button>
        </form>

      <?php endif; ?>
      <p><a href="../index.php">Powrót do strony głównej</a></p>
    </main>
<?php require __DIR__ . '/../includes/stopka.php'; ?>
  </body>
</html>
