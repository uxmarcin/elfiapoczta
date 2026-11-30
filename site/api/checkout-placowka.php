<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/core.php';

function wroc_z_bledem(string $msg): void
{
    header('Location: ../dla-placowek.html?blad=' . rawurlencode($msg) . '#zamow', true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ../dla-placowek.html#zamow', true, 303);
    exit;
}

$dzis = dzien_grudnia(time());
$max = max_listow($dzis);
if ($dzis > 24 || $max === 0) {
    wroc_z_bledem('Listy adwentowe dla placówek można zamawiać do 24 grudnia. Zapraszamy w przyszłym roku!');
}
$liczba = max(1, min((int)($_POST['liczba'] ?? 0), $max));
$wariant = ($_POST['wariant'] ?? '') === 'imienne' ? 'imienne' : 'grupa';
if (empty($_POST['zgoda'])) {
    wroc_z_bledem('Zaznacz akceptację regulaminu i zgodę na natychmiastowe dostarczenie listów.');
}

$czysc = function ($v, int $max): string {
    $v = trim(preg_replace('/\s+/u', ' ', (string)$v));
    $v = str_replace(['{', '}', '|', '<', '>', '~', ';'], '', $v);
    return mb_substr($v, 0, $max);
};

$placowka = $czysc($_POST['placowka'] ?? '', 90);
if ($placowka === '') {
    wroc_z_bledem('Wpisz nazwę placówki.');
}

$meta = ['typ' => 'placowka', 'wariant' => $wariant, 'liczba' => (string)$liczba, 'swieta' => '0', 'magia' => '0', 'zgoda_tresc_cyfrowa' => 'tak', 'placowka' => $placowka];
$wpisy = [];
$grupy = [];
$pozycje = [];
$baza = rtrim((string)cfg('site_url', 'https://elfiapoczta.pl'), '/') . '/assets/img/stripe/';
$pozycja = fn(string $nazwa, int $kwota, int $ilosc, string $opis, string $obraz) => ['quantity' => $ilosc, 'price_data' => ['currency' => 'pln', 'unit_amount' => $kwota,
    'product_data' => ['name' => $nazwa, 'description' => $opis, 'images' => [$baza . $obraz]]]];
$slowo = fn(int $n) => $n === 1 ? 'list' : (in_array($n % 10, [2, 3, 4], true) && !in_array($n % 100, [12, 13, 14], true) ? 'listy' : 'listów');

if ($wariant === 'grupa') {
    $nazwy = (array)($_POST['grupa'] ?? []);
    foreach (array_slice($nazwy, 0, PLAC_MAX_GRUP) as $gi => $n) {
        $n = $czysc($n, 30);
        $cudz = '/^[\s"\'„”“«»]+|[\s"\'„”“«»]+$/u';
        $n = preg_replace($cudz, '', preg_replace('/^grupa\s+/iu', '', preg_replace($cudz, '', $n)));   // „grupa Biedronki” → Biedronki
        if ($n === '') { continue; }
        $g = count($grupy);
        $grupy[] = $n;
        foreach (['c', 's'] as $pl) {
            foreach (imiona_z_tekstu((string)($_POST['dzieci'][$gi][$pl] ?? ''), 60) as $imie) {
                $wpisy[] = [$g, trim(explode('/', $imie)[0]), wolacz_imienia($imie, $pl), $pl];
            }
        }
    }
    if (!$grupy) {
        wroc_z_bledem('Wpisz nazwę co najmniej jednej grupy, np. „Biedronki”.');
    }
    $opis = $liczba . ' ' . $slowo($liczba) . ' do całej grupy, imienne certyfikaty, ilustracje do druku';
    $pozycje[] = $pozycja('Listy od Psotka dla grupy „' . $grupy[0] . '”', cena_grupy($liczba), 1, $opis, 'listy.jpg');
    if (count($grupy) > 1) {
        $pozycje[] = $pozycja('Kolejne grupy (25% taniej): ' . implode(', ', array_slice($grupy, 1)), cena_kolejnej_grupy($liczba), count($grupy) - 1, $opis, 'rodzenstwo.jpg');
    }
} else {
    foreach (['c' => 'dziewczynki', 's' => 'chlopcy'] as $pl => $pole) {
        foreach (imiona_z_tekstu((string)($_POST[$pole] ?? '')) as $imie) {
            $czyste = trim(explode('/', $imie)[0]);
            $wpisy[] = [0, $czyste, wolacz_imienia($imie, $pl), $pl];
        }
    }
    if (count($wpisy) < PLAC_MIN_IMIENNE) {
        wroc_z_bledem('Listy imienne hurtem zamawia się dla co najmniej ' . PLAC_MIN_IMIENNE . ' dzieci. Dla mniejszej liczby skorzystaj z zamówienia dla rodziców.');
    }
    $grupy = [$czysc($_POST['grupa_imienne'] ?? '', 30) ?: 'Grupa'];
    $pozycje[] = $pozycja('Listy imienne od Psotka: ' . $liczba . ' ' . $slowo($liczba) . ' dla jednego dziecka', cena_imienna_hurt($liczba), count($wpisy),
        'Każde dziecko dostaje własne listy ze swoim imieniem, ilustracje i certyfikat', 'listy.jpg');
}

$meta['grupy'] = mb_substr(implode(';', $grupy), 0, 480);
// Faktura dla jednostek samorządu: nabywca (np. gmina) i odbiorca (placówka)
if (!empty($_POST['fv_jst'])) {
    $fv = static fn(string $k): string => mb_substr(trim(preg_replace('/[ \t]+/u', ' ', str_replace(["\r\n", "\r", "\n"], ' | ', strip_tags((string)($_POST[$k] ?? ''))))), 0, 240);
    $nab = $fv('fv_nabywca'); $odb = $fv('fv_odbiorca');
    if ($nab === '' || $odb === '') {
        wroc_z_bledem('Wpiszcie dane nabywcy i odbiorcy do faktury albo odznaczcie to pole.');
    }
    $meta['fv_nabywca'] = $nab;
    $meta['fv_odbiorca'] = $odb;
}
$pak = pakuj_dzieci($wpisy);
if (count($meta) + count($pak) > 48) {
    wroc_z_bledem('Za długa lista dzieci w jednym zamówieniu. Podziel zamówienie na dwa.');
}
$meta += $pak;

if (($_COOKIE['elfia_zgoda'] ?? '') === 'tak' && count($meta) <= 46) {
    $ip = trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? ''))[0]);
    $meta['meta'] = substr(($_COOKIE['_fbp'] ?? '') . '|' . ($_COOKIE['_fbc'] ?? '') . '|' . $ip, 0, 480);
    $meta['meta_ua'] = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 480);
}

$site = rtrim((string)cfg('site_url', ''), '/');
$params = [
    'mode' => 'payment',
    'locale' => 'pl',
    'success_url' => $site . '/sukces.php?id={CHECKOUT_SESSION_ID}',
    'cancel_url' => $site . '/dla-placowek.html#zamow',
    'billing_address_collection' => 'required',
    'tax_id_collection' => ['enabled' => 'true'],
    'customer_creation' => 'always',
    'metadata' => $meta,
    'line_items' => $pozycje,
    'custom_text' => [
        'submit' => ['message' => 'Listy otrzymasz od razu po płatności: na ekranie i mailem. Fakturę VAT na NIP placówki wystawimy w KSeF i wyślemy mailem.'],
    ],
    'payment_intent_data' => ['metadata' => ['zamowienie' => 'Placówka: ' . $placowka . ' (' . $wariant . ')']],
];

try {
    $s = stripe('POST', 'checkout/sessions', $params);
} catch (Throwable $e) {
    error_log('[elfiapoczta] checkout-placowka: ' . $e->getMessage());
    wroc_z_bledem('Nie udało się otworzyć płatności. Spróbuj ponownie za chwilę.');
}

header('Location: ' . $s['url'], true, 303);
