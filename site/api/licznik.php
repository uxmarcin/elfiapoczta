<?php
// Licznik bez ciasteczek: tylko sumy zdarzeń na dzień i źródło ruchu.
// Nie zapisuje IP, user-agenta ani niczego, co wskazuje osobę.
// POST e=<zdarzenie>&z=<źródło>  → 204
// GET ?key=<cron_key>[&dni=14]   → tabela dla właściciela
declare(strict_types=1);

require_once __DIR__ . '/../inc/core.php';

const LICZNIK_ZDARZENIA = ['wejscie', 'cta_imie', 'cta_zamow', 'podglad_imie', 'pakiet', 'formularz_imie', 'zamowienie_start', 'placowki_wejscie', 'placowki_zamowienie'];
const LICZNIK_ZRODLA = ['meta', 'google', 'fb', 'ig', 'inne', 'bezposrednio'];

function licznik_katalog(): ?string
{
    foreach ([dirname(__DIR__, 2) . '/elfia-dane/licznik', __DIR__ . '/../inc/dane/licznik'] as $dir) {
        if (is_dir($dir) || @mkdir($dir, 0700, true)) {
            return $dir;
        }
    }
    return null;
}

$dir = licznik_katalog();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    header('Cache-Control: no-store');
    $e = (string)($_POST['e'] ?? '');
    $z = (string)($_POST['z'] ?? '');
    if ($dir === null || !in_array($e, LICZNIK_ZDARZENIA, true)) {
        http_response_code(204);
        exit;
    }
    if (!in_array($z, LICZNIK_ZRODLA, true)) {
        $z = 'inne';
    }
    $plik = $dir . '/' . date('Y-m-d') . '.json';
    $f = @fopen($plik, 'c+');
    if ($f && flock($f, LOCK_EX)) {
        $dane = json_decode((string)stream_get_contents($f), true) ?: [];
        $dane[$e][$z] = (int)($dane[$e][$z] ?? 0) + 1;
        ftruncate($f, 0);
        rewind($f);
        fwrite($f, json_encode($dane));
        fflush($f);
        flock($f, LOCK_UN);
    }
    if ($f) {
        fclose($f);
    }
    http_response_code(204);
    exit;
}

$klucz = (string)cfg('cron_key', '');
if ($klucz === '' || !hash_equals($klucz, (string)($_GET['key'] ?? ''))) {
    http_response_code(404);
    exit;
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$dni = max(1, min(60, (int)($_GET['dni'] ?? 14)));
$nazwy = [
    'wejscie' => 'Wejścia na stronę', 'cta_imie' => 'Klik: wpisz imię (nagłówek)', 'cta_zamow' => 'Klik: zamawiam',
    'podglad_imie' => 'Wpisane imię w podglądzie', 'pakiet' => 'Wybrany pakiet', 'formularz_imie' => 'Imię w formularzu',
    'zamowienie_start' => 'Przejście do płatności', 'placowki_wejscie' => 'Placówki: wejścia', 'placowki_zamowienie' => 'Placówki: do płatności',
];
echo '<!doctype html><meta name="viewport" content="width=device-width"><title>Licznik</title><style>body{font:14px system-ui;margin:16px}table{border-collapse:collapse}td,th{border:1px solid #ddd;padding:4px 8px;text-align:right}th:first-child,td:first-child{text-align:left}</style>';
echo '<h1>Licznik bez ciasteczek</h1><p>Liczby zdarzeń na dzień (w nawiasie: z reklam Meta). Bez danych osobowych.</p><table><tr><th>Zdarzenie</th>';
$daty = [];
for ($i = 0; $i < $dni; $i++) {
    $daty[] = date('Y-m-d', strtotime("-$i day"));
}
$tab = [];
foreach ($daty as $d) {
    echo '<th>' . substr($d, 5) . '</th>';
    $tab[$d] = ($dir && is_file("$dir/$d.json")) ? (json_decode((string)file_get_contents("$dir/$d.json"), true) ?: []) : [];
}
echo '</tr>';
foreach ($nazwy as $k => $n) {
    echo '<tr><td>' . htmlspecialchars($n) . '</td>';
    foreach ($daty as $d) {
        $w = $tab[$d][$k] ?? [];
        $suma = array_sum($w);
        echo '<td>' . ($suma ? $suma . ' <small>(' . (int)($w['meta'] ?? 0) . ')</small>' : '·') . '</td>';
    }
    echo '</tr>';
}
echo '</table>';
