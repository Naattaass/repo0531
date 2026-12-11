Autor: Dariusz Tylza
Data: 3.12.2026
Projekt: demo-sklep
Wersja: v1.6
Środowisko: LAMP - http://localhost/lab6/ - Linux (CachyOS), Apache, MariaDB, PHP, composer (Manager zależności dla PHP)
Przeglądarka: Mozilla LibreWolf 153.0.3-1
Wersja jQuery: 4.0.0.

## Stan wyjściowy

Stan z lab6 (http://localhost/lab6/).
Wszystkie podstrony (a w zasadzie ich kod html) zawarte są w bazie danych moja_strona, w tabeli page_list. Baza posiada użytkownika 'u_moja_strona' z pwami odczytu rekordów. Konfiguracja strony zawarta jest w pliku cfg.php (plik dopisany do .gitignore, w repo tylko szblon.)

## Uruchamianie środowiska

W pierwszej kolejności wykonano back-up stanu bazy danych moja_strona (sudo mariadb-dump -u root -p moja_strona > moja_strona_backup.sql).
Dodano użytkownika 'admin_ms' i nadano mu prawa odczytu, wstawiania, aktualizowania i usówania na tabeli page_list:
'CREATE USER IF NOT EXISTS 'admin_ms'@'localhost' IDENTIFIED BY 'BardzoSilneHasloAdministratora';''
'GRANT SELECT, INSERT, UPDATE, DELETE ON moja_strona.page_list TO 'admin_ms'@'localhost';'
'FLUSH PRIVILEGES;'
Wygenerowano skrót/hash hasła przez 'php -r "echo password_hash('BardzoSilneHasloAdministratora', PASSWORD_DEFAULT), PHP_EOL;"', a wygenerowany hash wpisano do pliku cfg_admin.php.
Ostatni etapem przygotowawczym jest uruchomienie polecenia 'composer require ezyang/htmlpurifier' z poziomu katalogu /lab7.

\*W dokumencie nie podano prawdziwego hasła.

## Testy

1. Dostęp do panelu
   - Oczekiwany wynik:
     Bez logowania widać formularz, a nie listę ani edytor. Bezpośredni POST dodania, edycji i usunięcia daje 403; baza pozostaje bez zmian.
   - Rzeczywisty wynik:
     Dokonano 2 prób zmiany treści strony.
     * Próba 1. W oknie prywatnym przeglądarki (aby mieć pewność, że nie ma pozostałości po logowaniu) dokonano próby otworzenia podstrony '/admin/admin.php?akcja=edytuj&id=1'. Strona wyświetla jedynie panel logowania.
     * Próba 2. Dokonano próby POST bez sesji poprzez 'curl -i -X POST http://localhost/lab7/admin/admin.php \ -d "akcja=zapisz_edytuj" -d "id=1" -d "tytul=Test" -d "tresc=<p>x</p>" -d "status=1"'. Terminal zwraca '403 Forbidden' 'Dostęp zabroniony'. 
     Żadna z powyższych prób nie wprowadziła zauważalnych zmian na stronie i w bazie (SELECT COUNT(*) FROM page_list).

2. Logowanie i sesja
   - Oczekiwany wynik:
     Błędne hasło ponownie pokazuje formularz i nie ustawia flagi. Poprawne logowanie zmienia id sesji i otwiera panel. Po wylogowaniu zapis jest zablokowany, a wcześniejszy wybór w katalogu pozostaje.
   - Rzeczywisty wynik:
     Dokonano próby zalogowania błędnym hasłem, następnie ręcznie przejść na 'admin.php?akcja=edytuj&id=1' - nieskutecznie. Błędne hasło wyświetla komunikat o nieprawidłowych danych uwierzytelniania, ręczne przejście na podstronę wyświetla ponownie panel logowania.Konsola pokazuje błąd 200 przy próbie logowania poprawnym loginem z błędnym hasłem i błędnym loginem z poprawnym hasłem.
     W trakcie poprawnego logowania konsola zwraca 304 dla post i 200 dla GET.
     Zalogowano na konto administratora, dokonano zmian w sesji w lab4.php, następnie wylogowano użytkownika i dokonano weryfikacji, czy zmiany zosatałty zachowane (zostały). Dokonano ponownej próby bezpośredniego przejścia do panelu edycji - nieskutecznie.

3. Dodanie i publikacja
   - Oczekiwany wynik:
     Dodaj szkic, potem go opublikuj. Zmieniają się menu i dostępność adresu publicznego. Powtórzony alias daje 409 bez utworzenia rekordu.
   - Rzeczywisty wynik:
     Dodano szkic o aliasie 'test', następnie go opublikowano. Strona zaktualizowała się natychmiastowo, 'Test' została dodana do menu. Próba dodania kolejnej podstrony o aliasie 'test' zwraca błąd 409 i komunikat. 
     Próba przejścia na podstronę przed publikacją zwraca 404.

4. Edycja i odświeżanie
   - Oczekiwany wynik:
     Zmień tytuł i treść. Id i alias pozostają te same. Widać POST 303, potem GET 200; odświeżenie nie ponawia operacji. Zapis niezmienionych pól też kończy się sukcesem.
   - Rzeczywisty wynik:
     Pomyślna zmiana tytułu i treści (POST 303), widoczna po odśieżeniu strony. Zapis bez dokonywania zmiany zwraca ten sam kod.

5. Usuwanie i strona główna
   - Oczekiwany wynik:
     GET i anulowanie nie usuwają. Potwierdzony POST usuwa tylko wskazany rekord. Usunięcie lub wyłączenie glowna daje 409. Inne strony działają.
   - Rzeczywisty wynik:
     Anulowanie operacji usuwania strony nie usuwa strony. Potwierdzenie operasji usuwania - usuwa ją i tylko ją (pozostałe zostają na miejscu). 
     Pole opcji ukrycia podstrony dla strony głównej jest zablokowane. Próba jej usunięcia zwraca 409 i komunikat.

6. Walidacja i token CSRF
   - Oczekiwany wynik:
     Sprawdź pusty tytuł, id równe 0, tablicę zamiast id i niepoprawny alias: 400 Nieistniejące dodatnie id: 404. Brak lub zmiana tokenu: 403. Dane nie zmieniają się.
   - Rzeczywisty wynik:
     Każda (możliwa) próba zwraca 403. Pole 'id' jest pluczem z opcją auto-increment, więc nie ma możliwości nadania mu ręcznie wartości. Baza pozostaje bez zmian.

7. Treść HTML i stare funkcje
   - Oczekiwany wynik:
     Próba wstawienia skryptu, zdarzenia onclick i zamknięcia textarea nie uruchamia kodu w panelu ani sklepie. Zachowane są polskie znaki, trzy filmy, AJAX i katalog z sesją.
   - Rzeczywisty wynik:
     Próba wstawienia powyższego skutkuje automatycznym usunięciem elementów z kodu. Na stronie nie pojawiają się wcale. Polskie znaki działają.

8. Awaria połączenia panelu
   - Oczekiwany wynik:
     Błędny port w cfg_admin.php daje 500 bez szczegółów technicznych. Publiczny odczyt przez cfg.php nadal działa. Przywróć port po próbie.
   - Rzeczywisty wynik:
     Zasymulowano awarię przez zmianę portu z 3306 na 3307. Panel zwraca 500:Internal server error, reszta strony nadal działa normalnie. Logi wskazują na ogólny błąd serwera (Couldn't start i tym podobne).
