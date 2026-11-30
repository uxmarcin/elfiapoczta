<?php
declare(strict_types=1);
// Tymczasowy test: wysyła fikcyjne powiadomienie o zamówieniu na adres właściciela. Wymaga klucza CRON_KEY.
require_once __DIR__ . '/../inc/core.php';
require_once __DIR__ . '/../inc/maile.php';
header('Content-Type: text/plain; charset=utf-8');
$klucz = (string)cfg('cron_key', '');
if ($klucz === '' || !hash_equals($klucz, (string)($_POST['key'] ?? ''))) {
    http_response_code(403);
    exit('brak dostępu');
}
$s = ['id' => 'cs_TEST_' . date('His'), 'created' => time(), 'payment_status' => 'paid', 'amount_total' => 6499,
    'customer_details' => ['email' => 'klient-testowy@example.com'],
    'metadata' => ['liczba' => '24', 'swieta' => '1', 'magia' => '0', 'c1_imie' => 'Zosia (TEST)', 'c1_wolacz' => 'Zosiu', 'c1_plec' => 'c']];
$z = zamowienie($s);
$do = (string)cfg('owner_email', '') ?: 'zamowienia@elfiapoczta.pl';
[$temat, $html] = mail_wlasciciel($z, $s);
$ok = wyslij_mail($do, '[TEST] ' . $temat, $html);
echo ($ok ? 'Wysłano' : 'BŁĄD wysyłki') . ' na ' . $do . ' · ' . date('H:i:s') . "\n";
