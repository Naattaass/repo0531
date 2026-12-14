-- Lab 9: konta MySQL dla odrębnej kopii bazy moja_strona_lab9.
-- Wykonaj jako root PO schema.sql, seed.sql i 08_admin.sql.
-- Hasła zastąp własnymi i wpisz te same do lokalnych plików cfg*.php
-- (pliki cfg*.php nie trafiają do Gita, w repo są tylko *.example.php).

-- odczyt podstron dla części publicznej (cfg.php)
CREATE USER IF NOT EXISTS 'u_moja_strona'@'localhost' IDENTIFIED BY 'ZMIEN_HASLO_ODCZYT';
GRANT SELECT ON moja_strona_lab9.page_list TO 'u_moja_strona'@'localhost';

-- zapis podstron dla panelu CMS (admin/cfg_admin.php)
CREATE USER IF NOT EXISTS 'admin_ms'@'localhost' IDENTIFIED BY 'ZMIEN_HASLO_PANEL';
GRANT SELECT, INSERT, UPDATE, DELETE ON moja_strona_lab9.page_list TO 'admin_ms'@'localhost';

-- konto administratora i reset hasła (cfg_auth.php) — nadane w 08_admin.sql:
-- GRANT SELECT, UPDATE ON moja_strona_lab9.admin_accounts TO 'autho_ms'@'localhost';

FLUSH PRIVILEGES;
