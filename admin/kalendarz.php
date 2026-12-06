<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
wymagaj_roli('administrator');

$pdo = polacz_z_baza();

$dni = [
    'poniedzialek' => 'Poniedziałek',
    'wtorek' => 'Wtorek',
    'sroda' => 'Środa',
    'czwartek' => 'Czwartek',
    'piatek' => 'Piątek',
    'sobota' => 'Sobota',
    'niedziela' => 'Niedziela',
];
$kolejnosc_dni = "FIELD(dzien_tygodnia, 'poniedzialek','wtorek','sroda','czwartek','piatek','sobota','niedziela')";

function poprawna_godzina(string $g): bool
{
    return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $g) === 1;
}

function poprawna_data(string $d): bool
{
    $o = DateTime::createFromFormat('Y-m-d', $d);
    return $o !== false && $o->format('Y-m-d') === $d;
}

$zrodlo = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$id = filter_var($zrodlo['id'] ?? '', FILTER_VALIDATE_INT);

$pracownik = null;
if ($id) {
    $stmt = $pdo->prepare(
        'SELECT p.id_pracownika, CONCAT(u.imie, " ", u.nazwisko) AS nazwa
         FROM pracownicy p
         JOIN uzytkownicy u ON u.id_uzytkownika = p.id_uzytkownika
         WHERE p.id_pracownika = ?'
    );
    $stmt->execute([$id]);
    $pracownik = $stmt->fetch() ?: null;
}

$bledy = [];
$komunikat = $_SESSION['komunikat'] ?? '';
unset($_SESSION['komunikat']);

if ($pracownik && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $akcja = is_string($_POST['akcja'] ?? null) ? $_POST['akcja'] : '';
    $pole = fn(string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    $rekord = filter_var($_POST['rekord'] ?? '', FILTER_VALIDATE_INT);

    if (!csrf_sprawdz()) {
        $bledy[] = 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.';
    } else {
        try {
            if ($akcja === 'dodaj_dostepnosc' || $akcja === 'dodaj_przerwe') {
                $dzien = $pole('dzien');
                $od = $pole('od');
                $do = $pole('do');
                $opis = mb_substr($pole('opis'), 0, 255);

                if (!isset($dni[$dzien])) {
                    $bledy[] = 'Wybierz dzień tygodnia.';
                }
                if (!poprawna_godzina($od) || !poprawna_godzina($do)) {
                    $bledy[] = 'Podaj poprawne godziny.';
                } elseif ($od >= $do) {
                    $bledy[] = 'Godzina rozpoczęcia musi być wcześniejsza niż zakończenia.';
                }

                if (!$bledy && $akcja === 'dodaj_dostepnosc') {
                    $stmt = $pdo->prepare(
                        'SELECT COUNT(*) FROM dostepnosc_pracownikow
                         WHERE id_pracownika = ? AND dzien_tygodnia = ?
                           AND godzina_rozpoczecia < ? AND godzina_zakonczenia > ?'
                    );
                    $stmt->execute([$pracownik['id_pracownika'], $dzien, $do . ':00', $od . ':00']);
                    if ((int) $stmt->fetchColumn() > 0) {
                        $bledy[] = 'Ten przedział nakłada się na już istniejące godziny pracy.';
                    }
                }

                if (!$bledy) {
                    if ($akcja === 'dodaj_dostepnosc') {
                        $pdo->prepare(
                            'INSERT INTO dostepnosc_pracownikow (id_pracownika, dzien_tygodnia, godzina_rozpoczecia, godzina_zakonczenia)
                             VALUES (?, ?, ?, ?)'
                        )->execute([$pracownik['id_pracownika'], $dzien, $od . ':00', $do . ':00']);
                        $_SESSION['komunikat'] = 'Dodano godziny pracy.';
                    } else {
                        $pdo->prepare(
                            'INSERT INTO przerwy_pracownikow (id_pracownika, dzien_tygodnia, godzina_rozpoczecia, godzina_zakonczenia, opis)
                             VALUES (?, ?, ?, ?, ?)'
                        )->execute([$pracownik['id_pracownika'], $dzien, $od . ':00', $do . ':00', $opis]);
                        $_SESSION['komunikat'] = 'Dodano przerwę.';
                    }
                }
            } elseif ($akcja === 'dodaj_wolne') {
                $od = $pole('data_od');
                $do = $pole('data_do');
                $powod = mb_substr($pole('powod'), 0, 255);

                if (!poprawna_data($od) || !poprawna_data($do)) {
                    $bledy[] = 'Podaj poprawne daty.';
                } elseif ($od > $do) {
                    $bledy[] = 'Data początkowa nie może być późniejsza niż końcowa.';
                }

                if (!$bledy) {
                    $pdo->prepare(
                        'INSERT INTO dni_wolne_pracownikow (id_pracownika, data_od, data_do, powod) VALUES (?, ?, ?, ?)'
                    )->execute([$pracownik['id_pracownika'], $od, $do, $powod]);
                    $_SESSION['komunikat'] = 'Dodano dni wolne.';
                }
            } elseif ($rekord && $akcja === 'usun_dostepnosc') {
                $pdo->prepare('DELETE FROM dostepnosc_pracownikow WHERE id_dostepnosci = ? AND id_pracownika = ?')
                    ->execute([$rekord, $pracownik['id_pracownika']]);
                $_SESSION['komunikat'] = 'Usunięto godziny pracy.';
            } elseif ($rekord && $akcja === 'usun_przerwe') {
                $pdo->prepare('DELETE FROM przerwy_pracownikow WHERE id_przerwy = ? AND id_pracownika = ?')
                    ->execute([$rekord, $pracownik['id_pracownika']]);
                $_SESSION['komunikat'] = 'Usunięto przerwę.';
            } elseif ($rekord && $akcja === 'usun_wolne') {
                $pdo->prepare('DELETE FROM dni_wolne_pracownikow WHERE id_dnia_wolnego = ? AND id_pracownika = ?')
                    ->execute([$rekord, $pracownik['id_pracownika']]);
                $_SESSION['komunikat'] = 'Usunięto dni wolne.';
            } else {
                $bledy[] = 'Nieznana akcja.';
            }

            if (!$bledy) {
                header('Location: ' . BAZA_URL . '/admin/kalendarz.php?id=' . (int) $pracownik['id_pracownika']);
                exit;
            }
        } catch (PDOException $e) {
            loguj_blad('Kalendarz pracownika: ' . $e->getMessage());
            $bledy[] = $e->getCode() === '23000'
                ? 'Taki wpis już istnieje.'
                : 'Nie udało się zapisać zmian. Spróbuj ponownie później.';
        }
    }
}

$tytul = 'Kalendarz';
require_once __DIR__ . '/../includes/admin_naglowek.php';

if (!$pracownik):
    $lista = $pdo->query(
        'SELECT p.id_pracownika, u.imie, u.nazwisko, p.aktywny
         FROM pracownicy p
         JOIN uzytkownicy u ON u.id_uzytkownika = p.id_uzytkownika
         ORDER BY u.nazwisko, u.imie'
    )->fetchAll();
?>
<h1>Kalendarz pracowników</h1>
<p>Wybierz mechanika, którego kalendarz chcesz edytować.</p>
<table>
    <thead><tr><th>Mechanik</th><th>Aktywny</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($lista as $p): ?>
        <tr>
            <td><?= e($p['imie'] . ' ' . $p['nazwisko']) ?></td>
            <td><?= $p['aktywny'] ? 'Tak' : 'Nie' ?></td>
            <td><a href="kalendarz.php?id=<?= (int) $p['id_pracownika'] ?>">Otwórz kalendarz</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php
else:
    $idp = (int) $pracownik['id_pracownika'];

    $stmt = $pdo->prepare("SELECT * FROM dostepnosc_pracownikow WHERE id_pracownika = ? ORDER BY $kolejnosc_dni, godzina_rozpoczecia");
    $stmt->execute([$idp]);
    $dostepnosc = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT * FROM przerwy_pracownikow WHERE id_pracownika = ? ORDER BY $kolejnosc_dni, godzina_rozpoczecia");
    $stmt->execute([$idp]);
    $przerwy = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM dni_wolne_pracownikow WHERE id_pracownika = ? ORDER BY data_od DESC');
    $stmt->execute([$idp]);
    $wolne = $stmt->fetchAll();

    $formularz_dnia = function (string $akcja, bool $z_opisem) use ($dni, $idp) {
        ?>
        <form method="post" action="kalendarz.php?id=<?= $idp ?>" class="formularz">
            <?= csrf_pole() ?>
            <input type="hidden" name="id" value="<?= $idp ?>">
            <input type="hidden" name="akcja" value="<?= e($akcja) ?>">
            <label>Dzień tygodnia
                <select name="dzien" required>
                    <?php foreach ($dni as $k => $n): ?>
                        <option value="<?= e($k) ?>"><?= e($n) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Od <input type="time" name="od" required></label>
            <label>Do <input type="time" name="do" required></label>
            <?php if ($z_opisem): ?>
                <label>Opis (opcjonalnie) <input type="text" name="opis" maxlength="255"></label>
            <?php endif; ?>
            <button type="submit">Dodaj</button>
        </form>
        <?php
    };

    $przycisk_usun = function (string $akcja, int $rekord) use ($idp) {
        ?>
        <form method="post" action="kalendarz.php?id=<?= $idp ?>">
            <?= csrf_pole() ?>
            <input type="hidden" name="id" value="<?= $idp ?>">
            <input type="hidden" name="akcja" value="<?= e($akcja) ?>">
            <input type="hidden" name="rekord" value="<?= $rekord ?>">
            <button type="submit" class="przycisk-usun">Usuń</button>
        </form>
        <?php
    };
?>
<h1>Kalendarz: <?= e($pracownik['nazwa']) ?></h1>
<p><a href="kalendarz.php">Wróć do listy mechaników</a></p>

<?php if ($komunikat !== ''): ?>
    <div class="sukces"><?= e($komunikat) ?></div>
<?php endif; ?>
<?php foreach ($bledy as $blad): ?>
    <div class="blad"><?= e($blad) ?></div>
<?php endforeach; ?>

<h2>Godziny pracy</h2>
<?php if (!$dostepnosc): ?>
    <p>Brak godzin pracy. Bez nich klienci nie zarezerwują wizyty u tego mechanika.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Dzień</th><th>Od</th><th>Do</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($dostepnosc as $r): ?>
            <tr>
                <td><?= e($dni[$r['dzien_tygodnia']] ?? $r['dzien_tygodnia']) ?></td>
                <td><?= e(substr($r['godzina_rozpoczecia'], 0, 5)) ?></td>
                <td><?= e(substr($r['godzina_zakonczenia'], 0, 5)) ?></td>
                <td><?php $przycisk_usun('usun_dostepnosc', (int) $r['id_dostepnosci']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php $formularz_dnia('dodaj_dostepnosc', false); ?>

<h2>Przerwy</h2>
<?php if (!$przerwy): ?>
    <p>Brak przerw.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Dzień</th><th>Od</th><th>Do</th><th>Opis</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($przerwy as $r): ?>
            <tr>
                <td><?= e($dni[$r['dzien_tygodnia']] ?? $r['dzien_tygodnia']) ?></td>
                <td><?= e(substr($r['godzina_rozpoczecia'], 0, 5)) ?></td>
                <td><?= e(substr($r['godzina_zakonczenia'], 0, 5)) ?></td>
                <td><?= e($r['opis']) ?></td>
                <td><?php $przycisk_usun('usun_przerwe', (int) $r['id_przerwy']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php $formularz_dnia('dodaj_przerwe', true); ?>

<h2>Dni wolne</h2>
<?php if (!$wolne): ?>
    <p>Brak dni wolnych.</p>
<?php else: ?>
    <table>
        <thead><tr><th>Od</th><th>Do</th><th>Powód</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($wolne as $r): ?>
            <tr>
                <td><?= e($r['data_od']) ?></td>
                <td><?= e($r['data_do']) ?></td>
                <td><?= e($r['powod']) ?></td>
                <td><?php $przycisk_usun('usun_wolne', (int) $r['id_dnia_wolnego']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<form method="post" action="kalendarz.php?id=<?= $idp ?>" class="formularz">
    <?= csrf_pole() ?>
    <input type="hidden" name="id" value="<?= $idp ?>">
    <input type="hidden" name="akcja" value="dodaj_wolne">
    <label>Od dnia <input type="date" name="data_od" required></label>
    <label>Do dnia <input type="date" name="data_do" required></label>
    <label>Powód (opcjonalnie) <input type="text" name="powod" maxlength="255"></label>
    <button type="submit">Dodaj dni wolne</button>
</form>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/stopka.php'; ?>