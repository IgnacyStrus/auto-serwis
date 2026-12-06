<?php
require_once __DIR__ . '/db.php';

const URL_APLIKACJI = 'http://localhost/auto-serwis';
const TRYB_LOKALNY = true;
const NADAWCA = 'no-reply@autoserwis.pl';

function wyslij_mail(string $do, string $temat, string $tresc): bool
{
    if (TRYB_LOKALNY) {
        $katalog = __DIR__ . '/../logs';
        if (!is_dir($katalog)) {
            mkdir($katalog, 0775, true);
        }
        $wpis = '[' . date('Y-m-d H:i:s') . "] Do: $do\nTemat: $temat\n$tresc\n\n";

        return file_put_contents($katalog . '/mail.log', $wpis, FILE_APPEND) !== false;
    }

    $naglowki = 'From: ' . NADAWCA . "\r\nContent-Type: text/plain; charset=UTF-8\r\n";

    return mail($do, '=?UTF-8?B?' . base64_encode($temat) . '?=', $tresc, $naglowki);
}