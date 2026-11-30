<?php
// Płatność za „Dokończ Adwent”: nowa sesja Stripe z danymi dzieci z pierwszego zamówienia.
declare(strict_types=1);

require_once __DIR__ . '/../inc/core.php';

$id = (string)($_POST['id'] ?? '');
$t = (string)($_POST['t'] ?? '');
$wroc = function (string $msg) use ($id, $t): void {
    header('Location: ../dokup.php?id=' . rawurlencode($id) . '&t=' . rawurlencode($t) . '&blad=' . rawurlencode($msg), true, 303);
    exit;
};
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $id === '' || !hash_equals(podpis($id), $t)) {
    header('Location: ../', true, 303);
    exit;
}
if (empty($_POST['zgoda'])) {
    $wroc('Zaznacz zgodę na natychmiastowe dostarczenie listów.');
}

try {
    $s = stripe('GET', 'checkout/sessions/' . rawurlencode($id));
} catch (Throwable $e) {
    $wroc('Nie udało się wczytać zamówienia. Spróbuj ponownie za chwilę.');
}
$z = zamowienie($s);
$k = $z['oplacone'] ? kontynuacja($z) : null;
if (!$k) {
    $wroc('Tego zamówienia nie da się już przedłużyć.');
}

// Dane dzieci przepisujemy z pierwszego zamówienia; nowe listy zaczynają się dzień po ostatnim.
$meta = ['liczba' => (string)$k['liczba'], 'od' => (string)$k['od'], 'swieta' => '0', 'magia' => ($z['magia'] ? '0' : '1'), 'zgoda_tresc_cyfrowa' => 'tak', 'kont' => substr($id, 0, 200)];
foreach ($z['meta'] as $klucz => $w) {
    if (preg_match('/^c\d+_(imie|wolacz|plec|o1|o2|o3)$/', (string)$klucz)) {
        $meta[$klucz] = (string)$w;
    }
}
$imie = (string)($z['meta']['c1_imie'] ?? '');
$site = rtrim((string)cfg('site_url', ''), '/');
$slowo = $k['liczba'] === 1 ? 'list' : (in_array($k['liczba'] % 10, [2, 3, 4], true) && !in_array($k['liczba'] % 100, [12, 13, 14], true) ? 'listy' : 'listów');
$params = [
    'mode' => 'payment',
    'locale' => 'pl',
    'success_url' => $site . '/sukces.php?id={CHECKOUT_SESSION_ID}',
    'cancel_url' => link_dokup($id),
    'metadata' => $meta,
    'line_items' => [[
        'quantity' => 1,
        'price_data' => [
            'currency' => 'pln',
            'unit_amount' => $k['kwota'],
            'product_data' => [
                'name' => 'Listy od Psotka: dalszy ciąg do Wigilii (' . $k['liczba'] . ' ' . $slowo . ' od ' . data_listu($k['od']) . ')',
                'description' => 'Dopłata do całego Adwentu' . ($imie !== '' ? ' · Dla: ' . $imie : ''),
                'images' => [$site . '/assets/img/stripe/listy.jpg'],
            ],
        ],
    ]],
    'custom_text' => ['submit' => ['message' => 'Psotek pisze dalej od ' . data_listu($k['od']) . ' rano. Nowe listy dostaniesz od razu po płatności.']],
    'payment_intent_data' => ['metadata' => ['zamowienie' => 'Dalszy ciąg do Wigilii (' . $id . ')']],
];
if ($z['customer'] !== '') {
    $params['customer'] = $z['customer'];
} elseif ($z['email'] !== '') {
    $params['customer_email'] = $z['email'];
    $params['customer_creation'] = 'always';
}

try {
    $n = stripe('POST', 'checkout/sessions', $params);
} catch (Throwable $e) {
    error_log('[elfiapoczta] dokup: ' . $e->getMessage());
    $wroc('Nie udało się otworzyć płatności. Spróbuj ponownie za chwilę.');
}
header('Location: ' . $n['url'], true, 303);
