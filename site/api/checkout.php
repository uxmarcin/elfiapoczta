<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/core.php';

function wroc_z_bledem(string $msg): void
{
    header('Location: ../?blad=' . rawurlencode($msg) . '#zamow', true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ../#zamow', true, 303);
    exit;
}

$dzis = dzien_grudnia(time());
$liczba = max(0, min((int)($_POST['liczba'] ?? 0), max_listow($dzis)));
$swieta = !empty($_POST['swieta']) && swieta_dostepne($dzis);
$magia = !empty($_POST['magia']) && $liczba > 0;
if ($dzis > 36) {
    wroc_z_bledem('Psotek odpoczywa już po świętach. Zapraszamy w listopadzie!');
}
if ($liczba === 0 && !$swieta) {
    wroc_z_bledem('Wybierz liczbę listów albo listy świąteczne.');
}
if (empty($_POST['zgoda'])) {
    wroc_z_bledem('Zaznacz zgodę na natychmiastowe dostarczenie listów.');
}

$czysc = function ($v, int $max): string {
    $v = trim(preg_replace('/\s+/u', ' ', (string)$v));
    $v = str_replace(['{', '}', '|', '<', '>'], '', $v);
    return mb_substr($v, 0, $max);
};

$meta = ['liczba' => (string)$liczba, 'swieta' => $swieta ? '1' : '0', 'magia' => $magia ? '1' : '0', 'zgoda_tresc_cyfrowa' => 'tak'];
$dzieci = 0;
for ($i = 1; $i <= 3; $i++) {
    $imie = $czysc($_POST["c{$i}_imie"] ?? '', 30);
    if ($imie === '') {
        continue;
    }
    $dzieci++;
    $meta["c{$dzieci}_imie"] = $imie;
    $meta["c{$dzieci}_wolacz"] = $czysc($_POST["c{$i}_wolacz"] ?? '', 30) ?: $imie;
    $meta["c{$dzieci}_plec"] = (($_POST["c{$i}_plec"] ?? 'c') === 's') ? 's' : 'c';
    foreach (['o1', 'o2', 'o3'] as $o) {
        $meta["c{$dzieci}_{$o}"] = $czysc($_POST["c{$i}_{$o}"] ?? '', 140);
    }
}
if ($dzieci === 0) {
    wroc_z_bledem('Wpisz imię dziecka.');
}

$site = rtrim((string)cfg('site_url', ''), '/');
$params = [
    'mode' => 'payment',
    'locale' => 'pl',
    'success_url' => $site . '/sukces.php?id={CHECKOUT_SESSION_ID}',
    'cancel_url' => $site . '/#zamow',
    'billing_address_collection' => 'auto',
    'metadata' => $meta,
    'payment_intent_data' => ['metadata' => ['zamowienie' => nazwa_zamowienia($liczba, $swieta, $magia)]],
];
$pozycja = function (string $nazwa, int $kwota, int $ilosc = 1, string $opis = ''): array {
    $pd = ['name' => $nazwa];
    if ($opis !== '') {
        $pd['description'] = $opis;
    }
    return ['quantity' => $ilosc, 'price_data' => ['currency' => 'pln', 'unit_amount' => $kwota, 'product_data' => $pd]];
};
$pozycje = [];
if ($liczba > 0) {
    $pozycje[] = $pozycja('Listy od Psotka: ' . nazwa_zamowienia($liczba, false, false), cena_listow($liczba), 1, 'Spersonalizowane listy od elfa do druku dla: ' . $meta['c1_imie']);
}
if ($swieta) {
    $pozycje[] = $pozycja('Listy świąteczne od Psotka (25 i 26 grudnia, Sylwester, Trzech Króli)', $liczba > 0 ? CENA_SWIETA_DODATEK : CENA_SWIETA_OSOBNO);
}
if ($magia) {
    $pozycje[] = $pozycja('Piosenka od Mikołaja z imieniem dziecka i gra wigilijna', CENA_MAGIA);
}
if ($dzieci > 1) {
    $pozycje[] = $pozycja('Listy dla rodzeństwa', CENA_RODZENSTWO, $dzieci - 1);
}
$params['line_items'] = $pozycje;

try {
    $s = stripe('POST', 'checkout/sessions', $params);
} catch (Throwable $e) {
    error_log('[elfiapoczta] checkout: ' . $e->getMessage());
    wroc_z_bledem('Nie udało się otworzyć płatności. Spróbuj ponownie za chwilę.');
}

header('Location: ' . $s['url'], true, 303);
