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
$od = dzien_startu(time());                 // każda seria zaczyna się jutro rano
$maks = max_od($od);
$liczba = max($maks > 0 ? 1 : 0, min((int)($_POST['liczba'] ?? 0), $maks));
$swieta = !empty($_POST['swieta']) && swieta_dostepne($dzis);
$magia = !empty($_POST['magia']) && $dzis <= 24;
if ($liczba > 0 && $liczba >= $maks && $dzis <= 24) {
    $magia = true; // cały Adwent: gra wigilijna w cenie
}
if ($dzis > 36) {
    wroc_z_bledem('Psotek odpoczywa już po świętach. Zapraszamy w listopadzie!');
}
if ($liczba === 0 && !$swieta && !$magia) {
    wroc_z_bledem('Wybierz liczbę listów, listy świąteczne albo grę wigilijną.');
}
if (empty($_POST['zgoda'])) {
    wroc_z_bledem('Zaznacz zgodę na natychmiastowe dostarczenie listów.');
}

$czysc = function ($v, int $max): string {
    $v = trim(preg_replace('/\s+/u', ' ', (string)$v));
    $v = str_replace(['{', '}', '|', '<', '>'], '', $v);
    return mb_substr($v, 0, $max);
};

$meta = ['liczba' => (string)$liczba, 'od' => (string)$od, 'swieta' => $swieta ? '1' : '0', 'magia' => $magia ? '1' : '0', 'zgoda_tresc_cyfrowa' => 'tak'];
$dzieci = 0;
for ($i = 1; $i <= MAX_DZIECI; $i++) {
    $imie = $czysc($_POST["c{$i}_imie"] ?? '', 30);
    if ($imie === '') {
        continue;
    }
    $dzieci++;
    $wolacz = $czysc($_POST["c{$i}_wolacz"] ?? '', 30);
    if (str_contains($imie, '/')) {          // zapis „Zosia/Zosiu”: imię przed ukośnikiem, wołacz po nim
        [$imie, $poUkosniku] = array_map('trim', explode('/', $imie, 2));
        $wolacz = $wolacz !== '' ? $wolacz : $poUkosniku;
        if ($imie === '') { $imie = $poUkosniku; }
    }
    $meta["c{$dzieci}_imie"] = $imie;
    $meta["c{$dzieci}_wolacz"] = $wolacz ?: $imie;
    $meta["c{$dzieci}_plec"] = (($_POST["c{$i}_plec"] ?? 'c') === 's') ? 's' : 'c';
    foreach (['o1', 'o2', 'o3'] as $o) {
        $meta["c{$dzieci}_{$o}"] = $czysc($_POST["c{$i}_{$o}"] ?? '', 140);
    }
}
if ($dzieci === 0) {
    wroc_z_bledem('Wpisz imię dziecka.');
}

if (($_COOKIE['elfia_zgoda'] ?? '') === 'tak') {
    $ip = (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
    $ip = trim(explode(',', $ip)[0]);
    $meta['meta'] = substr(($_COOKIE['_fbp'] ?? '') . '|' . ($_COOKIE['_fbc'] ?? '') . '|' . $ip, 0, 480);
    $meta['meta_ua'] = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 480);
}

$site = rtrim((string)cfg('site_url', ''), '/');
$params = [
    'mode' => 'payment',
    'locale' => 'pl',
    'success_url' => $site . '/sukces.php?id={CHECKOUT_SESSION_ID}',
    'cancel_url' => $site . '/#zamow',
    'billing_address_collection' => 'auto',
    'tax_id_collection' => ['enabled' => 'true'],
    'customer_creation' => 'always',
    'allow_promotion_codes' => 'true', // kody tworzone w Stripe (np. prezent 100% dla znajomych)
    'metadata' => $meta,
    'custom_text' => [
        'submit' => ['message' => ($liczba > 0 ? 'Pierwszy list na ' . data_listu($od) . ' rano. ' : '') . 'Listy otrzymasz od razu po płatności: na ekranie i mailem. Co wieczór o 18:00 przypomnimy Ci o liście na jutro.'],
    ],
    'payment_intent_data' => ['metadata' => ['zamowienie' => nazwa_zamowienia($liczba, $swieta, $magia, $od)]],
];
$pozycja = function (string $nazwa, int $kwota, int $ilosc = 1, string $opis = ''): array {
    $pd = ['name' => $nazwa];
    $baza = rtrim((string)cfg('site_url', 'https://elfiapoczta.pl'), '/') . '/assets/img/stripe/';
    $obraz = 'listy.jpg';
    if (stripos($nazwa, 'gra') === 0) { $obraz = 'gra.jpg'; }
    elseif (stripos($nazwa, 'świąteczne') !== false || stripos($nazwa, 'Magiczne') !== false) { $obraz = 'swieta.jpg'; }
    elseif (stripos($nazwa, 'rodzeństwa') !== false) { $obraz = 'rodzenstwo.jpg'; }
    $pd['images'] = [$baza . $obraz];
    if ($opis !== '') {
        $pd['description'] = $opis;
    }
    return ['quantity' => $ilosc, 'price_data' => ['currency' => 'pln', 'unit_amount' => $kwota, 'product_data' => $pd]];
};
$pozycje = [];
foreach (wycena($liczba, $swieta, $magia, $dzieci, $dzis, $od) as [$nazwa, $kwota, $ilosc]) {
    if ($kwota > 0) { // pozycje gratis zapisujemy tylko w metadanych (swieta = 1)
        $pozycje[] = $pozycja($nazwa, $kwota, $ilosc, $nazwa === 'Listy dla rodzeństwa' ? '' : 'Dla: ' . $meta['c1_imie']);
    }
}
$params['line_items'] = $pozycje;

try {
    $s = stripe('POST', 'checkout/sessions', $params);
} catch (Throwable $e) {
    error_log('[elfiapoczta] checkout: ' . $e->getMessage());
    wroc_z_bledem('Nie udało się otworzyć płatności. Spróbuj ponownie za chwilę.');
}

header('Location: ' . $s['url'], true, 303);
