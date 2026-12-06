<?php
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
wymagaj_roli('klient');

$pdo = polacz_z_baza();
$id_klienta = (int) $_SESSION['id_uzytkownika'];
$komunikat = '';
$sukces = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_rezerwacji = filter_var($_POST['anuluj'] ?? '', FILTER_VALIDATE_INT);

    if (!csrf_sprawdz()) {
        $komunikat = 'Nieprawidłowy token formularza. Odśwież stronę i spróbuj ponownie.';
    } elseif (!$id_rezerwacji) {
        $komunikat = 'Nieprawidłowa rezerwacja.';
    } else {
        try {
            $pdo->prepare('SET @id_uzytkownika = ?')->execute([$id_klienta]);
            $stmt = $pdo->prepare(
                "UPDATE rezerwacje SET status = 'anulowana'
                 WHERE id_rezerwacji = ? AND id_klienta = ?
                   AND status IN ('oczekujaca', 'potwierdzona')
                   AND data_rezerwacji >= CURDATE()"
            );
            $stmt->execute([$id_rezerwacji, $id_klienta]);
            if ($stmt->rowCount() === 1) {
                $sukces = true;
                $komunikat = 'Rezerwacja została anulowana.';
            } else {
                $komunikat = 'Tej rezerwacji nie można anulować.';
            }
        } catch (PDOException $e) {
            loguj_blad('Anulowanie rezerwacji: ' . $e->getMessage());
            $komunikat = 'Nie udało się anulować rezerwacji. Spróbuj ponownie później.';
        }
    }
}

$stmt = $pdo->prepare(
    'SELECT r.id_rezerwacji, r.data_rezerwacji, r.godzina_rozpoczecia, r.status,
            u.nazwa AS usluga, u.cena,
            CONCAT(m.imie, " ", m.nazwisko) AS mechanik
     FROM rezerwacje r
     JOIN uslugi u ON u.id_uslugi = r.id_uslugi
     JOIN pracownicy p ON p.id_pracownika = r.id_pracownika
     JOIN uzytkownicy m ON m.id_uzytkownika = p.id_uzytkownika
     WHERE r.id_klienta = ?
     ORDER BY r.data_rezerwacji DESC, r.godzina_rozpoczecia DESC'
);
$stmt->execute([$id_klienta]);
$rezerwacje = $stmt->fetchAll();

$statusy = [
    'oczekujaca' => 'Oczekująca',
    'potwierdzona' => 'Potwierdzona',
    'zrealizowana' => 'Zrealizowana',
    'anulowana' => 'Anulowana',
];

$tytul = 'Panel klienta';
$szeroka = true;
require '../includes/naglowek.php';
?>
    <h1>Panel klienta</h1>
    <p>Witaj, <?= e($_SESSION['imie']) ?>! <a href="../uslugi.php">Zarezerwuj nową wizytę</a></p>

    <?php if ($komunikat !== ''): ?>
        <div class="<?= $sukces ? 'sukces' : 'blad' ?>"><?= e($komunikat) ?></div>
    <?php endif; ?>

    <h2>Historia rezerwacji</h2>
    <?php if (!$rezerwacje): ?>
        <p>Nie masz jeszcze żadnych rezerwacji.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Godzina</th>
                    <th>Usługa</th>
                    <th>Mechanik</th>
                    <th>Cena</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rezerwacje as $r): ?>
                <?php $mozna = in_array($r['status'], ['oczekujaca', 'potwierdzona'], true) && $r['data_rezerwacji'] >= date('Y-m-d'); ?>
                <tr>
                    <td><?= e($r['data_rezerwacji']) ?></td>
                    <td><?= e(substr($r['godzina_rozpoczecia'], 0, 5)) ?></td>
                    <td><?= e($r['usluga']) ?></td>
                    <td><?= e($r['mechanik']) ?></td>
                    <td><?= e(number_format((float) $r['cena'], 2, ',', ' ')) ?> zł</td>
                    <td><?= e($statusy[$r['status']] ?? $r['status']) ?></td>
                    <td>
                        <?php if ($mozna): ?>
                            <form method="post" action="index.php">
                                <?= csrf_pole() ?>
                                <input type="hidden" name="anuluj" value="<?= (int) $r['id_rezerwacji'] ?>">
                                <button type="submit" class="przycisk-usun">Anuluj</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php require '../includes/stopka.php'; ?>