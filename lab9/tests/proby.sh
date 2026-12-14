#!/usr/bin/env bash
# Lab 9 — automatyczne próby 1–5 z tabeli „Sprawdź działanie przed i po zmianach”.
#
# Wymaga: bash, curl, python3 (parsowanie JSON z API Mailpit), działającego sklepu,
# bazy z danymi testowymi (sql/*.sql) i Mailpit.
#
# Zmienne środowiskowe:
#   BASE          adres aplikacji, domyślnie http://localhost/lab9
#   MAILPIT_API   API Mailpit, domyślnie http://127.0.0.1:8025/api/v1
#   ADMIN_LOGIN   login administratora (domyślnie admin)
#   ADMIN_EMAIL   e-mail konta (domyślnie admin@cheap.test)
#   ADMIN_PASS    obecne hasło administratora (wymagane)
#   NEW_PASS      hasło ustawiane w próbie 4; na końcu skrypt wraca do ADMIN_PASS
#   MAILPIT_OFF   polecenie wyłączające Mailpit (opcjonalne, próba 503)
#   MAILPIT_ON    polecenie włączające Mailpit z powrotem (opcjonalne)
#   MYSQL_CMD     polecenie klienta bazy, np. "mysql moja_strona_lab9" (opcjonalne,
#                 do porównania sumy kontrolnej page_list w próbie 5)
#
# Skrypt nie wypisuje haseł ani linków resetujących.

set -u
BASE="${BASE:-http://localhost/lab9}"
MAILPIT_API="${MAILPIT_API:-http://127.0.0.1:8025/api/v1}"
ADMIN_LOGIN="${ADMIN_LOGIN:-admin}"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@cheap.test}"
ADMIN_PASS="${ADMIN_PASS:?Ustaw ADMIN_PASS}"
NEW_PASS="${NEW_PASS:-NoweHasloTestowe2026}"
MAILPIT_OFF="${MAILPIT_OFF:-}"
MAILPIT_ON="${MAILPIT_ON:-}"
MYSQL_CMD="${MYSQL_CMD:-}"

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
OK=0
FAIL=0

wynik() { # opis, oczekiwane, otrzymane
    if [ "$2" = "$3" ]; then
        echo "  [OK]   $1 (oczekiwano: $2)"
        OK=$((OK + 1))
    else
        echo "  [BŁĄD] $1 (oczekiwano: $2, jest: $3)"
        FAIL=$((FAIL + 1))
    fi
}

# kod HTTP; $1 = plik ciasteczek (profil przeglądarki), reszta = argumenty curl
kod() {
    local jar="$1"
    shift
    curl -s -o "$TMP/body" -w '%{http_code}' -b "$jar" -c "$jar" "$@"
}

zawiera() { grep -q -- "$1" "$TMP/body" && echo tak || echo nie; }

csrf_z_body() { grep -o 'name="csrf" value="[0-9a-f]*"' "$TMP/body" | head -1 | sed 's/.*value="//;s/"//'; }

licz_maile() {
    curl -s "$MAILPIT_API/messages?limit=1" \
        | python3 -c 'import json,sys; print(json.load(sys.stdin)["messages_count"])'
}

link_resetu() { # najnowsza wiadomość, tylko kod z linku (nie wypisujemy go)
    local id
    id=$(curl -s "$MAILPIT_API/messages?limit=1" \
        | python3 -c 'import json,sys; print(json.load(sys.stdin)["messages"][0]["ID"])')
    curl -s "$MAILPIT_API/message/$id" \
        | python3 -c 'import json,sys,re; m=re.search(r"token=([0-9a-f]{64})", json.load(sys.stdin)["Text"]); print(m.group(1) if m else "")'
}

zaloguj() { # $1 jar, $2 hasło -> kod HTTP POST logowania
    kod "$1" "$BASE/admin/admin.php" >/dev/null
    local t
    t=$(csrf_z_body)
    kod "$1" -X POST "$BASE/admin/admin.php" \
        --data-urlencode "csrf=$t" -d akcja=login \
        --data-urlencode "login=$ADMIN_LOGIN" --data-urlencode "haslo=$2"
}

resetuj_haslo() { # $1 jar, $2 nowe hasło; ustawia zmienne R_*
    kod "$1" "$BASE/reset_hasla.php" >/dev/null
    local t przed
    t=$(csrf_z_body)
    przed=$(licz_maile)
    R_PROSBA=$(kod "$1" -X POST "$BASE/reset_hasla.php" \
        --data-urlencode "csrf=$t" -d akcja=prosba_reset --data-urlencode "email=$ADMIN_EMAIL")
    sleep 1
    R_MAILE=$(( $(licz_maile) - przed ))
    R_TOKEN=$(link_resetu)
    R_GET=$(kod "$1" "$BASE/reset_hasla.php?token=$R_TOKEN")
    t=$(csrf_z_body)
    R_ZMIANA=$(kod "$1" -X POST "$BASE/reset_hasla.php" \
        --data-urlencode "csrf=$t" -d akcja=zmien_haslo --data-urlencode "token=$R_TOKEN" \
        --data-urlencode "haslo=$2" --data-urlencode "haslo2=$2")
}

echo "== Próba 1: Widoki i katalog"
J="$TMP/p1"
wynik "strona główna" 200 "$(kod "$J" "$BASE/index.php")"
wynik "Filmy (idp=filmy)" 200 "$(kod "$J" "$BASE/index.php?idp=filmy")"
wynik "arkusz stylów" 200 "$(kod "$J" "$BASE/css/style.css")"
wynik "AJAX status.php" 200 "$(kod "$J" "$BASE/status.php")"
wynik "nieznany alias" 404 "$(kod "$J" "$BASE/index.php?idp=nie-ma-takiej")"
wynik "szkic (polecamy) niedostępny publicznie" 404 "$(kod "$J" "$BASE/index.php?idp=polecamy")"
kod "$J" "$BASE/lab4.php?kategoria=ksiazki" >/dev/null
wynik "filtr książki: jest podręcznik" tak "$(zawiera 'Sound Reinforcement Textbook')"
wynik "filtr książki: brak słuchawek" nie "$(zawiera 'ATH-M40x')"
wynik "zapis wyboru produktu (303)" 303 "$(kod "$J" -X POST "$BASE/lab4.php" -d produkt=3 -d ilosc=2)"
kod "$J" "$BASE/lab4.php" >/dev/null
wynik "wybór zapamiętany w sesji" tak "$(zawiera 'Ostatni wybór: Koss PortaPro')"

echo "== Próba 2: Edycja i dostęp do CMS"
J="$TMP/p2"
wynik "logowanie (303)" 303 "$(zaloguj "$J" "$ADMIN_PASS")"
kod "$J" "$BASE/admin/admin.php?akcja=edytuj&id=5" >/dev/null
t=$(csrf_z_body)
wynik "zapis szkicu id=5 (303)" 303 "$(kod "$J" -X POST "$BASE/admin/admin.php" \
    --data-urlencode "csrf=$t" -d akcja=zapisz_edytuj -d id=5 -d tytul=Polecamy \
    --data-urlencode 'tresc=<section><h2>Polecamy</h2><p>Szkic testowy lab9.</p></section>')"
kod "$J" "$BASE/index.php" >/dev/null
wynik "szkic nie jest w menu" nie "$(zawiera 'idp=polecamy')"
wynik "publikacja id=5 (303)" 303 "$(kod "$J" -X POST "$BASE/admin/admin.php" \
    --data-urlencode "csrf=$t" -d akcja=zapisz_edytuj -d id=5 -d tytul=Polecamy -d status=1 \
    --data-urlencode 'tresc=<section><h2>Polecamy</h2><p>Szkic testowy lab9.</p></section>')"
kod "$J" "$BASE/index.php" >/dev/null
wynik "opublikowana strona jest w menu" tak "$(zawiera 'idp=polecamy')"
wynik "opublikowana strona działa" 200 "$(kod "$J" "$BASE/index.php?idp=polecamy")"
# powrót do stanu szkicu (dane testowe jak na starcie)
kod "$J" -X POST "$BASE/admin/admin.php" --data-urlencode "csrf=$t" -d akcja=zapisz_edytuj \
    -d id=5 -d tytul=Polecamy \
    --data-urlencode 'tresc=<section><h2>Polecamy</h2><p>Sekcja w przygotowaniu. Zapraszamy wkrótce!</p></section>' >/dev/null
wynik "wylogowanie (303)" 303 "$(kod "$J" -X POST "$BASE/admin/admin.php" --data-urlencode "csrf=$t" -d akcja=wyloguj)"
kod "$J" "$BASE/admin/admin.php?akcja=edytuj&id=5" >/dev/null
wynik "po wylogowaniu brak formularza edycji" nie "$(zawiera 'name="akcja" value="zapisz_edytuj"')"
wynik "po wylogowaniu formularz logowania" tak "$(zawiera 'name="akcja" value="login"')"

echo "== Próba 3: Kontakt i poczta"
J="$TMP/p3"
kod "$J" "$BASE/index.php?idp=kontakt" >/dev/null
t=$(csrf_z_body)
przed=$(licz_maile)
wynik "poprawne zgłoszenie (303)" 303 "$(kod "$J" -X POST "$BASE/index.php?idp=kontakt" \
    --data-urlencode "csrf=$t" -d akcja=wyslij_kontakt -d email=klient@example.com \
    --data-urlencode 'temat=Pytanie o słuchawki' --data-urlencode 'tresc=Czy ATH-M40x są dostępne od ręki?')"
sleep 1
wynik "jedna nowa wiadomość w Mailpit" 1 "$(( $(licz_maile) - przed ))"
wynik "strona potwierdzenia (GET po 303)" 200 "$(kod "$J" "$BASE/index.php?idp=kontakt&wyslano=1")"
wynik "odświeżenie potwierdzenia" 200 "$(kod "$J" "$BASE/index.php?idp=kontakt&wyslano=1")"
sleep 1
wynik "odświeżenie nie ponawia wysyłki" 1 "$(( $(licz_maile) - przed ))"
if [ -n "$MAILPIT_OFF" ] && [ -n "$MAILPIT_ON" ]; then
    J="$TMP/p3b"   # nowa sesja: limit 30 s liczony per sesja
    kod "$J" "$BASE/index.php?idp=kontakt" >/dev/null
    t=$(csrf_z_body)
    eval "$MAILPIT_OFF"
    sleep 1
    wynik "Mailpit wyłączony -> 503" 503 "$(kod "$J" -X POST "$BASE/index.php?idp=kontakt" \
        --data-urlencode "csrf=$t" -d akcja=wyslij_kontakt -d email=klient@example.com \
        --data-urlencode 'temat=Test awarii' --data-urlencode 'tresc=Wiadomość przy wyłączonej poczcie.')"
    eval "$MAILPIT_ON"
    sleep 2
else
    echo "  [POMINIĘTO] 503 przy wyłączonym Mailpit (ustaw MAILPIT_OFF i MAILPIT_ON)"
fi

echo "== Próba 4: Reset hasła i sesja"
A="$TMP/p4a"   # pierwszy profil przeglądarki
B="$TMP/p4b"   # drugi profil przeglądarki
wynik "profil 1: logowanie (303)" 303 "$(zaloguj "$A" "$ADMIN_PASS")"
wynik "profil 1: zapis wyboru w katalogu (303)" 303 "$(kod "$A" -X POST "$BASE/lab4.php" -d produkt=1 -d ilosc=1)"
kod "$A" "$BASE/admin/admin.php" >/dev/null
wynik "profil 1: panel dostępny" tak "$(zawiera 'value="wyloguj"')"
resetuj_haslo "$B" "$NEW_PASS"
wynik "profil 2: prośba o reset (303)" 303 "$R_PROSBA"
wynik "profil 2: jedna wiadomość z linkiem" 1 "$R_MAILE"
wynik "profil 2: otwarcie linku (GET)" 200 "$R_GET"
wynik "profil 2: ustawienie hasła (303)" 303 "$R_ZMIANA"
wynik "profil 2: użyty link" 400 "$(kod "$B" "$BASE/reset_hasla.php?token=$R_TOKEN")"
C="$TMP/p4c"
zaloguj "$C" "$ADMIN_PASS" >/dev/null
kod "$C" "$BASE/admin/admin.php" >/dev/null
wynik "stare hasło nie działa" nie "$(zawiera 'value="wyloguj"')"
C="$TMP/p4d"
zaloguj "$C" "$NEW_PASS" >/dev/null
kod "$C" "$BASE/admin/admin.php" >/dev/null
wynik "nowe hasło działa" tak "$(zawiera 'value="wyloguj"')"
kod "$A" "$BASE/admin/admin.php" >/dev/null
wynik "profil 1: po odświeżeniu panel znika" nie "$(zawiera 'value="wyloguj"')"
kod "$A" "$BASE/lab4.php" >/dev/null
wynik "profil 1: wybór produktu zostaje" tak "$(zawiera 'Ostatni wybór: Audio-Technica ATH-M40x')"
# przywrócenie hasła wyjściowego (nowa sesja = osobny limit 30 s)
resetuj_haslo "$TMP/p4e" "$ADMIN_PASS"
wynik "przywrócenie hasła wyjściowego (303)" 303 "$R_ZMIANA"

echo "== Próba 5: Błąd danych przy edycji"
J="$TMP/p5"
suma_przed=""
[ -n "$MYSQL_CMD" ] && suma_przed=$($MYSQL_CMD -N -e 'CHECKSUM TABLE page_list' | awk '{print $2}')
zaloguj "$J" "$ADMIN_PASS" >/dev/null
wynik "GET edycji id=0" 400 "$(kod "$J" "$BASE/admin/admin.php?akcja=edytuj&id=0")"
kod "$J" "$BASE/admin/admin.php" >/dev/null
t=$(csrf_z_body)
wynik "POST zapisu id=0" 400 "$(kod "$J" -X POST "$BASE/admin/admin.php" --data-urlencode "csrf=$t" \
    -d akcja=zapisz_edytuj -d id=0 -d tytul=Atak -d status=1 --data-urlencode 'tresc=<p>zmiana</p>')"
if [ -n "$MYSQL_CMD" ]; then
    wynik "page_list bez zmian (CHECKSUM TABLE)" "$suma_przed" \
        "$($MYSQL_CMD -N -e 'CHECKSUM TABLE page_list' | awk '{print $2}')"
fi

echo
echo "Podsumowanie: OK=$OK, BŁĄD=$FAIL"
[ "$FAIL" -eq 0 ]
