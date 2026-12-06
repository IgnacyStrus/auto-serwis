<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
wymagaj_roli('administrator');

$pdo = polacz_z_baza();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare(
    'SELECT p.id_pracownika, p.id_uzytkownika, p.opis, p.aktywny,
            u.imie, u.nazwisko, u.email, u.telefon
     FROM pracownicy p
     JOIN uzytkownicy u ON u.id_uzytkownika = p.id_uzytkownika
     WHERE p.id_pracownika = ?'
);
$stmt->execute([$id ?: 0]);
$pracownik = $stmt->fetch();

if (!$pracownik) {
    http_response_code(404);
    $tytul = 'Pracownik';
    require_once __DIR__ . '/../includes/admin_naglowek.php';
    echo '<h1>Nie znaleziono pracownika</h1><p><a href="pracownicy.php">Wróć do listy</a></p>';
    require_once __DIR__ . '/../includes/stopka.php';
    exit;
}

$uslugi = $pdo->query('SELECT id_uslugi, nazwa FROM uslugi ORDER BY nazwa')->fetchAll();
$stmt = $pdo->prepare('SELECT id_uslugi FROM uslugi_pracownikow WHERE id_pracownika = ?');
$stmt->execute([$pracownik['id_pracownika']]);
$wybrane = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

$dane = [
    'imie' => $pracownik['imie'],
    'nazwisko' => $pracownik['nazwisko'],
    'telefon' => $pracownik['telefon'],
    'opis' => (string) $pracownik['opis'],
];
$aktywny = (int) $pracownik['aktywny'] === 1;
$bledy = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_sprawdz()) {
        $bledy[] = 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.';
    } else {
        foreach ($dane as $pole => $_) {
            $dane[$pole] = is_string($_POST[$pole] ?? null) ? trim($_POST[$pole]) : '';
        }
        $aktywny = isset($_POST['aktywny']);

        $wybrane = [];
        $dozwolone = array_map('intval', array_column($uslugi, 'id_uslugi'));
        foreach ((array) ($_POST['uslugi'] ?? []) as $u) {
            $u = filter_var($u, FILTER_VALIDATE_INT);
            if ($u && in_array($u, $dozwolone, true)) {
                $wybrane[] = $u;
            }
        }
        $wybrane = array_values(array_unique($wybrane));

        if (!preg_match('/^\p{L}+([ \'-]\p{L}+)*$/u', $dane['imie']) || mb_strlen($dane['imie']) > 50) {
            $bledy[] = 'Podaj imię (same litery, maksymalnie 50 znaków).';
        }
        if (!preg_match('/^\p{L}+([ \'-]\p{L}+)*$/u', $dane['nazwisko']) || mb_strlen($dane['nazwisko']) > 80) {
            $bledy[] = 'Podaj nazwisko (same litery, maksymalnie 80 znaków).';
        }
        if (!preg_match('/^\+?[0-9 -]{7,20}$/', $dane['telefon'])) {
            $bledy[] = 'Podaj poprawny numer telefonu (7-20 znaków).';
        }
        if (mb_strlen($dane['opis']) > 1000) {
            $bledy[] = 'Opis może mieć maksymalnie 1000 znaków.';
        }

        if (!$bledy) {
            try {
                $pdo->beginTransaction();

                $pdo->prepare(
                    'UPDATE uzytkownicy SET imie = ?, nazwisko = ?, telefon = ?, aktywny = ? WHERE id_uzytkownika = ?'
                )->execute([$dane['imie'], $dane['nazwisko'], $dane['telefon'], $aktywny ? 1 : 0, $pracownik['id_uzytkownika']]);

                $pdo->prepare('UPDATE pracownicy SET opis = ?, aktywny = ? WHERE id_pracownika = ?')
                    ->execute([$dane['opis'], $aktywny ? 1 : 0, $pracownik['id_pracownika']]);

                $pdo->prepare('DELETE FROM uslugi_pracownikow WHERE id_pracownika = ?')
                    ->execute([$pracownik['id_pracownika']]);
                $wstaw = $pdo->prepare('INSERT INTO uslugi_pracownikow (id_pracownika, id_uslugi) VALUES (?, ?)');
                foreach ($wybrane as $u) {
                    $wstaw->execute([$pracownik['id_pracownika'], $u]);
                }

                $pdo->commit();
                $_SESSION['komunikat'] = 'Zapisano zmiany pracownika.';
                header('Location: ' . BAZA_URL . '/admin/pracownicy.php');
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                loguj_blad('Edycja pracownika: ' . $e->getMessage());
                $bledy[] = 'Nie udało się zapisać zmian. Spróbuj ponownie później.';
            }
        }
    }
}

$tytul = 'Edycja pracownika';
require_once __DIR__ . '/../includes/admin_naglowek.php';
?>
<h1>Edycja pracownika</h1>
<p><a href="pracownicy.php">Wróć do listy</a></p>

<?php foreach ($bledy as $blad): ?>
    <div class="blad"><?= e($blad) ?></div>
<?php endforeach; ?>

<form method="post" action="pracownik_edycja.php?id=<?= (int) $pracownik['id_pracownika'] ?>" class="formularz">
    <?= csrf_pole() ?>

    <label for="imie">Imię</label>
    <input type="text" id="imie" name="imie" maxlength="50" value="<?= e($dane['imie']) ?>" required>

    <label for="nazwisko">Nazwisko</label>
    <input type="text" id="nazwisko" name="nazwisko" maxlength="80" value="<?= e($dane['nazwisko']) ?>" required>

    <label>E-mail (nie można zmienić)</label>
    <input type="email" value="<?= e($pracownik['email']) ?>" disabled>

    <label for="telefon">Telefon</label>
    <input type="tel" id="telefon" name="telefon" maxlength="20" value="<?= e($dane['telefon']) ?>" required>

    <label for="opis">Opis</label>
    <textarea id="opis" name="opis" rows="3" maxlength="1000"><?= e($dane['opis']) ?></textarea>

    <label>Usługi, które wykonuje</label>
    <?php foreach ($uslugi as $u): ?>
        <div>
            <input type="checkbox" id="usluga<?= (int) $u['id_uslugi'] ?>" name="uslugi[]" value="<?= (int) $u['id_uslugi'] ?>"
                <?= in_array((int) $u['id_uslugi'], $wybrane, true) ? 'checked' : '' ?>>
            <span><?= e($u['nazwa']) ?></span>
        </div>
    <?php endforeach; ?>

    <label>
        <input type="checkbox" name="aktywny" value="1" <?= $aktywny ? 'checked' : '' ?>>
        Konto aktywne (wyłączony pracownik nie zaloguje się i nie pojawi się przy rezerwacji)
    </label>

    <button type="submit">Zapisz</button>
</form>
<?php require_once __DIR__ . '/../includes/stopka.php'; ?>