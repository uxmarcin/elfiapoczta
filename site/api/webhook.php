<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/core.php';
require_once __DIR__ . '/../inc/maile.php';

$body = file_get_contents('php://input') ?: '';
$sig = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
$secret = (string)cfg('stripe_webhook_secret', '');

// Weryfikacja podpisu Stripe (bez biblioteki).
$parts = [];
foreach (explode(',', $sig) as $kv) {
    [$k, $v] = array_pad(explode('=', $kv, 2), 2, '');
    $parts[$k][] = $v;
}
$ts = (int)($parts['t'][0] ?? 0);
$ok = false;
if ($secret !== '' && $ts > 0 && abs(time() - $ts) < 600) {
    $expected = hash_hmac('sha256', $ts . '.' . $body, $secret);
    foreach ($parts['v1'] ?? [] as $v1) {
        if (hash_equals($expected, $v1)) {
            $ok = true;
        }
    }
}
if (!$ok) {
    http_response_code(400);
    exit('bad signature');
}

$event = json_decode($body, true) ?: [];
$type = $event['type'] ?? '';
$s = $event['data']['object'] ?? [];

$wyslij = ($type === 'checkout.session.completed' && ($s['payment_status'] ?? '') === 'paid')
    || $type === 'checkout.session.async_payment_succeeded';

if ($wyslij) {
    $z = zamowienie($s);
    [$temat, $html] = mail_potwierdzenie($z, $s);
    wyslij_mail($z['email'], $temat, $html);
    try { meta_zakup($s, $z); } catch (Throwable $e) { error_log('[elfiapoczta] meta: ' . $e->getMessage()); }

    $wlasciciel = (string)cfg('owner_email', '');
    if ($wlasciciel !== '') {
        [$temat, $html] = mail_wlasciciel($z, $s);
        wyslij_mail($wlasciciel, $temat, $html);
    }
}

http_response_code(200);
echo 'ok';
