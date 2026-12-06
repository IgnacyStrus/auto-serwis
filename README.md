Auto Serwis

Autorzy: Stefaniuk Gabriel, Ignacy Strus

System do rezerwacji wizyt w warsztacie samochodowym przez przeglądarkę. Klient wybiera usługę, mechanika, dzień i wolną godzinę. W aplikacji są trzy role: klient, mechanik (pracownik) oraz administrator.

Czego użyliśmy
- PHP 8+, MySQL 8+
- HTML, CSS, JavaScript
- Git i GitHub
- XAMPP, phpMyAdmin

## Konta testowe

Wszystkie konta z pliku `database.sql` mają to samo hasło: `Test1234!`

| Rola | E-mail | Hasło | Co można zobaczyć |
|---|---|---|---|
| Administrator | `admin@autoservis.pl` | `Test1234!` | panel admina: kategorie, usługi, pracownicy, kalendarz, rezerwacje, klienci |
| Pracownik | `jan.kowalski@autoservis.pl` | `Test1234!` | własne rezerwacje, potwierdzanie i realizacja |
| Pracownik | `piotr.wozniak@autoservis.pl` | `Test1234!` | j.w. |
| Pracownik | `tomasz.zielinski@autoservis.pl` | `Test1234!` | j.w. |
| Klient | `marta.wisniewska@email.pl` | `Test1234!` | rezerwacja wizyt, historia, profil |
| Klient | `adam.dabrowski@email.pl` | `Test1234!` | j.w. |
| Klient | `karolina.maj@email.pl` | `Test1234!` | j.w. |
| Klient | `michal.krawczyk@email.pl` | `Test1234!` | j.w. |

Konta testowe służą tylko do oceny projektu. Dane połączenia z bazą (plik `includes/db.php`) na serwerze produkcyjnym są inne niż w repozytorium i nie są tu publikowane.

## Baza danych

- Lokalnie (XAMPP): baza `auto_serwis`, użytkownik `root`, hasło puste.
- Skrypt `database/database.sql` tworzy bazę, tabele, widok, wyzwalacz, procedurę i dane przykładowe.

Struktura plików

```text
README.md
index.php                  strona główna
logowanie.php              logowanie
wylogowanie.php            wylogowanie
rejestracja.php            rejestracja klienta
zapomniane_haslo.php       reset hasła (wysyłka linku)
reset_hasla.php            ustawienie nowego hasła z tokenu
profil.php                 dane konta i zmiana hasła
uslugi.php                 usługi + filtry (kategoria, wolne terminy w danym dniu)
rezerwacja.php             wybór mechanika, daty i godziny, zapis wizyty
klient/
  index.php                historia wizyt klienta i anulowanie
pracownik/
  index.php                wizyty przypisane do mechanika i zmiana statusu
admin/
  index.php                panel admina
  kategorie.php            kategorie usług
  kategoria_edycja.php
  uslugi.php               usługi
  usluga_form.php
  pracownicy.php           lista pracowników i dodawanie
  pracownik_edycja.php     edycja pracownika i przypisane usługi
  kalendarz.php            grafik, przerwy i dni wolne mechaników
  rezerwacje.php           wszystkie rezerwacje, filtry i zmiana statusu
  klienci.php              klienci i blokowanie kont
includes/
  db.php                   połączenie z bazą (PDO)
  auth.php                 sesje, logowanie, sprawdzanie ról
  csrf.php                 tokeny CSRF
  limit_logowan.php        limit prób logowania
  mail.php                 obsługa maili (lokalnie wpada do logs/mail.log)
  naglowek.php             górne menu
  admin_naglowek.php       menu w panelu admina
  stopka.php               stopka
database/
  database.sql             tabele, widok, procedura, trigger i dane testowe
  Diagram ERD.png          diagram ERD
css/
  style.css
js/
  app.js
images/
