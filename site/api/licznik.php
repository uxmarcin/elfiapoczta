<?php
// Licznik bez ciasteczek: tylko sumy zdarzeń na dzień i źródło ruchu.
// Nie zapisuje IP, user-agenta ani niczego, co wskazuje osobę.
// POST e=<zdarzenie>&z=<źródło>  → 204
// GET ?key=<cron_key>[&dni=14]   → tabela dla właściciela
declare(strict_types=1);

require_once __DIR__ . '/../inc/core.php';

const LICZNIK_ZDARZENIA = ['wejscie', 'cta_imie', 'cta_zamow', 'podglad_imie', 'pakiet', 'formularz_imie', 'zamowienie_start', 'placowki_wejscie', 'placowki_zamowienie'];
const LICZNIK_ZRODLA = ['meta', 'google', 'wp', 'fb', 'ig', 'inne', 'bezposrednio'];

function licznik_katalog(): ?string
{
    foreach ([dirname(__DIR__, 2) . '/elfia-dane/licznik', __DIR__ . '/../inc/dane/licznik', sys_get_temp_dir() . '/elfia-licznik'] as $dir) {
        if ((is_dir($dir) || @mkdir($dir, 0700, true)) && is_writable($dir)) {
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
    // „Kto jest teraz na stronie”: co 30 s strona wysyła sygnał z losowym numerem wczytania (trzymanym tylko w pamięci karty)
    if ($e === 'ping' && $dir !== null) {
        $id = preg_replace('/[^a-z0-9]/', '', (string)($_POST['i'] ?? ''));
        $str = in_array($_POST['p'] ?? '', ['glowna', 'placowki', 'inne'], true) ? $_POST['p'] : 'inne';
        if (strlen($id) >= 8 && strlen($id) <= 24) {
            $f = @fopen($dir . '/teraz.json', 'c+');
            if ($f && flock($f, LOCK_EX)) {
                $t = time();
                $dane = json_decode((string)stream_get_contents($f), true) ?: [];
                $dane = array_filter($dane, fn($w) => is_array($w) && $t - (int)$w[0] < 120);
                if (count($dane) < 5000) {
                    $dane[$id] = [$t, $str, in_array($z, LICZNIK_ZRODLA, true) ? $z : 'inne'];
                }
                ftruncate($f, 0); rewind($f); fwrite($f, json_encode($dane)); fflush($f); flock($f, LOCK_UN);
            }
            if ($f) { fclose($f); }
        }
        http_response_code(204);
        exit;
    }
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

$klucz = (string)(cfg('panel_key', '') ?: cfg('cron_key', ''));
if ($klucz === '' || !hash_equals($klucz, (string)($_GET['key'] ?? ''))) {
    // Bez klucza: prosty formularz zamiast pustej strony
    http_response_code(isset($_GET['key']) ? 403 : 200);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex');
    $zly = isset($_GET['key']) ? '<p style="color:#A52A2A">Ten klucz nie pasuje. Sprawdź, czy to ten z sekretu PANEL_KEY (albo CRON_KEY) na GitHubie.</p>' : '';
    echo '<!doctype html><meta name="viewport" content="width=device-width"><meta name="robots" content="noindex"><title>Panel</title><body style="font:16px system-ui;margin:24px"><h1>Panel Elfiej Poczty</h1>' . $zly . ($klucz === '' ? '<p>Panel nie ma jeszcze ustawionego klucza.</p>' : '') . '<form method="get"><input type="password" name="key" placeholder="Klucz panelu" autofocus style="font-size:18px;padding:10px;width:260px"> <button style="font-size:18px;padding:10px 16px">Wejdź</button></form>';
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
$teraz = [];
if ($dir && is_file("$dir/teraz.json")) {
    $t = time();
    foreach (json_decode((string)file_get_contents("$dir/teraz.json"), true) ?: [] as $w) {
        if (is_array($w) && $t - (int)$w[0] <= 75) { $teraz[] = $w; }
    }
}
$ileStr = static fn(string $s) => count(array_filter($teraz, fn($w) => $w[1] === $s));
$ileZr = static fn(string $s) => count(array_filter($teraz, fn($w) => $w[2] === $s));
echo '<meta http-equiv="refresh" content="20"><style>.teraz{display:inline-block;padding:16px 22px;border-radius:14px;background:#F4FAF2;border:2px solid #2F6B3F;margin:4px 0 18px}.teraz b{font-size:44px;color:#2F6B3F;display:block;line-height:1}.teraz small{color:#555}</style>';
echo '<div class="teraz"><small>Teraz na stronie (ostatnia minuta)</small><b>' . count($teraz) . '</b><small>strona główna: ' . $ileStr('glowna') . ' · przedszkola: ' . $ileStr('placowki') . ' · z reklam Meta: ' . $ileZr('meta') . ' · z Google: ' . $ileZr('google') . ' · z WP: ' . $ileZr('wp') . '</small></div><p><small>Odświeża się samo co 20 sekund.</small></p>';
$diag = $dir === null ? '<p style="color:#A52A2A"><b>Błąd zapisu:</b> serwer nie pozwala zapisać danych licznika w żadnym katalogu.</p>'
    : '<p><small>Dane zapisują się w: ' . htmlspecialchars(basename(dirname($dir)) . '/' . basename($dir)) . ' · plików z dniami: ' . count(glob($dir . '/20*.json') ?: []) . '</small></p>';
echo $diag;
echo '<h1>Licznik bez ciasteczek</h1><p>Liczby zdarzeń na dzień (w nawiasie: M = Meta, G = Google, WP = Wirtualna Polska). Bez danych osobowych.</p><table><tr><th>Zdarzenie</th>';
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
        echo '<td>' . ($suma ? $suma . ' <small>(M ' . (int)($w['meta'] ?? 0) . ' · G ' . (int)($w['google'] ?? 0) . ' · WP ' . (int)($w['wp'] ?? 0) . ')</small>' : '·') . '</td>';
    }
    echo '</tr>';
}
echo '</table>';
