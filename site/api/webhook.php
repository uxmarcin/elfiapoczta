<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/core.php';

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
    $imiona = implode(', ', array_column($z['dzieci'], 'imie'));
    $tresc = '<p>Dziękujemy! Psotek już siedzi przy biurku i pisze do: <strong>' . h($imiona) . '</strong>.</p>'
        . '<p>Pod przyciskiem znajdziesz wszystkie listy do wydrukowania, legitymację Pomocnika Mikołaja, mapę warsztatu i certyfikat. '
        . 'Co wieczór o 18:00 przypomnimy Ci o liście na następny dzień.</p>';
    if ($z['pakiet'] === 'magiczny') {
        $tresc .= '<p>Piosenkę od Mikołaja i wigilijną grę detektywistyczną wyślemy osobnym mailem w ciągu 24 godzin.</p>';
    }
    wyslij_mail($z['email'], 'Listy od Psotka są gotowe! ✉️', szablon_maila('Listy od Psotka są gotowe', $tresc, 'Otwórz listy do druku', link_listy($z['id'])));

    $wlasciciel = (string)cfg('owner_email', '');
    if ($wlasciciel !== '') {
        $info = '<p>Pakiet: ' . h($z['pakiet_nazwa']) . '<br>Dzieci: ' . h($imiona) . '<br>E-mail: ' . h($z['email']) . '</p>';
        if ($z['pakiet'] === 'magiczny') {
            $info .= '<p><strong>Do zrobienia ręcznie:</strong> piosenka z imieniem i gra wigilijna.</p>';
        }
        wyslij_mail($wlasciciel, 'Nowe zamówienie: ' . $z['pakiet_nazwa'] . ' (' . $imiona . ')', szablon_maila('Nowe zamówienie', $info, 'Podgląd listów', link_listy($z['id'])));
    }
}

http_response_code(200);
echo 'ok';
