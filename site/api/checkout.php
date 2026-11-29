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

$pakiet = (string)($_POST['pakiet'] ?? 'adwent');
if (!isset(PAKIETY[$pakiet])) {
    wroc_z_bledem('Wybierz pakiet.');
}
if (dzien_grudnia(time()) >= 24) {
    wroc_z_bledem('Psotek wyruszył już z Mikołajem w trasę. Zapraszamy za rok!');
}
if (empty($_POST['zgoda'])) {
    wroc_z_bledem('Zaznacz zgodę na natychmiastowe dostarczenie listów.');
}

$czysc = function ($v, int $max): string {
    $v = trim(preg_replace('/\s+/u', ' ', (string)$v));
    $v = str_replace(['{', '}', '|', '<', '>'], '', $v);
    return mb_substr($v, 0, $max);
};

$meta = ['pakiet' => $pakiet, 'zgoda_tresc_cyfrowa' => 'tak'];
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
    'line_items' => [[
        'quantity' => 1,
        'price_data' => [
            'currency' => 'pln',
            'unit_amount' => PAKIETY[$pakiet]['cena'],
            'product_data' => [
                'name' => 'Listy od Psotka – ' . PAKIETY[$pakiet]['nazwa'],
                'description' => 'Spersonalizowane listy od elfa do druku (PDF) dla: ' . $meta['c1_imie'],
            ],
        ],
    ]],
    'metadata' => $meta,
    'payment_intent_data' => ['metadata' => ['pakiet' => $pakiet]],
];
if ($dzieci > 1) {
    $params['line_items'][] = [
        'quantity' => $dzieci - 1,
        'price_data' => [
            'currency' => 'pln',
            'unit_amount' => CENA_RODZENSTWO,
            'product_data' => ['name' => 'Listy dla rodzeństwa'],
        ],
    ];
}

try {
    $s = stripe('POST', 'checkout/sessions', $params);
} catch (Throwable $e) {
    error_log('[elfiapoczta] checkout: ' . $e->getMessage());
    wroc_z_bledem('Nie udało się otworzyć płatności. Spróbuj ponownie za chwilę.');
}

header('Location: ' . $s['url'], true, 303);
