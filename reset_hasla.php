<?php
require_once 'includes/auth.php';
require_once 'includes/csrf.php';

$pdo = polacz_z_baza();

$zrodlo = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$token = is_string($zrodlo['token'] ?? null) ? $zrodlo['token'] : '';

$reset = null;
if (preg_match('/^[0-9a-f]{64}$/', $token) === 1) {
    $stmt = $pdo->prepare(
        'SELECT r.id_resetu, r.id_uzytkownika, u.email
         FROM reset_hasla r
         JOIN uzytkownicy u ON u.id_uzytkownika = r.id_uzytkownika
         WHERE r.token_hash = ? AND r.uzyty = 0 AND r.wygasa > NOW() AND u.aktywny = 1'
    );
    $stmt->execute([hash('sha256', $token)]);
    $reset = $stmt->fetch() ?: null;
}

$bledy = [];
$sukces = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reset) {
    $nowe = is_string($_POST['nowe_haslo'] ?? null) ? $_POST['nowe_haslo'] : '';
    $nowe2 = is_string($_POST['nowe_haslo2'] ?? null) ? $_POST['nowe_haslo2'] : '';

    if (!csrf_sprawdz()) {
        $bledy[] = 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.';
    }
    if (strlen($nowe) < 8 || strlen($nowe) > 72) {
        $bledy[] = 'Nowe hasło musi mieć od 8 do 72 znaków.';
    }
    if ($nowe !== $nowe2) {
        $bledy[] = 'Hasła nie są takie same.';
    }

    if (!$bledy) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('UPDATE reset_hasla SET uzyty = 1 WHERE id_resetu = ? AND uzyty = 0');
            $stmt->execute([$reset['id_resetu']]);

            if ($stmt->rowCount() !== 1) {
                $pdo->rollBack();
                $reset = null;
            } else {
                $pdo->prepare('UPDATE uzytkownicy SET haslo = ? WHERE id_uzytkownika = ?')
                    ->execute([password_hash($nowe, PASSWORD_DEFAULT), $reset['id_uzytkownika']]);
                $pdo->prepare('UPDATE reset_hasla SET uzyty = 1 WHERE id_uzytkownika = ?')
                    ->execute([$reset['id_uzytkownika']]);
                $pdo->prepare('DELETE FROM proby_logowania WHERE email = ?')
                    ->execute([mb_strtolower($reset['email'])]);
                $pdo->commit();
                $sukces = true;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            loguj_blad('Reset hasła (zmiana): ' . $e->getMessage());
            $bledy[] = 'Nie udało się zmienić hasła. Spróbuj ponownie później.';
        }
    }
}

$tytul = 'Nowe hasło';
require 'includes/naglowek.php';
?>
    <h1>Nowe hasło</h1>

    <?php if ($sukces): ?>
        <p class="sukces">Hasło zostało zmienione.</p>
        <p><a href="logowanie.php">Zaloguj się</a></p>
    <?php elseif (!$reset): ?>
        <p class="blad">Link jest nieprawidłowy lub wygasł.</p>
        <p><a href="zapomniane_haslo.php">Poproś o nowy link</a></p>
    <?php else: ?>
        <?php foreach ($bledy as $blad): ?>
            <p class="blad"><?= e($blad) ?></p>
        <?php endforeach; ?>

        <form method="post" action="reset_hasla.php">
            <?= csrf_pole() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">

            <label for="nowe_haslo">Nowe hasło (min. 8 znaków)</label>
            <input type="password" id="nowe_haslo" name="nowe_haslo" minlength="8" maxlength="72" required>

            <label for="nowe_haslo2">Powtórz nowe hasło</label>
            <input type="password" id="nowe_haslo2" name="nowe_haslo2" minlength="8" maxlength="72" required>

            <button type="submit">Zmień hasło</button>
        </form>
    <?php endif; ?>
<?php require 'includes/stopka.php'; ?>