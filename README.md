# Auto Serwis

## Autorzy

Stefaniuk Gabriel
Ignacy Strus

## Opis projektu

Auto Serwis to internetowy system rezerwacji wizyt w warsztacie samochodowym. Klient wybiera usługę, mechanika, datę oraz wolną godzinę wizyty. System obejmuje role klienta, pracownika oraz administratora.

Adres opublikowanej wersji: UZUPEŁNIĆ PO PUBLIKACJI

## Technologie

- PHP 8+
- MySQL 8+
- HTML5, CSS3, JavaScript
- Git i GitHub
- XAMPP, phpMyAdmin

## Architektura aplikacji

Aplikacja jest podzielona na część widoczną dla użytkownika (front end: strony PHP z HTML, CSS i JavaScript) oraz część serwerową (back end: logika w PHP i baza MySQL).

```text
README.md
index.php                  strona główna
logowanie.php              logowanie
wylogowanie.php            wylogowanie
rejestracja.php            rejestracja klienta
zapomniane_haslo.php       prośba o reset hasła
reset_hasla.php            ustawienie nowego hasła z tokenu
profil.php                 edycja danych i zmiana hasła
uslugi.php                 lista usług z filtrami (kategoria, dostępność w dniu)
rezerwacja.php             wybór mechanika, daty i godziny, złożenie rezerwacji
klient/
  index.php                panel klienta: historia i anulowanie rezerwacji
pracownik/
  index.php                panel pracownika: własne rezerwacje i zmiana statusu
admin/
  index.php                panel administratora
  kategorie.php            zarządzanie kategoriami
  kategoria_edycja.php
  uslugi.php               zarządzanie usługami
  usluga_form.php
  pracownicy.php           lista i dodawanie pracowników
  pracownik_edycja.php     edycja pracownika i przypisanie usług
  kalendarz.php            godziny pracy, przerwy i dni wolne mechaników
  rezerwacje.php           rezerwacje: filtry i zmiana statusu
  klienci.php              lista klientów, blokowanie kont
includes/
  db.php                   połączenie z bazą (PDO)
  auth.php                 sesje, logowanie, kontrola ról
  csrf.php                 tokeny CSRF
  limit_logowan.php        limit prób logowania
  mail.php                 wysyłka maili (lokalnie zapis do logs/mail.log)
  naglowek.php             wspólny nagłówek
  admin_naglowek.php       nagłówek i menu panelu administratora
  stopka.php               wspólna stopka
database/
  database.sql             skrypt tworzący bazę, tabele i dane przykładowe
  Diagram ERD.png          diagram bazy danych
css/
  style.css
js/
  app.js
images/
```

## Instrukcja uruchomienia

1. Zainstaluj program XAMPP.
2. Uruchom w XAMPP usługi Apache i MySQL.
3. Skopiuj projekt do folderu:

```text
C:\xampp\htdocs\auto-serwis
```

4. Otwórz phpMyAdmin pod adresem:

```text
http://localhost/phpmyadmin/
```

5. Zaimportuj plik (zakładka Import):

```text
database/database.sql
```

6. Otwórz projekt w przeglądarce pod adresem:

```text
http://localhost/auto-serwis/
```

Skrypt `database.sql` można importować wielokrotnie, bo na początku usuwa istniejące tabele, widok i procedurę. Przywraca w ten sposób dane przykładowe.

Reset hasła działa lokalnie bez serwera pocztowego: link z tokenem zapisuje się w pliku `logs/mail.log`.

## Konta testowe

Wszystkie konta z pliku `database.sql` mają hasło `Test1234!`.

- Administrator: `admin@autoservis.pl`
- Pracownicy (mechanicy): `jan.kowalski@autoservis.pl`, `piotr.wozniak@autoservis.pl`, `tomasz.zielinski@autoservis.pl`
- Klienci: `marta.wisniewska@email.pl`, `adam.dabrowski@email.pl`, `karolina.maj@email.pl`, `michal.krawczyk@email.pl`

## Funkcje

Klient:
- rejestracja i logowanie, reset hasła przez link z tokenem (ważny godzinę, jednorazowy)
- przeglądanie usług z filtrowaniem po kategorii i dostępności w wybranym dniu
- rezerwacja wizyty: wybór mechanika, daty z kalendarza i wolnej godziny (uwzględnia godziny pracy, przerwy, dni wolne i zajęte terminy)
- brak możliwości rezerwacji bez zalogowania
- edycja własnych danych i zmiana hasła, historia rezerwacji, anulowanie własnych wizyt

Pracownik:
- widzi tylko własne rezerwacje, może je potwierdzać i oznaczać jako zrealizowane

Administrator:
- zarządza kategoriami, usługami, pracownikami (dodawanie, edycja, przypisanie usług, wyłączanie kont), kalendarzem mechaników, rezerwacjami (filtry i zmiana statusu) oraz klientami (blokowanie kont)

## Elementy bazy danych

- Widok `widok_rezerwacje`: rezerwacje połączone z klientem, mechanikiem, usługą i kategorią.
- Wyzwalacz `trg_rezerwacje_zmiana_statusu`: zapisuje każdą zmianę statusu rezerwacji w tabeli `historia_statusow_rezerwacji`.
- Procedura `sp_zloz_rezerwacje` z transakcją: sprawdza dostępność mechanika i zapisuje rezerwację razem z wpisem w historii albo wycofuje całość.
- Transakcje także przy dodawaniu pracownika, edycji pracownika i zmianie hasła przez token.
- Klucze obce, ograniczenia CHECK i indeksy.

## Zabezpieczenia

- Zapytania przygotowane (PDO), ochrona przed XSS (funkcja `e()`), tokeny CSRF we wszystkich formularzach.
- Hasła zapisane przez `password_hash()`, sesje z regeneracją identyfikatora i limitem nieaktywności.
- Limit prób logowania (5 błędnych prób, blokada na 10 minut).
- Kontrola ról po stronie serwera: wejście na cudzy panel przez adres URL kończy się komunikatem "Brak dostępu".