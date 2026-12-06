<?php
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
wymagaj_roli('pracownik');

$pdo = polacz_z_baza();
$id_uzytkownika = (int) $_SESSION['id_uzytkownika'];

$stmt = $pdo->prepare('SELECT id_pracownika FROM pracownicy WHERE id_uzytkownika = ? AND aktywny = 1');
$stmt->execute([$id_uzytkownika]);
$id_pracownika = (int) $stmt->fetchColumn();

$statusy = [
    'oczekujaca' => 'Oczekująca',
    'potwierdzona' => 'Potwierdzona',
    'zrealizowana' => 'Zrealizowana',
    'anulowana' => 'Anulowana',
];
$przejscia = [
    'oczekujaca' => ['potwierdzona' => 'Potwierdź'],
    'potwierdzona' => ['zrealizowana' => 'Zrealizuj'],
];

$f_status = is_string($_GET['status'] ?? null) && isset($statusy[$_GET['status']]) ? $_GET['status'] : '';
$komunikat = '';
$sukces = false;

if ($id_pracownika > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    $nowy = is_string($_POST['nowy_status'] ?? null) ? $_POST['nowy_status'] : '';

    if (!csrf_sprawdz()) {
        $komunikat = 'Nieprawidłowy token formularza. Odśwież stronę i spróbuj ponownie.';
    } elseif (!$id || !isset($statusy[$nowy])) {
        $komunikat = 'Nieprawidłowe dane.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT status FROM rezerwacje WHERE id_rezerwacji = ? AND id_pracownika = ?');
            $stmt->execute([$id, $id_pracownika]);
            $stary = $stmt->fetchColumn();

            if ($stary === false) {
                $komunikat = 'Nie znaleziono takiej rezerwacji.';
            } elseif (!isset($przejscia[$stary][$nowy])) {
                $komunikat = 'Ta zmiana statusu jest niedozwolona.';
            } else {
                $pdo->prepare('SET @id_uzytkownika = ?')->execute([$id_uzytkownika]);
                $stmt = $pdo->prepare(
                    'UPDATE rezerwacje SET status = ? WHERE id_rezerwacji = ? AND id_pracownika = ? AND status = ?'
                );
                $stmt->execute([$nowy, $id, $id_pracownika, $stary]);
                if ($stmt->rowCount() === 1) {
                    $sukces = true;
                    $komunikat = 'Status rezerwacji został zmieniony.';
                } else {
                    $komunikat = 'Rezerwacja została w międzyczasie zmieniona. Odśwież stronę.';
                }
            }
        } catch (PDOException $e) {
            loguj_blad('Pracownik, zmiana statusu: ' . $e->getMessage());
            $komunikat = 'Nie udało się zmienić statusu. Spróbuj ponownie później.';
        }
    }
}

$rezerwacje = [];
if ($id_pracownika > 0) {
    $sql = 'SELECT r.id_rezerwacji, r.data_rezerwacji, r.godzina_rozpoczecia, r.status, r.komentarz,
                   CONCAT(k.imie, " ", k.nazwisko) AS klient, k.telefon, u.nazwa AS usluga
            FROM rezerwacje r
            JOIN uzytkownicy k ON k.id_uzytkownika = r.id_klienta
            JOIN uslugi u ON u.id_uslugi = r.id_uslugi
            WHERE r.id_pracownika = ?';
    $parametry = [$id_pracownika];
    if ($f_status !== '') {
        $sql .= ' AND r.status = ?';
        $parametry[] = $f_status;
    }
    $sql .= ' ORDER BY r.data_rezerwacji DESC, r.godzina_rozpoczecia DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametry);
    $rezerwacje = $stmt->fetchAll();
}

$zapytanie = $f_status !== '' ? 'status=' . urlencode($f_status) : '';

$tytul = 'Panel pracownika';
$szeroka = true;
require '../includes/naglowek.php';
?>
    <h1>Panel pracownika</h1>
    <p>Witaj, <?= e($_SESSION['imie']) ?>! Poniżej Twoje rezerwacje.</p>

    <?php if ($id_pracownika === 0): ?>
        <p class="blad">Twoje konto nie jest przypisane do profilu mechanika. Skontaktuj się z administratorem.</p>
    <?php else: ?>
        <?php if ($komunikat !== ''): ?>
            <div class="<?= $sukces ? 'sukces' : 'blad' ?>"><?= e($komunikat) ?></div>
        <?php endif; ?>

        <form method="get" action="index.php" class="filtry">
            <label>Status
                <select name="status">
                    <option value="">Wszystkie</option>
                    <?php foreach ($statusy as $klucz => $nazwa): ?>
                        <option value="<?= e($klucz) ?>" <?= $f_status === $klucz ? 'selected' : '' ?>><?= e($nazwa) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit">Filtruj</button>
            <a href="index.php">Wyczyść</a>
        </form>

        <?php if (!$rezerwacje): ?>
            <p>Brak rezerwacji.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Godzina</th>
                        <th>Klient</th>
                        <th>Telefon</th>
                        <th>Usługa</th>
                        <th>Komentarz</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rezerwacje as $r): ?>
                    <tr>
                        <td><?= e($r['data_rezerwacji']) ?></td>
                        <td><?= e(substr($r['godzina_rozpoczecia'], 0, 5)) ?></td>
                        <td><?= e($r['klient']) ?></td>
                        <td><?= e($r['telefon']) ?></td>
                        <td><?= e($r['usluga']) ?></td>
                        <td><?= e($r['komentarz']) ?></td>
                        <td><?= e($statusy[$r['status']] ?? $r['status']) ?></td>
                        <td>
                            <?php if (isset($przejscia[$r['status']])): ?>
                                <form method="post" action="index.php<?= $zapytanie !== '' ? '?' . e($zapytanie) : '' ?>">
                                    <?= csrf_pole() ?>
                                    <input type="hidden" name="id" value="<?= (int) $r['id_rezerwacji'] ?>">
                                    <?php foreach ($przejscia[$r['status']] as $cel => $etykieta): ?>
                                        <button type="submit" name="nowy_status" value="<?= e($cel) ?>"><?= e($etykieta) ?></button>
                                    <?php endforeach; ?>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>
<?php require '../includes/stopka.php'; ?>