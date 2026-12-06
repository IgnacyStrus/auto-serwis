<?php
$tytul = 'Rezerwacje';
require_once __DIR__ . '/../includes/admin_naglowek.php';

$pdo = polacz_z_baza();
$id_admina = (int) $_SESSION['id_uzytkownika'];

$statusy = [
    'oczekujaca' => 'Oczekująca',
    'potwierdzona' => 'Potwierdzona',
    'zrealizowana' => 'Zrealizowana',
    'anulowana' => 'Anulowana',
];
$przejscia = [
    'oczekujaca' => ['potwierdzona' => 'Potwierdź', 'anulowana' => 'Anuluj'],
    'potwierdzona' => ['zrealizowana' => 'Zrealizuj', 'anulowana' => 'Anuluj'],
];

$f_status = is_string($_GET['status'] ?? null) && isset($statusy[$_GET['status']]) ? $_GET['status'] : '';
$f_data = '';
$wejscie = is_string($_GET['data'] ?? null) ? $_GET['data'] : '';
$d = DateTime::createFromFormat('Y-m-d', $wejscie);
if ($d && $d->format('Y-m-d') === $wejscie) {
    $f_data = $wejscie;
}

$komunikat = '';
$sukces = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    $nowy = is_string($_POST['nowy_status'] ?? null) ? $_POST['nowy_status'] : '';

    if (!csrf_sprawdz()) {
        $komunikat = 'Nieprawidłowy token formularza. Odśwież stronę i spróbuj ponownie.';
    } elseif (!$id || !isset($statusy[$nowy])) {
        $komunikat = 'Nieprawidłowe dane.';
    } else {
        try {
            $stmt = $pdo->prepare('SELECT status FROM rezerwacje WHERE id_rezerwacji = ?');
            $stmt->execute([$id]);
            $stary = $stmt->fetchColumn();

            if ($stary === false) {
                $komunikat = 'Taka rezerwacja nie istnieje.';
            } elseif (!isset($przejscia[$stary][$nowy])) {
                $komunikat = 'Ta zmiana statusu jest niedozwolona.';
            } else {
                $pdo->prepare('SET @id_uzytkownika = ?')->execute([$id_admina]);
                $stmt = $pdo->prepare('UPDATE rezerwacje SET status = ? WHERE id_rezerwacji = ? AND status = ?');
                $stmt->execute([$nowy, $id, $stary]);
                if ($stmt->rowCount() === 1) {
                    $sukces = true;
                    $komunikat = 'Status rezerwacji został zmieniony.';
                } else {
                    $komunikat = 'Rezerwacja została w międzyczasie zmieniona. Odśwież stronę.';
                }
            }
        } catch (PDOException $e) {
            loguj_blad('Admin, zmiana statusu: ' . $e->getMessage());
            $komunikat = 'Nie udało się zmienić statusu. Spróbuj ponownie później.';
        }
    }
}

$sql = 'SELECT * FROM widok_rezerwacje WHERE 1 = 1';
$parametry = [];
if ($f_status !== '') {
    $sql .= ' AND status = ?';
    $parametry[] = $f_status;
}
if ($f_data !== '') {
    $sql .= ' AND data_rezerwacji = ?';
    $parametry[] = $f_data;
}
$sql .= ' ORDER BY data_rezerwacji DESC, godzina_rozpoczecia DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($parametry);
$rezerwacje = $stmt->fetchAll();

$zapytanie = http_build_query(array_filter(['status' => $f_status, 'data' => $f_data]));
?>
<h1>Rezerwacje</h1>

<?php if ($komunikat !== ''): ?>
    <div class="<?= $sukces ? 'sukces' : 'blad' ?>"><?= e($komunikat) ?></div>
<?php endif; ?>

<form method="get" action="rezerwacje.php" class="filtry">
    <label>Status
        <select name="status">
            <option value="">Wszystkie</option>
            <?php foreach ($statusy as $klucz => $nazwa): ?>
                <option value="<?= e($klucz) ?>" <?= $f_status === $klucz ? 'selected' : '' ?>><?= e($nazwa) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Data
        <input type="date" name="data" value="<?= e($f_data) ?>">
    </label>
    <button type="submit">Filtruj</button>
    <a href="rezerwacje.php">Wyczyść</a>
</form>

<?php if (!$rezerwacje): ?>
    <p>Brak rezerwacji spełniających wybrane kryteria.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Data</th>
                <th>Godzina</th>
                <th>Klient</th>
                <th>Mechanik</th>
                <th>Usługa</th>
                <th>Status</th>
                <th>Akcje</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rezerwacje as $r): ?>
            <tr>
                <td><?= e($r['data_rezerwacji']) ?></td>
                <td><?= e(substr($r['godzina_rozpoczecia'], 0, 5)) ?></td>
                <td><?= e($r['klient']) ?><br><small><?= e($r['email_klienta']) ?></small></td>
                <td><?= e($r['mechanik']) ?></td>
                <td><?= e($r['usluga']) ?></td>
                <td><?= e($statusy[$r['status']] ?? $r['status']) ?></td>
                <td>
                    <?php if (isset($przejscia[$r['status']])): ?>
                        <form method="post" action="rezerwacje.php<?= $zapytanie !== '' ? '?' . e($zapytanie) : '' ?>">
                            <?= csrf_pole() ?>
                            <input type="hidden" name="id" value="<?= (int) $r['id_rezerwacji'] ?>">
                            <?php foreach ($przejscia[$r['status']] as $cel => $etykieta): ?>
                                <button type="submit" name="nowy_status" value="<?= e($cel) ?>" class="<?= $cel === 'anulowana' ? 'przycisk-usun' : '' ?>"><?= e($etykieta) ?></button>
                            <?php endforeach; ?>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/stopka.php'; ?>