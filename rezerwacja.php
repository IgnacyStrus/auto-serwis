<?php
require_once 'includes/auth.php';
require_once 'includes/csrf.php';
wymagaj_roli('klient');

$pdo = polacz_z_baza();

$zrodlo = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$pobierz = fn(string $klucz): string => is_string($zrodlo[$klucz] ?? null) ? $zrodlo[$klucz] : '';

$id_uslugi = (int) $pobierz('usluga');
$id_pracownika = (int) $pobierz('mechanik');
$godzina = $pobierz('godzina');

$data = '';
$wejscie = $pobierz('data');
$d = DateTime::createFromFormat('Y-m-d', $wejscie);
if ($d && $d->format('Y-m-d') === $wejscie && $wejscie >= date('Y-m-d')) {
    $data = $wejscie;
}

$stmt = $pdo->prepare(
    'SELECT id_uslugi, nazwa, czas_trwania_minuty, cena FROM uslugi WHERE id_uslugi = ? AND aktywna = 1'
);
$stmt->execute([$id_uslugi]);
$usluga = $stmt->fetch();

if (!$usluga) {
    http_response_code(404);
    $tytul = 'Rezerwacja';
    require 'includes/naglowek.php';
    echo '<h1>Nie znaleziono usługi</h1><p><a href="uslugi.php">Wróć do listy usług</a></p>';
    require 'includes/stopka.php';
    exit;
}

$stmt = $pdo->prepare(
    'SELECT p.id_pracownika, CONCAT(u.imie, " ", u.nazwisko) AS nazwa
     FROM uslugi_pracownikow up
     JOIN pracownicy p ON p.id_pracownika = up.id_pracownika AND p.aktywny = 1
     JOIN uzytkownicy u ON u.id_uzytkownika = p.id_uzytkownika AND u.aktywny = 1
     WHERE up.id_uslugi = ?
     ORDER BY u.nazwisko'
);
$stmt->execute([$id_uslugi]);
$mechanicy = $stmt->fetchAll();

if (!in_array($id_pracownika, array_map('intval', array_column($mechanicy, 'id_pracownika')), true)) {
    $id_pracownika = 0;
}

$komunikat = '';
$sukces = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_sprawdz()) {
        $komunikat = 'Nieprawidłowy token formularza. Odśwież stronę i spróbuj ponownie.';
    } elseif ($data === '' || $id_pracownika === 0 || !preg_match('/^\d{2}:\d{2}$/', $godzina)) {
        $komunikat = 'Wybierz mechanika, datę i godzinę.';
    } else {
        $komentarz = mb_substr(trim($pobierz('komentarz')), 0, 500);
        try {
            $stmt = $pdo->prepare('CALL sp_zloz_rezerwacje(?, ?, ?, ?, ?, ?, @id, @msg)');
            $stmt->execute([
                $_SESSION['id_uzytkownika'],
                $id_pracownika,
                $id_uslugi,
                $data,
                $godzina . ':00',
                $komentarz,
            ]);
            $stmt->closeCursor();
            $wynik = $pdo->query('SELECT @id AS id, @msg AS msg')->fetch();
            $komunikat = (string) $wynik['msg'];
            $sukces = $komunikat === 'OK';
            if ($sukces) {
                $komunikat = 'Rezerwacja została złożona i czeka na potwierdzenie.';
            }
        } catch (PDOException $e) {
            loguj_blad('Rezerwacja: ' . $e->getMessage());
            $komunikat = 'Nie udało się zapisać rezerwacji. Spróbuj ponownie później.';
        }
    }
}

function na_minuty(string $czas): int
{
    [$g, $m] = explode(':', $czas);
    return (int) $g * 60 + (int) $m;
}

$wolne = [];
if ($data !== '' && $id_pracownika > 0) {
    $dni = ['poniedzialek', 'wtorek', 'sroda', 'czwartek', 'piatek', 'sobota', 'niedziela'];
    $dzien = $dni[(int) $d->format('N') - 1];
    $czas = (int) $usluga['czas_trwania_minuty'];

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM dni_wolne_pracownikow WHERE id_pracownika = ? AND ? BETWEEN data_od AND data_do');
    $stmt->execute([$id_pracownika, $data]);
    $ma_wolne = (int) $stmt->fetchColumn() > 0;

    if (!$ma_wolne) {
        $stmt = $pdo->prepare('SELECT godzina_rozpoczecia, godzina_zakonczenia FROM dostepnosc_pracownikow WHERE id_pracownika = ? AND dzien_tygodnia = ?');
        $stmt->execute([$id_pracownika, $dzien]);
        $praca = $stmt->fetchAll();

        $stmt = $pdo->prepare('SELECT godzina_rozpoczecia, godzina_zakonczenia FROM przerwy_pracownikow WHERE id_pracownika = ? AND dzien_tygodnia = ?');
        $stmt->execute([$id_pracownika, $dzien]);
        $przerwy = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT godzina_rozpoczecia, godzina_zakonczenia FROM rezerwacje WHERE id_pracownika = ? AND data_rezerwacji = ? AND status <> 'anulowana'");
        $stmt->execute([$id_pracownika, $data]);
        $zajete = $stmt->fetchAll();

        $zajete_przedzialy = array_merge($przerwy, $zajete);
        $teraz = $data === date('Y-m-d') ? (int) date('G') * 60 + (int) date('i') : -1;

        foreach ($praca as $p) {
            $od = na_minuty($p['godzina_rozpoczecia']);
            $do = na_minuty($p['godzina_zakonczenia']);
            for ($start = $od; $start + $czas <= $do; $start += 30) {
                $koniec = $start + $czas;
                if ($start <= $teraz) {
                    continue;
                }
                $kolizja = false;
                foreach ($zajete_przedzialy as $z) {
                    if (na_minuty($z['godzina_rozpoczecia']) < $koniec && na_minuty($z['godzina_zakonczenia']) > $start) {
                        $kolizja = true;
                        break;
                    }
                }
                if (!$kolizja) {
                    $wolne[] = sprintf('%02d:%02d', intdiv($start, 60), $start % 60);
                }
            }
        }
    }
}

$tytul = 'Rezerwacja';
require 'includes/naglowek.php';
?>
    <h1>Rezerwacja: <?= e($usluga['nazwa']) ?></h1>
    <p><?= (int) $usluga['czas_trwania_minuty'] ?> min, <?= e(number_format((float) $usluga['cena'], 2, ',', ' ')) ?> zł</p>

    <?php if ($komunikat !== ''): ?>
        <div class="<?= $sukces ? 'sukces' : 'blad' ?>"><?= e($komunikat) ?></div>
    <?php endif; ?>

    <?php if ($sukces): ?>
        <p><a href="klient/index.php">Przejdź do panelu klienta</a> | <a href="uslugi.php">Wróć do usług</a></p>
    <?php else: ?>
        <form method="get" action="rezerwacja.php">
            <input type="hidden" name="usluga" value="<?= (int) $id_uslugi ?>">
            <label>Mechanik
                <select name="mechanik">
                    <option value="0">Wybierz</option>
                    <?php foreach ($mechanicy as $m): ?>
                        <option value="<?= (int) $m['id_pracownika'] ?>" <?= $id_pracownika === (int) $m['id_pracownika'] ? 'selected' : '' ?>>
                            <?= e($m['nazwa']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Data
                <input type="date" name="data" min="<?= e(date('Y-m-d')) ?>" value="<?= e($data) ?>">
            </label>
            <button type="submit">Pokaż wolne godziny</button>
        </form>

        <?php if ($data !== '' && $id_pracownika > 0): ?>
            <?php if (!$wolne): ?>
                <p>Brak wolnych godzin w tym dniu u wybranego mechanika. Wybierz inny dzień lub mechanika.</p>
            <?php else: ?>
                <form method="post" action="rezerwacja.php">
                    <?= csrf_pole() ?>
                    <input type="hidden" name="usluga" value="<?= (int) $id_uslugi ?>">
                    <input type="hidden" name="mechanik" value="<?= (int) $id_pracownika ?>">
                    <input type="hidden" name="data" value="<?= e($data) ?>">
                    <label>Godzina
                        <select name="godzina">
                            <?php foreach ($wolne as $g): ?>
                                <option value="<?= e($g) ?>"><?= e($g) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Komentarz (opcjonalnie)
                        <textarea name="komentarz" rows="3" maxlength="500"></textarea>
                    </label>
                    <button type="submit">Zarezerwuj</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
<?php require 'includes/stopka.php'; ?>