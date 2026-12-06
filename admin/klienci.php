<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
wymagaj_roli('administrator');

$pdo = polacz_z_baza();
$szukaj = is_string($_GET['szukaj'] ?? null) ? trim($_GET['szukaj']) : '';
$komunikat = '';
$sukces = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    $aktywny = ($_POST['aktywny'] ?? '') === '1' ? 1 : 0;

    if (!csrf_sprawdz()) {
        $komunikat = 'Nieprawidłowy token formularza. Odśwież stronę i spróbuj ponownie.';
    } elseif (!$id) {
        $komunikat = 'Nieprawidłowe dane.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE uzytkownicy SET aktywny = ? WHERE id_uzytkownika = ? AND rola = 'klient'");
            $stmt->execute([$aktywny, $id]);
            $sukces = true;
            $komunikat = $aktywny ? 'Konto zostało odblokowane.' : 'Konto zostało zablokowane.';
        } catch (PDOException $e) {
            loguj_blad('Admin, zmiana konta klienta: ' . $e->getMessage());
            $komunikat = 'Nie udało się zmienić konta. Spróbuj ponownie później.';
        }
    }
}

$sql = "SELECT u.id_uzytkownika, u.imie, u.nazwisko, u.email, u.telefon, u.aktywny, u.data_utworzenia,
               (SELECT COUNT(*) FROM rezerwacje r WHERE r.id_klienta = u.id_uzytkownika) AS liczba_rezerwacji
        FROM uzytkownicy u
        WHERE u.rola = 'klient'";
$parametry = [];
if ($szukaj !== '') {
    $sql .= ' AND (u.nazwisko LIKE ? OR u.email LIKE ?)';
    $wzorzec = '%' . addcslashes($szukaj, '%_\\') . '%';
    $parametry[] = $wzorzec;
    $parametry[] = $wzorzec;
}
$sql .= ' ORDER BY u.nazwisko, u.imie';
$stmt = $pdo->prepare($sql);
$stmt->execute($parametry);
$klienci = $stmt->fetchAll();

$zapytanie = $szukaj !== '' ? '?szukaj=' . urlencode($szukaj) : '';

$tytul = 'Klienci';
require_once __DIR__ . '/../includes/admin_naglowek.php';
?>
<h1>Klienci</h1>

<?php if ($komunikat !== ''): ?>
    <div class="<?= $sukces ? 'sukces' : 'blad' ?>"><?= e($komunikat) ?></div>
<?php endif; ?>

<form method="get" action="klienci.php" class="filtry">
    <label>Szukaj (nazwisko lub e-mail)
        <input type="text" name="szukaj" value="<?= e($szukaj) ?>" maxlength="100">
    </label>
    <button type="submit">Szukaj</button>
    <a href="klienci.php">Wyczyść</a>
</form>

<?php if (!$klienci): ?>
    <p>Brak klientów spełniających kryteria.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Imię i nazwisko</th>
                <th>E-mail</th>
                <th>Telefon</th>
                <th>Rejestracja</th>
                <th>Rezerwacje</th>
                <th>Konto</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($klienci as $k): ?>
            <tr>
                <td><?= e($k['imie'] . ' ' . $k['nazwisko']) ?></td>
                <td><?= e($k['email']) ?></td>
                <td><?= e($k['telefon']) ?></td>
                <td><?= e(substr($k['data_utworzenia'], 0, 10)) ?></td>
                <td><?= (int) $k['liczba_rezerwacji'] ?></td>
                <td><?= $k['aktywny'] ? 'Aktywne' : 'Zablokowane' ?></td>
                <td>
                    <form method="post" action="klienci.php<?= e($zapytanie) ?>">
                        <?= csrf_pole() ?>
                        <input type="hidden" name="id" value="<?= (int) $k['id_uzytkownika'] ?>">
                        <?php if ($k['aktywny']): ?>
                            <button type="submit" name="aktywny" value="0" class="przycisk-usun">Zablokuj</button>
                        <?php else: ?>
                            <button type="submit" name="aktywny" value="1">Odblokuj</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/stopka.php'; ?>