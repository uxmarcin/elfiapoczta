<?php
// Codzienne przypomnienie o liście na jutro. Wywołuje je GitHub Actions o 18:00.
declare(strict_types=1);

require_once __DIR__ . '/../inc/core.php';

$klucz = (string)cfg('cron_key', '');
if ($klucz === '' || !hash_equals($klucz, (string)($_GET['key'] ?? ''))) {
    http_response_code(403);
    exit('forbidden');
}

$jutro = dzien_grudnia(time() + 86400);
if ($jutro < 1 || $jutro > 24) {
    exit('brak listow na jutro');
}

$wyslane = 0;
$po = null;
$od = mktime(0, 0, 0, 11, 1, ROK);
do {
    $q = ['status' => 'complete', 'limit' => 100, 'created[gte]' => $od];
    if ($po) {
        $q['starting_after'] = $po;
    }
    $res = stripe('GET', 'checkout/sessions', $q);
    foreach ($res['data'] ?? [] as $s) {
        $po = $s['id'];
        $z = zamowienie($s);
        if (!$z['oplacone'] || $z['email'] === '') {
            continue;
        }
        $jest = false;
        foreach ($z['plan'] as $w) {
            if ($w['dzien'] === $jutro && $w['typ'] === 'list') {
                $jest = true;
            }
        }
        if (!$jest) {
            continue;
        }
        $imiona = implode(' i ', array_column($z['dzieci'], 'imie'));
        $tresc = '<p>Psotek przygotował już list na jutro (' . $jutro . ' grudnia) dla: <strong>' . h($imiona) . '</strong>.</p>'
            . '<p>Wydrukuj go wieczorem i połóż w widocznym miejscu, zanim dziecko się obudzi.</p>';
        if (wyslij_mail($z['email'], 'Psotek: list na ' . $jutro . ' grudnia ✉️', szablon_maila('List na jutro czeka', $tresc, 'Otwórz list na jutro', link_listy($z['id'], $jutro)))) {
            $wyslane++;
        }
    }
} while (!empty($res['has_more']));

echo 'wyslane: ' . $wyslane;
