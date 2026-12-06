<?php
require_once 'includes/auth.php';
require_once 'includes/csrf.php';
require_once 'includes/mail.php';

if (czy_zalogowany()) {
    header('Location: ' . adres_panelu($_SESSION['rola']));
    exit;
}

$komunikat = '';
$blad = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';

    if (!csrf_sprawdz()) {
        $blad = 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $blad = 'Podaj poprawny adres e-mail.';
    } else {
        try {
            $pdo = polacz_z_baza();
            $stmt = $pdo->prepare('SELECT id_uzytkownika FROM uzytkownicy WHERE email = ? AND aktywny = 1');
            $stmt->execute([$email]);
            $uzytkownik = $stmt->fetch();

            if ($uzytkownik) {
                $stmt = $pdo->prepare(
                    'SELECT COUNT(*) FROM reset_hasla
                     WHERE id_uzytkownika = ? AND data_utworzenia > (NOW() - INTERVAL 10 MINUTE)'
                );
                $stmt->execute([$uzytkownik['id_uzytkownika']]);

                if ((int) $stmt->fetchColumn() < 3) {
                    $token = bin2hex(random_bytes(32));
                    $stmt = $pdo->prepare(
                        'INSERT INTO reset_hasla (id_uzytkownika, token_hash, wygasa)
                         VALUES (?, ?, NOW() + INTERVAL 1 HOUR)'
                    );
                    $stmt->execute([$uzytkownik['id_uzytkownika'], hash('sha256', $token)]);

                    wyslij_mail(
                        $email,
                        'Reset hasła - Auto Serwis',
                        "Aby ustawić nowe hasło, otwórz ten link (ważny godzinę):\n"
                        . URL_APLIKACJI . '/reset_hasla.php?token=' . $token . "\n\n"
                        . "Jeśli to nie Ty prosiłeś o reset, zignoruj tę wiadomość."
                    );
                }
            }

            $komunikat = 'Jeśli podany adres istnieje w systemie, wysłaliśmy na niego link do zmiany hasła. Link jest ważny godzinę.';
        } catch (PDOException $e) {
            loguj_blad('Reset hasła (prośba): ' . $e->getMessage());
            $blad = 'Nie udało się przetworzyć prośby. Spróbuj ponownie później.';
        }
    }
}

$tytul = 'Reset hasła';
require 'includes/naglowek.php';
?>
    <h1>Reset hasła</h1>

    <?php if ($blad !== ''): ?>
        <p class="blad"><?= e($blad) ?></p>
    <?php endif; ?>
    <?php if ($komunikat !== ''): ?>
        <p class="sukces"><?= e($komunikat) ?></p>
    <?php endif; ?>

    <form method="post" action="zapomniane_haslo.php">
        <?= csrf_pole() ?>

        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" maxlength="150" required>

        <button type="submit">Wyślij link</button>
    </form>

    <p><a href="logowanie.php">Wróć do logowania</a></p>
<?php require 'includes/stopka.php'; ?>