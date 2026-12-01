<?php
// Elfia Poczta – wspólne funkcje (Stripe, zamówienia, linki, maile).
// Bez zewnętrznych bibliotek: wystarczy PHP 7.4+ z rozszerzeniem curl.

declare(strict_types=1);

date_default_timezone_set('Europe/Warsaw');

function cfg(string $key, $default = null)
{
    static $c = null;
    if ($c === null) {
        $file = __DIR__ . '/config.php';
        $c = is_file($file) ? (require $file) : [];
    }
    return (isset($c[$key]) && $c[$key] !== '') ? $c[$key] : $default;
}

// Ceny w groszach. Listy: 15 zł zestaw startowy + 2,08 zł za list, zaokrąglone do pełnych złotych minus 1 gr (x,99).
const CENA_START = 1500;
const CENA_ZA_LIST = 208;
const CENA_SWIETA_DODATEK = 499;    // listy świąteczne do zakupu z listami adwentowymi
const CENA_SWIETA_OSOBNO = 1500;    // same listy świąteczne (np. po Wigilii)
const CENA_MAGIA = 499;             // gra wigilijna „Wigilijne śledztwo Psotka” dokupiona do listów
const CENA_MAGIA_OSOBNO = 999;      // sama gra wigilijna
const CENA_PAKIET_MAGICZNY = 2200;  // listy świąteczne + gra razem (zamiast 30 zł)
const BONUS_SWIETA_DO = 6;
const MAX_DZIECI = 7; // limit metadanych Stripe: 50 kluczy (4 + 6 na dziecko)          // do 6 grudnia listy świąteczne gratis przy zakupie listów
const DNI_SWIETA = [25, 26, 31, 37]; // 37 = 6 stycznia (31 + 6)

function cena_listow(int $n): int
{
    return $n <= 0 ? 0 : (int)(round((CENA_START + CENA_ZA_LIST * $n) / 100) * 100) - 1;
}

/** Dopłata za każde kolejne dziecko: stałe 9,99 zł, niezależnie od liczby listów. */
function cena_rodzenstwa(int $n): int
{
    return 999;
}

/**
 * Pozycje zamówienia: [[nazwa, kwota_w_groszach, ilość], ...]. Kwota 0 = gratis.
 */
function wycena(int $liczba, bool $swieta, bool $magia, int $dzieci, int $dzis, ?int $od = null): array
{
    $poz = [];
    if ($liczba > 0) {
        $poz[] = ['Listy od Psotka: ' . nazwa_zamowienia($liczba, false, false, $od), cena_listow($liczba), 1];
    }
    // listy świąteczne gratis do 6 grudnia tylko przy listach aż do Wigilii
    $bonus = $swieta && $liczba > 0 && $dzis <= BONUS_SWIETA_DO && ($od === null || $liczba >= max_od($od));
    if (false) { // pakiet Magiczne Święta wycofany (gra 9,99 zł + listy świąteczne 10 zł osobno)
    } else {
        if ($swieta) {
            $poz[] = ['Listy świąteczne od Psotka (25 i 26 grudnia, Sylwester, Trzech Króli)' . ($bonus ? ' – gratis do 6 grudnia' : ''), $bonus ? 0 : ($liczba > 0 ? CENA_SWIETA_DODATEK : CENA_SWIETA_OSOBNO), 1];
        }
        if ($magia) {
            $pelny = $liczba > 0 && $od !== null && $liczba >= max_od($od); // cały Adwent: gra w cenie
            $poz[] = ['Gra wigilijna: Wigilijne śledztwo Psotka (do druku)' . ($pelny ? ', za darmo przy zakupie pakietu „Adwent”' : ''), $pelny ? 0 : ($liczba > 0 ? CENA_MAGIA : CENA_MAGIA_OSOBNO), 1];
        }
    }
    if ($dzieci > 1) {
        $poz[] = ['Listy dla rodzeństwa', cena_rodzenstwa($liczba), $dzieci - 1];
    }
    return $poz;
}

/**
 * Pierwszy dzień listów przy zakupie w chwili $ts: zawsze jutro rano.
 * Zakup do 5:00 liczy się jako zakup z poprzedniego dnia (nocny zakup nie przesuwa startu).
 */
function dzien_startu(int $ts): int
{
    $d = dzien_grudnia($ts - 5 * 3600);
    if ($d >= 99) { return 99; }
    if (dzien_grudnia($ts) === 24) { return 24; } // w Wigilię rano: jeszcze list na dziś, przed kolacją
    return max(1, $d + 1);
}

/** Ile listów adwentowych zmieści się od dnia $od do Wigilii. */
function max_od(int $od): int
{
    return $od <= 24 ? 25 - $od : 0;
}

/** Ile listów adwentowych da się jeszcze kupić danego dnia (ostatni zawsze 24 grudnia). */
function max_listow(int $dzien): int
{
    $od = max(1, $dzien);
    return $od <= 24 ? 24 - $od + 1 : 0;
}

/** Czy da się jeszcze kupić listy świąteczne (do 5 stycznia włącznie). */
function swieta_dostepne(int $dzien): bool
{
    return $dzien <= 36;
}

/** Podpis daty listu: 1–31 to grudzień, 32+ to styczeń kolejnego roku. */
function data_listu(int $dzien): string
{
    return $dzien > 31 ? ($dzien - 31) . ' stycznia' : $dzien . ' grudnia';
}

const CENA_RODZENSTWO = 999;
const ROK = 2026;

function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Wywołanie API Stripe (form-encoded), zwraca zdekodowany JSON. */
function stripe(string $method, string $path, array $params = []): array
{
    $key = cfg('stripe_secret');
    if (!$key) {
        throw new RuntimeException('Brak klucza Stripe w config.php');
    }
    $url = 'https://api.stripe.com/v1/' . ltrim($path, '/');
    $ch = curl_init();
    // Stripe przyjmuje wartości logiczne tylko jako tekst „true”/„false” (http_build_query zamienia true na „1”)
    array_walk_recursive($params, function (&$v) { if (is_bool($v)) { $v = $v ? 'true' : 'false'; } });
    $body = http_build_query($params);
    if ($method === 'GET' && $body !== '') {
        $url .= (strpos($url, '?') === false ? '?' : '&') . $body;
    }
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $key . ':',
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Stripe-Version: 2024-06-20'],
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($res === false) {
        throw new RuntimeException('Stripe: ' . $err);
    }
    $data = json_decode($res, true) ?: [];
    if ($code >= 400) {
        $msg = $data['error']['message'] ?? ('HTTP ' . $code);
        throw new RuntimeException('Stripe: ' . $msg);
    }
    return $data;
}

/** Podpis linku do listów, żeby nikt nie zgadł cudzego zamówienia. */
function podpis(string $sessionId): string
{
    return substr(hash_hmac('sha256', $sessionId, (string)cfg('app_secret', 'zmien-mnie')), 0, 24);
}

/**
 * Dalszy ciąg krótszej serii aż do Wigilii („Dokończ Adwent”): od dnia po ostatnim liście (nie wcześniej niż jutro).
 * Dopłata = cena wszystkich listów (kupione + nowe) minus cena kupionych, więc tydzień + dopłata = cały Adwent.
 * Zwraca ['od' => int, 'liczba' => int, 'kwota' => grosze] albo null, gdy nie ma czego przedłużać.
 */
function kontynuacja(array $z, ?int $ts = null): ?array
{
    if (!empty($z['placowka']) || $z['od'] === null || (int)$z['liczba'] <= 0) {
        return null;
    }
    $ostatni = 0;
    foreach ($z['plan'] as $w) {
        if ($w['dzien'] !== null && $w['dzien'] <= 24) {
            $ostatni = max($ostatni, (int)$w['dzien']);
        }
    }
    if ($ostatni === 0 || $ostatni >= 24) {
        return null;
    }
    $od = max($ostatni + 1, dzien_startu($ts ?? time()));
    $k = max_od($od);
    if ($k <= 0) {
        return null;
    }
    $n = (int)$z['liczba'];
    return ['od' => $od, 'liczba' => $k, 'kwota' => max(100, cena_listow($n + $k) - cena_listow($n))];
}

function link_dokup(string $sessionId): string
{
    return rtrim((string)cfg('site_url', ''), '/') . '/dokup.php?id=' . urlencode($sessionId) . '&t=' . podpis($sessionId);
}

function link_listy(string $sessionId, ?int $dzien = null): string
{
    $url = rtrim((string)cfg('site_url', ''), '/') . '/listy.php?id=' . urlencode($sessionId) . '&t=' . podpis($sessionId);
    if ($dzien !== null) {
        $url .= '#dzien-' . $dzien;
    }
    return $url;
}

/** Dzień akcji: 1–31 = grudzień ROK, 32+ = styczeń ROK+1 (6 stycznia = 37), 0 = przed grudniem. */
function dzien_grudnia(int $ts): int
{
    $m = (int)date('n', $ts);
    $y = (int)date('Y', $ts);
    $d = (int)date('j', $ts);
    if ($y < ROK || ($y === ROK && $m < 12)) {
        return 0;
    }
    if ($y === ROK) {
        return $d;
    }
    if ($y === ROK + 1 && $m === 1) {
        return 31 + $d;
    }
    return 99;
}

/**
 * Plan listów: [['dzien' => int, 'typ' => 'list'|'startowy'|'swieta-start', 'koniec' => bool?], ...]
 * Z $start (zamówienia od 1 grudnia 2026 wieczorem): $liczba kolejnych poranków od dnia $start,
 * ostatni list krótszej serii ma 'koniec' => true (Psotek zamyka historię bez urywania).
 * Bez $start (starsze zamówienia i placówki): ostatni list zawsze 24 grudnia.
 * Seria zaczynająca się po 1 grudnia otwiera się listem startowym.
 */
function plan_listow(int $liczba, bool $swieta, int $dzisiaj, ?int $start = null, bool $dalszy = false): array
{
    $od = max(1, $dzisiaj);
    $plan = [];
    if ($start !== null) {
        $liczba = max(0, min($liczba, max_od($start)));
        for ($i = 0; $i < $liczba; $i++) {
            $d = $start + $i;
            $plan[] = ['dzien' => $d, 'typ' => (!$dalszy && $i === 0 && $d > 1 && $liczba > 1) ? 'startowy' : 'list'];
        }
        if ($dalszy && $plan) {
            $plan[0]['powrot'] = true; // dalszy ciąg: Psotek wraca, zamiast przedstawiać się od nowa
        }
        if ($plan && $plan[count($plan) - 1]['dzien'] < 24) {
            $plan[count($plan) - 1]['koniec'] = true;
        }
        $liczba = 0; // listy adwentowe gotowe, niżej już tylko świąteczne
        $maAdwent = (bool)$plan;
    }
    $liczba = max(0, min($liczba, max_listow($dzisiaj)));
    if ($liczba > 0) {
        $start = 25 - $liczba;
        if ($start === 1 || $liczba === 1) {
            for ($d = $start; $d <= 24; $d++) {
                $plan[] = ['dzien' => $d, 'typ' => 'list'];
            }
        } else {
            $plan[] = ['dzien' => $start, 'typ' => 'startowy'];
            for ($d = $start + 1; $d <= 24; $d++) {
                $plan[] = ['dzien' => $d, 'typ' => 'list'];
            }
        }
    }
    if ($swieta && swieta_dostepne($dzisiaj)) {
        if ($liczba > 0 || !empty($maAdwent)) {
            foreach (DNI_SWIETA as $d) {
                if ($d >= $od) {
                    $plan[] = ['dzien' => $d, 'typ' => 'list'];
                }
            }
        } else {
            $pierwszy = max($od, 25);
            $plan[] = ['dzien' => $pierwszy, 'typ' => 'swieta-start'];
            foreach (DNI_SWIETA as $d) {
                if ($d > $pierwszy) {
                    $plan[] = ['dzien' => $d, 'typ' => 'list'];
                }
            }
        }
    }
    return $plan;
}

function nazwa_zamowienia(int $liczba, bool $swieta, bool $magia, ?int $od = null): string
{
    $cz = [];
    if ($liczba > 0) {
        $slowo = $liczba === 1 ? 'list' : (in_array($liczba % 10, [2, 3, 4], true) && !in_array($liczba % 100, [12, 13, 14], true) ? 'listy' : 'listów');
        $cz[] = $liczba . ' ' . $slowo . ($od !== null && $od + $liczba - 1 < 24 ? ' od ' . data_listu($od) : ' do Wigilii');
    }
    if ($swieta) {
        $cz[] = 'listy świąteczne';
    }
    if ($magia) {
        $cz[] = 'gra wigilijna';
    }
    return implode(' + ', $cz);
}

/**
 * Zamówienie z sesji Stripe: dzieci, pakiet i lista listów (kolejność druku).
 * Każdy wpis listy: ['dzien' => int|null, 'typ' => 'list'|'startowy', 'nr' => int]
 */
function zamowienie(array $s): array
{
    $m = $s['metadata'] ?? [];
    $liczba = (int)($m['liczba'] ?? 0);
    $swieta = ($m['swieta'] ?? '') === '1';
    $magia = ($m['magia'] ?? '') === '1';
    if (!isset($m['liczba'])) { // zgodność ze starszymi zamówieniami
        $pk = $m['pakiet'] ?? 'adwent';
        $liczba = $pk === '12dni' ? 13 : 24;
        $magia = $pk === 'magiczny';
    }
    $dzieci = [];
    for ($i = 1; $i <= MAX_DZIECI; $i++) {
        $imie = trim((string)($m["c{$i}_imie"] ?? ''));
        if ($imie === '') {
            continue;
        }
        $dzieci[] = [
            'imie' => $imie,
            'wolacz' => wolacz_imienia(trim((string)($m["c{$i}_wolacz"] ?? '')) ?: $imie, (($m["c{$i}_plec"] ?? 'c') === 's') ? 's' : 'c'),
            'plec' => (($m["c{$i}_plec"] ?? 'c') === 's') ? 's' : 'c',
            'o1' => trim((string)($m["c{$i}_o1"] ?? '')),
            'o2' => trim((string)($m["c{$i}_o2"] ?? '')),
            'o3' => trim((string)($m["c{$i}_o3"] ?? '')),
        ];
    }

    $start = isset($m['od']) ? (int)$m['od'] : null;
    $dalszy = (string)($m['kont'] ?? '') !== '';
    $plan = plan_listow($liczba, $swieta, dzien_grudnia((int)($s['created'] ?? time())), $start, $dalszy);

    $placowka = ($m['typ'] ?? '') === 'placowka';
    $wariant = (string)($m['wariant'] ?? '');
    $grupy = [];
    $nazwa = nazwa_zamowienia($liczba, $swieta, $magia, $start);
    if ($placowka) {
        $dzieci = rozpakuj_dzieci($m);
        $grupy = array_values(array_filter(array_map('trim', explode(';', (string)($m['grupy'] ?? ''))), 'strlen'));
        $nazwa = $wariant === 'grupa'
            ? 'Listy dla ' . (count($grupy) === 1 ? 'grupy „' . $grupy[0] . '”' : count($grupy) . ' grup') . ' (' . $liczba . ' ' . ($liczba === 1 ? 'list' : 'listów') . ')'
            : 'Listy imienne dla ' . count($dzieci) . ' dzieci (' . $nazwa . ')';
    }

    return [
        'placowka' => $placowka,
        'wariant' => $wariant,
        'grupy' => $grupy,
        'placowka_nazwa' => (string)($m['placowka'] ?? ''),
        'fv_nabywca' => (string)($m['fv_nabywca'] ?? ''),
        'fv_odbiorca' => (string)($m['fv_odbiorca'] ?? ''),
        'id' => $s['id'] ?? '',
        'liczba' => $liczba,
        'od' => $start,
        'kont' => (string)($m['kont'] ?? ''),
        'customer' => is_string($s['customer'] ?? null) ? $s['customer'] : '',
        'meta' => $m,
        'swieta' => $swieta,
        'magia' => $magia,
        'pakiet_nazwa' => $nazwa,
        'dzieci' => $dzieci,
        'plan' => $plan,
        'email' => $s['customer_details']['email'] ?? ($s['customer_email'] ?? ''),
        'oplacone' => in_array($s['payment_status'] ?? '', ['paid', 'no_payment_required'], true), // kod 100% (prezent) = bez płatności
    ];
}

/** Wysyłka maila: przez Resend (jeśli jest klucz) albo przez mail() z hostingu. */
function wyslij_mail(string $do, string $temat, string $html): bool
{
    if ($do === '') {
        return false;
    }
    $od = (string)cfg('mail_from', 'Elfia Poczta <psotek@elfiapoczta.pl>');
    $resend = cfg('resend_key');
    $odpowiedz = (string)cfg('reply_to', 'kontakt@elfiapoczta.pl');
    if ($resend) {
        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $resend, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(array_filter(['from' => $od, 'to' => [$do], 'subject' => $temat, 'html' => $html,
                'text' => function_exists('mail_tekst') ? mail_tekst($html) : null, 'reply_to' => $odpowiedz ?: null])),
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code < 300;
    }
    $naglowki = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: " . $od . "\r\n" . ($odpowiedz ? "Reply-To: " . $odpowiedz . "\r\n" : "");
    $koperta = preg_match('/<([^>]+)>/', $od, $m) ? $m[1] : $od;
    return mail($do, '=?UTF-8?B?' . base64_encode($temat) . '?=', $html, $naglowki, '-f' . $koperta);
}

function szablon_maila(string $tytul, string $tresc, string $przycisk, string $url): string
{
    return '<!doctype html><html lang="pl"><body style="margin:0;background:#FBF6EC;font-family:Arial,sans-serif;color:#1D2433">'
        . '<div style="max-width:560px;margin:0 auto;padding:32px 20px">'
        . '<div style="background:#0E1A3A;color:#fff;border-radius:16px 16px 0 0;padding:24px;font-family:Georgia,serif;font-size:24px;font-weight:bold">Elfia Poczta</div>'
        . '<div style="background:#fff;border-radius:0 0 16px 16px;padding:28px 24px;border:1px solid #EDE3CF;border-top:0">'
        . '<h1 style="margin:0 0 12px;font-size:22px;color:#0E1A3A">' . h($tytul) . '</h1>'
        . '<div style="font-size:16px;line-height:1.6;color:#4A5468">' . $tresc . '</div>'
        . '<p style="margin:24px 0 8px"><a href="' . h($url) . '" style="display:inline-block;background:#B42318;color:#fff;text-decoration:none;font-weight:bold;padding:14px 24px;border-radius:999px">' . h($przycisk) . '</a></p>'
        . '<p style="font-size:13px;color:#6B5A3A;margin-top:24px">Ten link jest tylko dla Ciebie, nie udostępniaj go dalej.</p>'
        . '</div></div></body></html>';
}

/**
 * Meta Conversions API: zdarzenie Purchase z serwera (tylko gdy klient zgodził się na cookie).
 * event_id = id sesji Stripe, tak samo jak w pikselu na stronie sukcesu (deduplikacja).
 */
function meta_zakup(array $s, array $z): void
{
    $piksel = (string)cfg('meta_pixel_id', '') ?: '1725629728904587';
    $token = (string)cfg('meta_capi_token', '');
    $m = $s['metadata'] ?? [];
    if ($piksel === '' || $token === '' || !isset($m['meta']) || (int)($s['amount_total'] ?? 0) <= 0) {
        return;
    }
    [$fbp, $fbc, $ip] = array_pad(explode('|', (string)$m['meta']), 3, '');
    $user = ['em' => [hash('sha256', strtolower(trim((string)$z['email'])))], 'country' => [hash('sha256', 'pl')]];
    if ($fbp !== '') { $user['fbp'] = $fbp; }
    if ($fbc !== '') { $user['fbc'] = $fbc; }
    if ($ip !== '') { $user['client_ip_address'] = $ip; }
    if (!empty($m['meta_ua'])) { $user['client_user_agent'] = (string)$m['meta_ua']; }
    $dane = ['data' => [[
        'event_name' => 'Purchase',
        'event_time' => (int)($s['created'] ?? time()),
        'event_id' => (string)$z['id'],
        'action_source' => 'website',
        'event_source_url' => rtrim((string)cfg('site_url', 'https://elfiapoczta.pl'), '/') . '/sukces.php',
        'user_data' => $user,
        'custom_data' => ['currency' => 'PLN', 'value' => round(((int)($s['amount_total'] ?? 0)) / 100, 2), 'content_name' => (string)$z['pakiet_nazwa'], 'num_items' => count($z['dzieci'])],
    ]]];
    $test = (string)cfg('meta_test_code', '');
    if ($test !== '') { $dane['test_event_code'] = $test; }
    $ch = curl_init('https://graph.facebook.com/v21.0/' . rawurlencode($piksel) . '/events?access_token=' . rawurlencode($token));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode($dane)]);
    $odp = curl_exec($ch);
    $kod = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($kod >= 300) {
        error_log('[elfiapoczta] meta capi ' . $kod . ': ' . substr((string)$odp, 0, 300));
    }
}

/* ===================== Placówki (przedszkola, szkoły) ===================== */

const PLAC_MIN_IMIENNE = 10;      // listy imienne hurtem: minimum dzieci
const PLAC_MAX_DZIECI = 300;
const PLAC_MAX_GRUP = 12;

/** Pakiet dla grupy: listy do całej grupy + certyfikaty imienne. 24 listy = 129 zł. */
function cena_grupy(int $n): int
{
    return $n <= 0 ? 0 : (int)(round((3900 + 375 * $n) / 100) * 100);
}

/** Kolejna grupa w tym samym zamówieniu: 25% taniej. */
function cena_kolejnej_grupy(int $n): int
{
    return (int)(round(cena_grupy($n) * 0.75 / 100) * 100);
}

/** Listy imienne hurtem: cena za dziecko (24 listy = 29 zł zamiast 64,99 zł). */
function cena_imienna_hurt(int $n): int
{
    return $n <= 0 ? 0 : max(500, (int)(round(cena_listow($n) * 0.45 / 100) * 100));
}

/**
 * Wołacz imienia (heurystyka dla typowych imion dziecięcych).
 * Zapis „Zosia/Zosiu” pozwala podać wołacz ręcznie.
 * Działa też na formie, którą rodzic wpisał w pole „Jak się zwracasz”: prawdziwy wołacz
 * (Zosiu, Kubo, Janie, Antku) przechodzi bez zmian, a mianownik (Kaja, Kuba, Jan) zostaje odmieniony.
 * Ta sama heurystyka jest w assets/app.js (wolaczImienia) – zmieniaj obie razem.
 */
function wolacz_imienia(string $imie, string $plec): string
{
    $imie = trim(preg_replace('/\s+/u', ' ', $imie));
    if (str_contains($imie, '/')) {
        [$a, $w] = array_map('trim', explode('/', $imie, 2));
        return $w !== '' ? $w : wolacz_imienia($a, $plec);
    }
    if ($imie === '') { return ''; }
    // Kilka słów (np. „Zosia Kowalska”): odmieniamy tylko pierwsze, reszta bez zmian.
    if (str_contains($imie, ' ')) {
        [$a, $reszta] = explode(' ', $imie, 2);
        return wolacz_imienia($a, $plec) . ' ' . $reszta;
    }
    $imie = mb_strtoupper(mb_substr($imie, 0, 1)) . mb_strtolower(mb_substr($imie, 1));
    $m = mb_strtolower($imie);
    $konc = fn(string $k) => str_ends_with($m, $k);
    $zamien = fn(int $ile, string $na) => mb_substr($imie, 0, mb_strlen($imie) - $ile) . $na;
    if ($konc('a')) {
        if (in_array($m, ['antonia', 'melania', 'stefania', 'leonia', 'apolonia', 'ksenia', 'eugenia', 'wirginia'], true)) { return $zamien(1, 'o'); }
        foreach (['sia', 'zia', 'cia', 'nia', 'dzia'] as $k) {
            if ($konc($k)) { return $zamien(1, 'u'); }
        }
        if (preg_match('/[aeiouyąęó]ja$/u', $m)) { return $zamien(1, 'u'); } // Maja, Kaja, Zoja (dopuszczalne też -jo)
        if ($konc('ja')) { return $zamien(1, 'o'); }                       // Alicja, Patrycja, Anastazja
        if ($konc('la') && mb_strlen($m) <= 4) { return $zamien(1, 'u'); }
        return $zamien(1, 'o');
    }
    if ($plec === 'c') { return $imie; }
    $reguly = [
        ['io', 'iu', 2], ['ko', 'ku', 2], ['siek', 'śku', 4], ['ziek', 'źku', 4], ['niek', 'ńku', 4], ['niec', 'ńcze', 4],
        ['ander', 'andrze', 5], ['cper', 'cprze', 4], ['ciek', 'ćku', 4], ['ek', 'ku', 2], ['st', 'ście', 2], ['eł', 'le', 2], ['ł', 'le', 1], ['ś', 'siu', 1], ['ź', 'ziu', 1], ['ć', 'ciu', 1],
        ['sz', 'szu', 2], ['cz', 'czu', 2], ['rz', 'rzu', 2], ['ch', 'chu', 2], ['x', 'ksie', 1],
        ['n', 'nie', 1], ['m', 'mie', 1], ['p', 'pie', 1], ['b', 'bie', 1], ['f', 'fie', 1], ['w', 'wie', 1],
        ['r', 'rze', 1], ['s', 'sie', 1], ['z', 'zie', 1], ['d', 'dzie', 1], ['t', 'cie', 1],
        ['l', 'lu', 1], ['k', 'ku', 1], ['g', 'gu', 1], ['j', 'ju', 1], ['c', 'cu', 1],
    ];
    foreach ($reguly as [$k, $na, $ile]) {
        if ($konc($k)) { return $zamien($ile, $na); }
    }
    return $imie;
}

/** Lista imion z pola tekstowego: jedno imię w linii (albo po przecinku). */
function imiona_z_tekstu(string $t, int $max = PLAC_MAX_DZIECI): array
{
    $out = [];
    foreach (preg_split('/[\r\n,;]+/u', $t) as $x) {
        $x = trim(preg_replace('/\s+/u', ' ', str_replace(['|', '{', '}', ':', '~'], '', $x)));
        if ($x !== '' && mb_strlen($x) <= 40) { $out[] = $x; }
        if (count($out) >= $max) { break; }
    }
    return $out;
}

/** Pakowanie dzieci do metadanych Stripe: wpisy „grupa~imię~wołacz~płeć” rozdzielone „|”, w kawałkach ≤ 490 znaków. */
function pakuj_dzieci(array $wpisy): array
{
    $meta = [];
    $kaw = '';
    $nr = 1;
    foreach ($wpisy as [$g, $imie, $wol, $plec]) {
        $w = $g . '~' . $imie . '~' . ($wol === $imie ? '' : $wol) . '~' . $plec;
        if ($kaw !== '' && strlen($kaw) + strlen($w) + 1 > 490) {
            $meta['p' . $nr++] = $kaw;
            $kaw = '';
        }
        $kaw .= ($kaw === '' ? '' : '|') . $w;
    }
    if ($kaw !== '') { $meta['p' . $nr] = $kaw; }
    return $meta;
}

function rozpakuj_dzieci(array $m): array
{
    $out = [];
    for ($i = 1; isset($m['p' . $i]); $i++) {
        foreach (explode('|', (string)$m['p' . $i]) as $w) {
            [$g, $imie, $wol, $plec] = array_pad(explode('~', $w), 4, '');
            if ($imie === '') { continue; }
            $out[] = ['grupa' => (int)$g, 'imie' => $imie, 'wolacz' => wolacz_imienia($wol !== '' ? $wol : $imie, $plec === 's' ? 's' : 'c'), 'plec' => $plec === 's' ? 's' : 'c', 'o1' => '', 'o2' => '', 'o3' => ''];
        }
    }
    return $out;
}
