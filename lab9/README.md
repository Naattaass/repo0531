# Dane środowiska

Autor: Dariusz Tylza
Data: 14.12.2026
Projekt: demo-sklep
Wersja: v1.8 (stan wyjściowy v1.7 skopiowany z lab8)
Środowisko: LAMP - http://localhost/lab9/ - Linux (CachyOS), Apache, MariaDB, PHP, composer, PHPMailer, HTML Purifier, Mailpit
Przeglądarka: Mozilla LibreWolf 153.0.3-1
Wersja jQuery: 4.0.0.

# Stan wyjściowy

Katalog `lab9` jest kopią `lab8`. Aplikacja korzysta z odrębnej kopii bazy
`moja_strona_lab9` (tabele `page_list` i `admin_accounts` z danymi testowymi
z `sql/`). Konfiguracje PDO wskazują na tę bazę, a `bazowy_adres` poczty na `/lab9`.
Lokalne pliki konfiguracyjne (`cfg.php`, `cfg_auth.php`, `cfg_mail.php`,
`admin/cfg_admin.php`) są w `.gitignore`; w repozytorium są tylko `*.example.php`.

# Próby przed zmianami (stan wyjściowy, v1.7)

Próby 1–5 wykonuje skrypt `tests/proby.sh` (curl + API Mailpit): sprawdza
kody HTTP, treść stron i liczbę nowych wiadomości w Mailpit. Te same kroki
można wykonać ręcznie w przeglądarce (panel Sieć, skrzynka Mailpit).
Skrypt nie wypisuje haseł ani linków resetujących.

| Próba | Kroki | Oczekiwanie | Wynik przed |
|---|---|---|---|
| 1. Widoki i katalog | GET `index.php`, `?idp=filmy`, `css/style.css`, `status.php`, `?idp=nie-ma-takiej`, `?idp=polecamy` (szkic); `lab4.php?kategoria=ksiazki`; POST wyboru produktu i ponowny GET `lab4.php` | 200 dla widoków, 404 dla nieznanego aliasu i szkicu, filtr pokazuje tylko książki, wybór zapamiętany | zgodnie z oczekiwaniem (10/10) |
| 2. Edycja i dostęp do CMS | logowanie, zapis szkicu id=5 bez publikacji, sprawdzenie menu, publikacja, sprawdzenie menu, powrót do szkicu, wylogowanie, GET `admin.php?akcja=edytuj&id=5` | szkicu brak w menu, po publikacji jest; po wylogowaniu zamiast formularza edycji formularz logowania | zgodnie z oczekiwaniem (9/9) |
| 3. Kontakt i poczta | POST poprawnego formularza, GET potwierdzenia, odświeżenie; Mailpit wyłączony i POST w nowej sesji | 303 i dokładnie 1 nowa wiadomość, odświeżenie nie dodaje wiadomości; bez Mailpit 503 | zgodnie z oczekiwaniem (5/5) |
| 4. Reset hasła i sesja | profil 1: logowanie i wybór produktu; profil 2: prośba o reset, link z Mailpit, nowe hasło, ponowne użycie linku; logowanie starym i nowym hasłem; profil 1: odświeżenie panelu i katalogu | 303, 1 wiadomość, użyty link 400, stare hasło odrzucone, nowe działa; w profilu 1 panel znika, wybór zostaje | zgodnie z oczekiwaniem (13/13) |
| 5. Błąd danych przy edycji | zalogowany: GET `admin.php?akcja=edytuj&id=0` i POST `zapisz_edytuj` z `id=0`; `CHECKSUM TABLE page_list` przed i po | 400 w obu przypadkach, suma kontrolna bez zmian | zgodnie z oczekiwaniem (3/3) |

Wynik skryptu: `Podsumowanie: OK=41, BŁĄD=0`.

## Błędy wykryte w stanie wyjściowym (poza tabelą prób)

1. **Logowanie nieistniejącym loginem kończy się 500.** `PDOStatement::fetch()`
   zwraca `false`, a kod porównywał `$konto === null`, więc dochodził do
   `password_verify($haslo, $konto['password_hash'])` z `null` i przy
   `strict_types=1` rzucał `TypeError`. Oczekiwane: ten sam komunikat
   „Nieprawidłowy login lub hasło” co przy złym haśle.
2. **Link „Powrót do logowania” w `reset_hasla.php` prowadzi do 404.**
   Plik leży w katalogu głównym, a link wskazywał `admin.php` zamiast `admin/admin.php`.

Każdy z błędów jest poprawiony w osobnym commicie.

# Uruchomienie (start z czystej kopii)

1. Sklonuj repozytorium i skopiuj katalog `lab9` do `htdocs/lab9`
   (albo ustaw `DocumentRoot` tak, by aplikacja była pod `http://localhost/lab9/`).
2. Zależności PHP: w katalogu `lab9` wykonaj `composer install`
   (instaluje HTML Purifier i PHPMailer według `composer.lock`;
   jQuery leży w repozytorium w `vendor/jquery-4.0.0.min.js`).
3. Baza (jako root MariaDB), w tej kolejności:
   `sql/schema.sql`, `sql/seed.sql`, `sql/08_admin.sql`, `sql/09_konta.sql`.
   Przed wykonaniem zamień w `08_admin.sql` i `09_konta.sql` hasła `ZMIEN_HASLO_*`.
   Powstaje odrębna baza `moja_strona_lab9` z kontami:
   `u_moja_strona` (SELECT na `page_list`), `admin_ms` (SELECT/INSERT/UPDATE/DELETE
   na `page_list`), `autho_ms` (SELECT/UPDATE na `admin_accounts`).
4. Konto administratora: ustaw własny skrót hasła, np.
   `php -r 'echo password_hash("TwojeHaslo", PASSWORD_DEFAULT), "\n";'`
   i `UPDATE admin_accounts SET password_hash = '...' WHERE login = 'admin';`.
5. Konfiguracje lokalne (nie trafiają do Gita):
   `cp cfg.example.php cfg.php`, `cp cfg_auth.example.php cfg_auth.php`,
   `cp cfg_mail.example.php cfg_mail.php`, `cp admin/cfg_admin.example.php admin/cfg_admin.php`
   i wpisz hasła kont z punktu 3. W `cfg_mail.php` `bazowy_adres` = adres aplikacji
   (link w mailu resetu).
6. Poczta testowa: uruchom Mailpit (SMTP `127.0.0.1:1025`, skrzynka `http://localhost:8025`).
7. Próby: `ADMIN_PASS='TwojeHaslo' MYSQL_CMD='mysql -u root -p moja_strona_lab9' tests/proby.sh`
   (opcjonalnie `MAILPIT_OFF`/`MAILPIT_ON` dla próby 503) oraz `php tests/test_kontakt.php`.

# Odpowiedzialność plików

| Plik | Rola |
|---|---|
| `index.php` | kontroler części publicznej: sprawdza alias `idp`, pobiera stronę i menu, ustawia 404/500, renderuje widok |
| `showpage.php` | dostęp do bazy dla części publicznej: `PokazPodstrone()` (strona po aliasie), `PobierzMenu()` |
| `contact.php` | formularz kontaktowy (`PokazKontakt()`, `SprawdzDaneKontaktu()`, `WyslijMailKontakt()`) i prośba o reset (`PrzypomnijHaslo()`) |
| `reset_hasla.php` | widoki resetu hasła, sprawdzenie kodu (`KodResetuAktywny()`) i zmiana hasła (`UstawNoweHasloKodem()`) |
| `admin/admin.php` | panel CMS: logowanie, sesja (`SprawdzSesjeAdministratora()`), widoki i zapisy podstron |
| `admin/podstrony.php` | dostęp do bazy dla panelu: lista, odczyt, zapis, dodanie, usunięcie podstrony |
| `admin/oczyszczanie.php` | `OczyscHtml()` – HTML Purifier dla treści edytowanej w CMS |
| `includes/poczta.php` | wysyłka: wspólna `WyslijMailSMTP()` (PHPMailer, SMTP z `cfg_mail.php`) |
| `includes/csrf.php` | tokeny CSRF dla wszystkich formularzy |
| `includes/sesja.php` | parametry ciasteczka sesji i `session_start()` |
| `includes/projekt.php`, `includes/stopka.php` | nazwa i wersja projektu, wspólna stopka |
| `includes/naglowek.php`, `includes/produkty.php` | nagłówek i dane katalogu `lab4.php` |
| `lab4.php` | katalog PHP: filtr kategorii (GET), zapis wyboru w sesji (POST) |
| `status.php` | odpowiedź tekstowa dla AJAX z `js/lab3.js` |
| `cfg*.php`, `admin/cfg_admin.php` | połączenia PDO i konfiguracja poczty (lokalne; w repo `*.example.php`) |
| `sql/` | schemat, dane testowe, konta MySQL |
| `tests/` | `proby.sh` (próby 1–5), `test_kontakt.php` (reguły walidacji kontaktu) |

# Zadanie 2: refaktoryzacja

## Styl (PHP-FIG) w zmienianych plikach
4 spacje na poziom wcięcia, bez tabulatorów, jedna instrukcja w wierszu,
klamra otwierająca jednowierszowej deklaracji funkcji w następnym wierszu,
`} elseif` / `} else` w jednym wierszu z klamrą zamykającą, pusty wiersz
po `<?php`. Nowe funkcje mają nazwy opisujące działanie (`SprawdzDaneKontaktu`,
`WyczyscLogowaniePanelu`, `PobierzPodstroneLubZakoncz`, `KodResetuAktywny`,
`UstawNoweHasloKodem`, `PobierzMenu`, `TokenCsrfPoprawny`).

## contact.php
`WyslijMailKontakt()` robiła wszystko naraz: CSRF, limit, walidację trzech pól,
złożenie treści i wysyłkę. Walidacja jest teraz w
`SprawdzDaneKontaktu($email, $temat, $tresc)`, która nie czyta `$_POST` i nie zmienia
stanu, tylko zwraca `['dane' => [...], 'bledy' => []]` albo `['dane' => null, 'bledy' => [...]]`.
`WyslijMailKontakt()` na podstawie wyniku pokazuje błędy (400) albo wysyła pocztę
przez `WyslijMailSMTP()` (303/503). Reguły walidacji bez zmian
(e-mail `FILTER_VALIDATE_EMAIL`, temat 3–120, treść 10–2000 znaków, odrzucanie tablic).
Zachowane: `PokazKontakt()`, `WyslijMailKontakt()`, `PrzypomnijHaslo()`.
Test: `php tests/test_kontakt.php` (11 przypadków, w tym granice długości i tablice)
oraz próba 3.

## Panel – sesja
W labie 8 sprawdzanie zalogowania i `session_version` było już w jednej funkcji
(`admin_sesja_ok()`) wywoływanej przed widokami i zapisami. Dlatego w zamian:

- **powtórzone czyszczenie stanu logowania** – ten sam `unset()` czterech kluczy był
  w trzech miejscach; teraz `WyczyscLogowaniePanelu()`. Usuwa tylko klucze panelu,
  więc `$_SESSION['ostatni_wybor']` (wybór produktu) zostaje – potwierdza to próba 4.
  Funkcja sesji ma nazwę `SprawdzSesjeAdministratora()` i opis PHPDoc.
- **powtórzone pobieranie podstrony po id** – walidacja `id` (400), odczyt (500)
  i brak rekordu (404) były skopiowane przy zapisie, usuwaniu i widoku GET; teraz
  `PobierzPodstroneLubZakoncz()`. Potwierdza próba 5 (id = 0 → 400 w GET i POST).
- `waliduj_dane()` nie zagląda już sama do `$_POST['status']`, dostaje wartość argumentem.

Kolejność w POST bez zmian: lista dozwolonych akcji (400) → token CSRF (403) →
`SprawdzSesjeAdministratora()` (403) → walidacja → zapis.

## Inne usunięte powtórzenia
- `includes/csrf.php`: trzy kopie funkcji CSRF (kontakt, reset, panel) → jedna trójka
  funkcji z kluczem sesji w argumencie; każdy formularz nadal ma osobny token.
- `includes/poczta.php`: `WyslijMailSMTP()` wydzielona z `contact.php` jako wspólna funkcja wysyłki.
- `includes/projekt.php` + `includes/stopka.php`: wersja v1.8 w jednym miejscu
  (w `reset_hasla.php` była wpisana na sztywno).

## PHPDoc
Opisane wejście, wynik i skutki m.in.: `PokazPodstrone()` (rekord albo `null`, gdy
nie ma opublikowanej strony o aliasie), `PobierzMenu()`, `SprawdzDaneKontaktu()`,
`WyslijMailKontakt()` (skutek: wysłanie poczty, zapis limitu w sesji),
`WyslijMailSMTP()`, `PrzypomnijHaslo()`, `SprawdzSesjeAdministratora()`,
`PobierzPodstroneLubZakoncz()`, `KodResetuAktywny()`, `UstawNoweHasloKodem()`.

# Zadanie 3: przepływ danych

## 1. Odczyt podstrony
- **Żądanie:** `GET index.php?idp=filmy`
- **Wejście:** `idp` (opcjonalny; brak lub pusty → `glowna`)
- **Sprawdzenie:** `index.php` – `is_string`, `trim`, format `^[a-z0-9-]{1,20}$`
- **Baza:** `PokazPodstrone()` w `showpage.php` – `SELECT ... WHERE alias = :alias AND status = 1 LIMIT 1`
  (konto tylko do odczytu); `PobierzMenu()` – opublikowane strony `ORDER BY id`
- **Sukces:** 200, strona z menu; treść HTML z bazy była oczyszczona przy zapisie w CMS
- **Błąd:** zły format albo brak opublikowanego rekordu → 404; wyjątek PDO → 500 (szczegóły tylko w `error_log`)

## 2. Zapis edycji w CMS
- **Żądanie:** `POST admin/admin.php`
- **Wejście:** `akcja=zapisz_edytuj`, `csrf`, `id`, `tytul`, `tresc`, `status` (checkbox, opcjonalny)
- **Sprawdzenie:** akcja z listy (400) → `TokenCsrfPoprawny('csrf_admin')` (403) →
  `SprawdzSesjeAdministratora()` (403) → `PobierzPodstroneLubZakoncz()` (`id` ≥ 1: 400, brak: 404) →
  `waliduj_dane()` (tytuł 1–255, treść przez `OczyscHtml()` niepusta i ≤ 60 000 B, status 0/1: 400) →
  strona główna nie może być szkicem (409)
- **Baza:** `ZapiszPodstrone()` – `UPDATE page_list SET ... WHERE id = :id` (konto panelu)
- **Sukces:** 303 → `admin.php?akcja=edytuj&id=N` z komunikatem „Zapisano zmiany”
- **Błąd:** 400/403/404/409 z komunikatem, 500 przy awarii bazy; dane w bazie bez zmian

## 3. Wysyłka formularza kontaktowego
- **Żądanie:** `POST index.php?idp=kontakt`
- **Wejście:** `akcja=wyslij_kontakt`, `csrf`, `email`, `temat`, `tresc`
- **Sprawdzenie:** `TokenCsrfPoprawny('csrf_kontakt')` (403) → limit 30 s w sesji (429) →
  `SprawdzDaneKontaktu()` (400)
- **Poczta:** `WyslijMailSMTP()` – From i To z `cfg_mail.php`, stały temat, adres klienta
  po walidacji wyłącznie w `Reply-To`, treść tekstowa
- **Sukces:** 303 → `index.php?idp=kontakt&wyslano=1` (odświeżenie to GET, bez ponownej wysyłki)
- **Błąd:** 400 z listą błędów i wpisanymi wartościami (zakodowanymi `htmlspecialchars`), 503 przy awarii SMTP

## 4. Ustawienie nowego hasła
- **Żądanie:** `POST reset_hasla.php` (formularz otwarty z linku `GET reset_hasla.php?token=...`)
- **Wejście:** `akcja=zmien_haslo`, `csrf`, `token`, `haslo`, `haslo2`
- **Sprawdzenie:** akcja z listy (400) → `TokenCsrfPoprawny('csrf_reset')` (403) →
  `KodResetuMaPoprawnyFormat()` (64 znaki hex, 400) → hasła zgodne, ≥ 12 znaków, ≤ 72 bajty (400)
- **Baza:** `UstawNoweHasloKodem()` – jeden `UPDATE admin_accounts SET password_hash, reset_token_hash = NULL,
  reset_expires_at = NULL, session_version = session_version + 1 WHERE reset_token_hash = :skrot AND reset_expires_at > UTC_TIMESTAMP()`
- **Sukces:** dokładnie 1 zmieniony wiersz → 303 → `admin/admin.php?reset=ok`; inne sesje panelu
  tracą dostęp przy następnym żądaniu (inna `session_version`)
- **Błąd:** 0 wierszy (kod zły, zużyty, wygasły) → 400 „Kod jest niepoprawny, zużyty albo wygasł”

**Dlaczego GET nie zużywa kodu:** otwarcie linku wykonuje tylko `SELECT` w
`KodResetuAktywny()`. GET musi być bezpieczny i powtarzalny – link może otworzyć skaner
poczty albo podgląd wiadomości. Gdyby GET czyścił kod, automat zużyłby go, zanim
administrator ustawi hasło. Kod zużywa wyłącznie POST z tokenem CSRF (komentarz w kodzie).

## Kontrola danych wejściowych
- `$_GET`: `idp` (typ, format), `akcja` w panelu (lista dozwolonych), `id` (`FILTER_VALIDATE_INT`, `min_range` 1),
  `token` (format), `kategoria` w `lab4.php` (lista), `wyslano`, `info`, `reset` (porównanie z jedną stałą wartością).
- `$_POST`: każde pole sprawdzane `is_string`/`filter_var` przed użyciem; tablice odrzucane.
- Plików PHP nie wybiera użytkownik: `require_once __DIR__ . '/...'` ze stałych ścieżek; alias wskazuje tylko rekord w bazie.
- Zapisy (panel, kontakt, reset) wymagają tokenu CSRF zgodnego z sesją (`hash_equals`); zapisy panelu dodatkowo ważnej sesji administratora.
- Wszystkie zapytania z danymi: `prepare()` + `execute()`; `PDO::ATTR_EMULATE_PREPARES = false`.
- Zwykły tekst w HTML przez `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`; treść HTML z CMS przez HTML Purifier przy zapisie.

# Zadanie 4: zapytania i LIMIT

| Zapytanie | Ile wierszy | Co to zapewnia |
|---|---|---|
| `PokazPodstrone()`: `SELECT id, page_title, page_content FROM page_list WHERE alias = :alias AND status = 1 LIMIT 1` | 0 albo 1 | równość na `alias` z kluczem unikalnym `alias_key` wskazuje najwyżej 1 wiersz; `LIMIT 1` dodatkowo ogranicza wynik odczytu |
| `PobierzMenu()`: `SELECT alias, page_title FROM page_list WHERE status = 1 ORDER BY id` | wszystkie opublikowane (w danych testowych 4 z 5) | celowo bez `LIMIT` – menu ma pokazać każdą opublikowaną stronę; `WHERE status = 1` pomija szkice, `ORDER BY id` ustala kolejność |
| `ZapiszPodstrone()`: `UPDATE page_list SET ... WHERE id = :id` | 0 albo 1 | `id` to klucz główny, równość wskazuje najwyżej 1 wiersz; o wyborze rekordu decyduje `WHERE`, a `id` jest wcześniej sprawdzone (≥ 1, rekord istnieje) |
| `UsunPodstrone()`: `DELETE FROM page_list WHERE id = :id` | 0 albo 1 | jak wyżej; dodatkowo strony `glowna` nie można usunąć (409) |

## EXPLAIN dla odczytu po aliasie

```
EXPLAIN SELECT id, page_title, page_content FROM page_list
WHERE alias = 'filmy' AND status = 1 LIMIT 1;
```

| id | select_type | table | type | possible_keys | key | key_len | ref | rows |
|---|---|---|---|---|---|---|---|---|
| 1 | SIMPLE | page_list | const | alias_key | **alias_key** | 82 | const | 1 |

Kolumna `key` = `alias_key`: baza użyła unikalnego indeksu na `alias`. Typ `const`
oznacza, że przez równość na kluczu unikalnym optymalizator wie, że pasuje najwyżej
jeden wiersz, i odczytuje go raz (`rows` = 1). `key_len` 82 = `VARCHAR(20)` × 4 bajty
utf8mb4 + 2 bajty długości. Warunek `status = 1` jest sprawdzany na tym jednym wierszu.

Dla porównania menu (`WHERE status = 1 ORDER BY id`): `type = index`, `key = PRIMARY` –
na `status` nie ma indeksu, więc baza czyta indeks główny po kolei (dzięki temu bez
sortowania) i filtruje `status` (`Using where`). Przy kilku wierszach to właściwy plan.

# Zadanie 5: porządek plików
- Usunięte: puste porzucone zrzuty `moja_strona_backup_lab7.sql` i `moja_strona_backup_lab7_1.sql`
  (brak odwołań w kodzie), nieużywane stałe `ADMIN_LOGIN`/`ADMIN_HASH` w `cfg_admin.example.php`
  (od labu 8 konto jest w bazie).
- Przeniesione do `includes/`: `poczta.php`, `csrf.php`, `projekt.php`, `stopka.php`.
  Po przeniesieniu sprawdzone ścieżki `require`, CSS, JS, obrazów i AJAX (próba 1).
- Zachowane adresy: `index.php?idp=...`, `admin/admin.php`, `reset_hasla.php`, `lab4.php`, `status.php`;
  zostały skrypty SQL, `*.example.php`, `composer.json`, `composer.lock`.
- `.gitignore`: lokalne konfiguracje, `vendor/` Composera (poza jQuery), kopie bazy, logi, poczta testowa.

# Próby po zmianach (v1.8)

Ten sam skrypt, te same dane testowe (baza odtworzona z `sql/`).

| Próba | Wynik przed | Wynik po | Różnica |
|---|---|---|---|
| 1. Widoki i katalog | 10/10 | 10/10 | brak |
| 2. Edycja i dostęp do CMS | 9/9 | 9/9 | brak |
| 3. Kontakt i poczta | 5/5 | 5/5 | brak |
| 4. Reset hasła i sesja | 13/13 | 13/13 | brak |
| 5. Błąd danych przy edycji | 3/3 | 3/3 | brak |
| 6. Start z czystej kopii | – | `git clone`, `composer install`, baza z `sql/`, konfiguracje z `*.example.php`: próby 1–5 41/41 | – |

Dodatkowo `php tests/test_kontakt.php`: wszystkie przypadki OK.
Poza tabelą: logowanie nieistniejącym loginem daje teraz komunikat (200) zamiast 500,
link „Powrót do logowania” w `reset_hasla.php` prowadzi do panelu.
