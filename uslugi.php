<?php
require_once 'includes/auth.php';

$pdo = polacz_z_baza();

$kategorie = $pdo->query(
    'SELECT id_kategorii, nazwa FROM kategorie_uslug WHERE aktywna = 1 ORDER BY nazwa'
)->fetchAll();

$id_kategorii = filter_input(INPUT_GET, 'kategoria', FILTER_VALIDATE_INT) ?: 0;

$data = '';
$wejscie = $_GET['data'] ?? '';
$d = DateTime::createFromFormat('Y-m-d', $wejscie);
if ($d && $d->format('Y-m-d') === $wejscie && $wejscie >= date('Y-m-d')) {
    $data = $wejscie;
}

$sql = 'SELECT u.id_uslugi, u.nazwa, u.opis, u.czas_trwania_minuty, u.cena, k.nazwa AS kategoria
        FROM uslugi u
        JOIN kategorie_uslug k ON k.id_kategorii = u.id_kategorii
        WHERE u.aktywna = 1 AND k.aktywna = 1';
$parametry = [];

if ($id_kategorii > 0) {
    $sql .= ' AND u.id_kategorii = ?';
    $parametry[] = $id_kategorii;
}

if ($data !== '') {
    $dni = ['poniedzialek', 'wtorek', 'sroda', 'czwartek', 'piatek', 'sobota', 'niedziela'];
    $sql .= ' AND EXISTS (
        SELECT 1
        FROM uslugi_pracownikow up
        JOIN pracownicy p ON p.id_pracownika = up.id_pracownika AND p.aktywny = 1
        JOIN dostepnosc_pracownikow d ON d.id_pracownika = p.id_pracownika AND d.dzien_tygodnia = ?
        WHERE up.id_uslugi = u.id_uslugi
          AND NOT EXISTS (
              SELECT 1 FROM dni_wolne_pracownikow w
              WHERE w.id_pracownika = p.id_pracownika AND ? BETWEEN w.data_od AND w.data_do
          )
    )';
    $parametry[] = $dni[(int) $d->format('N') - 1];
    $parametry[] = $data;
}

$sql .= ' ORDER BY k.nazwa, u.nazwa';
$stmt = $pdo->prepare($sql);
$stmt->execute($parametry);
$uslugi = $stmt->fetchAll();

$tytul = 'Usługi';
$szeroka = true;
require 'includes/naglowek.php';
?>
    <h1>Nasze usługi</h1>

    <form method="get" action="uslugi.php" class="filtry">
        <label>Kategoria
            <select name="kategoria">
                <option value="0">Wszystkie</option>
                <?php foreach ($kategorie as $k): ?>
                    <option value="<?= (int) $k['id_kategorii'] ?>" <?= $id_kategorii === (int) $k['id_kategorii'] ? 'selected' : '' ?>>
                        <?= e($k['nazwa']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Dostępne w dniu
            <input type="date" name="data" min="<?= e(date('Y-m-d')) ?>" value="<?= e($data) ?>">
        </label>
        <button type="submit">Filtruj</button>
        <a href="uslugi.php">Wyczyść</a>
    </form>

    <?php if (!$uslugi): ?>
        <p>Brak usług spełniających wybrane kryteria.</p>
    <?php else: ?>
        <table class="tabela">
            <thead>
                <tr>
                    <th>Kategoria</th>
                    <th>Usługa</th>
                    <th>Opis</th>
                    <th>Czas</th>
                    <th>Cena</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($uslugi as $u): ?>
                <tr>
                    <td><?= e($u['kategoria']) ?></td>
                    <td><?= e($u['nazwa']) ?></td>
                    <td><?= e($u['opis']) ?></td>
                    <td><?= (int) $u['czas_trwania_minuty'] ?> min</td>
                    <td><?= e(number_format((float) $u['cena'], 2, ',', ' ')) ?> zł</td>
                    <td>
                        <a href="rezerwacja.php?usluga=<?= (int) $u['id_uslugi'] ?><?= $data !== '' ? '&amp;data=' . e($data) : '' ?>">Zarezerwuj</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php require 'includes/stopka.php'; ?>