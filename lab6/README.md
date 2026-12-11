Autor: Dariusz Tylza
Data: 25.11.2026
Projekt: demo-sklep
Wersja: v1.5
Środowisko: LAMP - http://localhost/lab6/ - Linux (CachyOS), Apache, MariaDB, PHP
Przeglądarka: Mozilla LibreWolf 153.0.3-1
Wersja jQuery: 4.0.0.

## Stan wyjściowy

Stan z lab5 (http://localhost/lab5/index.html).
Katalog filtronawny JS, n.p. wpisanie koss chowa 2 karty produktu, wyświetlana informacja o ilości wyświetlonych pozycji
Zapis wyboru w lab4.php, po odświeżeniu wybór jest widoczny
AJAX status.php, przycisk 'Sprawdź komunikację' zwraca 'PHP działa'
Przyciska zmiany motywu na każdej podstronie działa, podstrona Video zawiera 3 filmy, choć ich tytuły i opisy nie chcą współpracować.

## Uruchamianie środowiska

W pliku konfiguracyjnym php /etc/php/php.ini odkomentowano wiersz 'extension=pdo_mysql' w celu włączenia PDO.
Zmiany w danych wprowadzano z konsoli MariaDB (sudo mariadb).
Celem uruchomienia strony lokalnie konieczne jest stworzenie bazy danych wykorzystując 'sudo mariadb < ./sql/schema.sql; sudo mariadb < ./sql/seed.sql;', dodanie urzytkownika z prawami odczytu poprzez konsolę MariaDB, lub sudo mariadb -e "POLECENIE MYSQL":
CREATE USER 'nazwa_urzytkownika'@'localhost' IDENTIFIED BY 'HasloUrzytkownika';
GRANT SELECT ON moja_strona.page_list TO 'nazwa_urzytkownika'@'localhost';
FLUSH PRIVILEGES; 
Następnie utworzyć plik ./cfg.php zgodnie ze schematem ./cfg.example.php, uzuplniając parametry 'user' i 'pass' wcześniej urzytymi wartościami nazwa_urzytkownia i HasloUrzytkownika.
* W przypadku problemów warto upewnić się czy procesy mariadb i httpd są uruchomione (u mnie sudo systemctl enable --now httpd i sudo systemctl enable --now mariadb).

## Testy

1. Odczyt i aktualizacja treści
   - Oczekiwany wynik:
     index.php i ?idp= otwierają glowna z HTTP 200. Zmień treści w bazie (poprzez UPDATE page_list SET page_content = 'treść strony' WHERE alias = 'glowna';): po odświeżeniu widać zmianę bez edycji plików PHP i HTML.
   - Rzeczywisty wynik:
     Wszystkie trzy warianty (index.php, index.php?idp=, index.php?idp=glowna) otwierają stronę główną z kodem 200. Treść podana przez polecenie UPDATE widoczna bez zmian w plikach lokalnych.

2. Nowa strona i menu
   - Oczekiwany wynik:
     Dodaj opublikowany rekord z nowym aliasem. Link pojawia się w menu i otwiera stronę bez zmiany kodu PHP. Aktywny link jest oznaczony.
   - Rzeczywisty wynik:
     Dodanie opublikowanego rekordu z nowym aliasem (INSERT INTO page_list (alias, page_title, page_content, status) VALUES ('test', 'Test', 'STRONA TESTOWA DO TESTOWANIA WSTAWIANIA', 1);). Podstrona pojawia się w menu i otwiera się bez zmiany kodu PHP zwracając kody 200.
     Aktywny link oznaczony aria-current="page". Po teście usunięto podstronę testową przy pomocy: DELETE FROM page_list WHERE alias='test';

3. Szkic i publikacja
   - Oczekiwany wynik:
     Rekord ze statusem 0 znika z menu, a jego bezpośredni adres zwraca 404. Po zmianie statusu na 1 jest widoczny. Próba dodania identycznego aliasu jest odrzucana przez bazę.
   - Rzeczywisty wynik:
     Zmieniono status podstrony 'Przykładowy produkt' na 0 przy pomocy polecennia (UPDATE page_list SET status = 0 WHERE alias = 'produkt';). Zgodnie z przewidywaniami podstrona
     znika z menu, a próba wejścia na stronę bezpośrednim linkiem '=produkt' kończy się błędem 404. Po przywróceniu wartości na 1, podstrona wraca na miejsce. Próba dodania istniejącego aliasu ponownie (w trakcie próby był to alias 'produkt') zwraca błąd 'Duplicate entry 'produkt' for key 'alias_key'.

4. Błędne dane w adresie:
   - Oczekiwany wynik:
     ?idp=nieznana i ?idp[]=filmy dają 404. Jako idp sprawdź też ../cfg.php oraz tekst ' OR 1=1--. Każda próba daje 404 bez ostrzeżeń PHP.
   - Rzeczywisty wynik:
     Adresy ?idp=nieznana, ../cfg.php i tekst ' OR 1=1-- zwracają 404 i wyświetlają stronę informującą o błędnym adresie, jednakże ?idp[]=filmy daje 200 i wyświetla stronę główną.

5. Awaria bazy:
   - Oczekiwany wynik:
     Ustaw tymczasowo błędny port w konfiguracji. Strona zwraca 500 bez szczegółów technicznych, a lokalny log pozwala ustalić przyczynę.
   - Rzeczywisty wynik:
     Zmieniono port na 3137 w pliku ./cfg.php. Po odświeżeniu otrzymano błąd 500 'Internal Server Error'. Log pokazuje 'Blad bazy: SQLSTATE[HY000] [2002] Connection refused, referer: http://localhost/lab6/index.php?idp=%27%20OR%201=1--'. Szybkie wyszukiwanie w internecie ujawnia, że błąd ten wynika z próby podłączenia do nieprawidłowego portu. Popriawienie portu w pliku ./cfg.php przywraca poprawne działanie strony.

6. Funkcje po migracji:
   - Oczekiwany wynik:
     Działają style, obrazy, animacje, AJAX i trzy filmy. Katalog filtruje produkty i zapisuje wybór: POST 303, potem GET 200. Wybór pozostaje po przejściu między podstronami.
   - Rzeczywisty wynik:
     J.W. Opisy filmów nadal uparcie sie nie pojawiają. Poprawki w drodze.

7. Odtworzenie środowiska:
   - Oczekiwany wynik:
     Utwórz pustą bazę testową. Zaimportuj schemat i dane, uzupełnij lokalną konfigurację. Projekt uruchamia się zgodnie z README, także z polskimi znakami.
   - Rzeczywisty wynik:
     W kopii plików seed.sql i schema.sql zamieniono nazwę bazy z moja_strona na ms_test. Istnieje opcja podmiany tego parametru bez zmiany oryginalnych plików z poziomu poleceń w trakcie sudo mardiadb < plik.sql, ale uznano, że tak będzie prościej i szybciej dla potrzeb tego testu. W przypadku kiedy baza miała by być regularnie odbudowywana w różnych wersjach, warto by rozważyć wpisanie nazwy w postaci zmiennej, zamiast sztywnego parametru.
     Po utworzeniu testowej bazy, nadano urzytkownikowi u_moja_strona prawa odczytu w nowej bazie, a w pliku ./cfg.php zmieniono parametr 'db' => 'ms_test' i pomyślnie zweryfikowano działanie strony. 
     Po zakońeniu próby usunięto testową bazę (DROP DATABASE ms_test;), przywrócono 'db' => 'moja_strona' w ./cfg.php i dla pewności wyczyszczono nieaktualne pozwolenia. 
