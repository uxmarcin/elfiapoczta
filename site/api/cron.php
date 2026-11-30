<?php
// Codzienne przypomnienie o liście na jutro. Wywołuje je GitHub Actions o 18:00.
declare(strict_types=1);

require_once __DIR__ . '/../inc/core.php';
require_once __DIR__ . '/../inc/maile.php';

$klucz = (string)cfg('cron_key', '');
if ($klucz === '' || !hash_equals($klucz, (string)($_GET['key'] ?? ''))) {
    http_response_code(403);
    exit('forbidden');
}

$jutro = dzien_grudnia(time() + 86400);
if ($jutro < 1 || $jutro > 37) {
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
            if ($w['dzien'] === $jutro) {
                $jest = true;
            }
        }
        if (!$jest) {
            continue;
        }
        [$temat, $html] = mail_przypomnienie($z, $jutro);
        if (wyslij_mail($z['email'], $temat, $html)) {
            $wyslane++;
        }
    }
} while (!empty($res['has_more']));

echo 'wyslane: ' . $wyslane;
