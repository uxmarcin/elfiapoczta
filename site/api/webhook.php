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

$wyslij = ($type === 'checkout.session.completed' && in_array($s['payment_status'] ?? '', ['paid', 'no_payment_required'], true))
    || $type === 'checkout.session.async_payment_succeeded';

/** Jedno zamówienie = jeden mail, nawet gdy Stripe wyśle powiadomienie kilka razy. */
function zajmij_zamowienie(string $id): bool
{
    $kandydaci = [dirname(__DIR__, 2) . '/elfia-dane/obsluzone', __DIR__ . '/../inc/dane/obsluzone', sys_get_temp_dir() . '/elfia-obsluzone'];
    foreach ($kandydaci as $dir) {
        if (!is_dir($dir) && !@mkdir($dir, 0700, true)) {
            continue;
        }
        $f = @fopen($dir . '/' . preg_replace('/[^A-Za-z0-9_]/', '', $id), 'x');
        if ($f === false) {
            return !file_exists($dir . '/' . preg_replace('/[^A-Za-z0-9_]/', '', $id)) ? true : false;
        }
        fwrite($f, date('c'));
        fclose($f);
        return true;
    }
    return true;
}

if ($wyslij && zajmij_zamowienie((string)($s['id'] ?? ''))) {
    // Najpierw odpowiedz Stripe, żeby nie ponawiał powiadomienia, potem wyślij maile
    http_response_code(200);
    echo 'ok';
    if (function_exists('litespeed_finish_request')) { litespeed_finish_request(); }
    elseif (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); }

    $z = zamowienie($s);
    [$temat, $html] = mail_potwierdzenie($z, $s);
    wyslij_mail($z['email'], $temat, $html);
    try { meta_zakup($s, $z); } catch (Throwable $e) { error_log('[elfiapoczta] meta: ' . $e->getMessage()); }

    $wlasciciel = (string)cfg('owner_email', '') ?: 'zamowienia@elfiapoczta.pl';
    [$temat, $html] = mail_wlasciciel($z, $s);
    if (!wyslij_mail($wlasciciel, $temat, $html)) {
        error_log('[elfiapoczta] nie wysłano powiadomienia do ' . $wlasciciel);
    }
    exit;
}

http_response_code(200);
echo 'ok';
