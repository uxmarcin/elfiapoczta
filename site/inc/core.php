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

const PAKIETY = [
    '12dni'    => ['nazwa' => '12 dni do Wigilii', 'cena' => 1900],
    'adwent'   => ['nazwa' => 'Adwent z Psotkiem', 'cena' => 2900],
    'magiczny' => ['nazwa' => 'Magiczny pakiet',   'cena' => 4900],
];
const CENA_RODZENSTWO = 900;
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

function link_listy(string $sessionId, ?int $dzien = null): string
{
    $url = rtrim((string)cfg('site_url', ''), '/') . '/listy.php?id=' . urlencode($sessionId) . '&t=' . podpis($sessionId);
    if ($dzien !== null) {
        $url .= '#dzien-' . $dzien;
    }
    return $url;
}

/** Dzień grudnia (1–31) dla podanego znacznika czasu; listopad = 0. */
function dzien_grudnia(int $ts): int
{
    $m = (int)date('n', $ts);
    $y = (int)date('Y', $ts);
    if ($y < ROK || ($y === ROK && $m < 12)) {
        return 0;
    }
    if ($y > ROK) {
        return 99;
    }
    return (int)date('j', $ts);
}

/**
 * Zamówienie z sesji Stripe: dzieci, pakiet i lista listów (kolejność druku).
 * Każdy wpis listy: ['dzien' => int|null, 'typ' => 'list'|'startowy', 'nr' => int]
 */
function zamowienie(array $s): array
{
    $m = $s['metadata'] ?? [];
    $pakiet = isset(PAKIETY[$m['pakiet'] ?? '']) ? $m['pakiet'] : 'adwent';
    $dzieci = [];
    for ($i = 1; $i <= 3; $i++) {
        $imie = trim((string)($m["c{$i}_imie"] ?? ''));
        if ($imie === '') {
            continue;
        }
        $dzieci[] = [
            'imie' => $imie,
            'wolacz' => trim((string)($m["c{$i}_wolacz"] ?? '')) ?: $imie,
            'plec' => (($m["c{$i}_plec"] ?? 'c') === 's') ? 's' : 'c',
            'o1' => trim((string)($m["c{$i}_o1"] ?? '')),
            'o2' => trim((string)($m["c{$i}_o2"] ?? '')),
            'o3' => trim((string)($m["c{$i}_o3"] ?? '')),
        ];
    }

    $start = dzien_grudnia((int)($s['created'] ?? time()));
    $pierwszy = $pakiet === '12dni' ? 13 : 1;
    $plan = [];
    if ($start <= $pierwszy - 1 || ($pierwszy === 1 && $start <= 1)) {
        if ($pakiet === '12dni') {
            $plan[] = ['dzien' => 12, 'typ' => 'startowy'];
        }
        for ($d = $pierwszy; $d <= 24; $d++) {
            $plan[] = ['dzien' => $d, 'typ' => 'list'];
        }
    } else {
        // Spóźnialscy: list startowy na dzień zamówienia, potem kolejne dni.
        $plan[] = ['dzien' => min($start, 24), 'typ' => 'startowy'];
        for ($d = $start + 1; $d <= 24; $d++) {
            $plan[] = ['dzien' => $d, 'typ' => 'list'];
        }
    }

    return [
        'id' => $s['id'] ?? '',
        'pakiet' => $pakiet,
        'pakiet_nazwa' => PAKIETY[$pakiet]['nazwa'],
        'dzieci' => $dzieci,
        'plan' => $plan,
        'email' => $s['customer_details']['email'] ?? ($s['customer_email'] ?? ''),
        'oplacone' => ($s['payment_status'] ?? '') === 'paid',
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
    if ($resend) {
        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $resend, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['from' => $od, 'to' => [$do], 'subject' => $temat, 'html' => $html]),
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code < 300;
    }
    $naglowki = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: " . $od . "\r\n";
    return mail($do, '=?UTF-8?B?' . base64_encode($temat) . '?=', $html, $naglowki);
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
