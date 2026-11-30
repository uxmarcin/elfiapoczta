<?php
declare(strict_types=1);

/*
 * Maile Elfiej Poczty w barwach marki.
 * Tabele i style inline, bo tylko tak wyglądają tak samo w Gmailu, Outlooku i Apple Mail.
 */

const MAIL_CZERWIEN = '#A8261D';
const MAIL_ZIELEN = '#2F5D3A';
const MAIL_TUSZ = '#3B2A1E';
const MAIL_TUSZ2 = '#6B5A3A';
const MAIL_PAPIER = '#FFFBF3';
const MAIL_TLO = '#F3E9D6';
const MAIL_LINIA = '#E6D3AE';
const MAIL_ZLOTO = '#E2B04A';

function mail_url(string $sciezka): string
{
    return rtrim((string)cfg('site_url', 'https://elfiapoczta.pl'), '/') . '/' . ltrim($sciezka, '/');
}

function mail_zl(int $grosze): string
{
    return ($grosze % 100 === 0 ? number_format($grosze / 100, 0, ',', ' ') : number_format($grosze / 100, 2, ',', ' ')) . ' zł';
}

/** Lista imion po polsku: „Zosia”, „Zosia i Kuba”, „Zosia, Kuba i Tosia”. */
function mail_imiona(array $dzieci): string
{
    $im = array_column($dzieci, 'imie');
    if (count($im) <= 1) {
        return (string)($im[0] ?? '');
    }
    $ost = array_pop($im);
    return implode(', ', $im) . ' i ' . $ost;
}

/** Adresaci zamówienia: imiona dzieci albo nazwy grup (placówki). */
function mail_adresaci(array $z): string
{
    if (!empty($z['placowka']) && $z['wariant'] === 'grupa') {
        $g = array_map(fn($g) => '„' . $g . '”', $z['grupy']);
        if (count($g) === 1) { return 'grupa ' . $g[0]; }
        $ost = array_pop($g);
        return 'grupy ' . implode(', ', $g) . ' i ' . $ost;
    }
    if (count($z['dzieci']) > 6) {
        return count($z['dzieci']) . ' dzieci' . (!empty($z['placowka_nazwa']) ? ' z placówki ' . $z['placowka_nazwa'] : '');
    }
    return mail_imiona($z['dzieci']);
}

/** Czy adresatów jest więcej niż jeden (dzieci albo grupy). */
function mail_wielu(array $z): bool
{
    if (!empty($z['placowka']) && $z['wariant'] === 'grupa') { return count($z['grupy']) > 1; }
    return count($z['dzieci']) > 1;
}

/** Pasek jak na kopercie lotniczej. */
function mail_pasek(): string
{
    $k = '';
    for ($i = 0; $i < 14; $i++) {
        $kol = [MAIL_CZERWIEN, MAIL_PAPIER, MAIL_ZIELEN, MAIL_PAPIER][$i % 4];
        $k .= '<td height="6" style="height:6px;line-height:6px;font-size:0;background:' . $kol . '">&nbsp;</td>';
    }
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>' . $k . '</tr></table>';
}

function mail_przycisk(string $tekst, string $url): string
{
    return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:28px auto 8px"><tr>'
        . '<td align="center" bgcolor="' . MAIL_CZERWIEN . '" style="border-radius:999px;box-shadow:0 4px 0 #7A1A13">'
        . '<a href="' . h($url) . '" style="display:inline-block;padding:16px 34px;font-family:Arial,Helvetica,sans-serif;font-size:17px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:999px">' . h($tekst) . '</a>'
        . '</td></tr></table>';
}

/** Akapit tekstu w stylu maila. $html musi być już bezpieczny (użyj h()). */
function mail_p(string $html, string $styl = ''): string
{
    return '<p style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.6;color:' . MAIL_TUSZ . ';' . $styl . '">' . $html . '</p>';
}

/**
 * Pełny mail: nagłówek z logo, opcjonalna ilustracja, treść, podpis Psotka i stopka.
 * $preheader to krótki tekst widoczny w skrzynce obok tematu.
 */
function mail_szkielet(string $preheader, string $tytul, string $tresc, ?string $obrazek = null, bool $podpis = true): string
{
    $logo = mail_url('assets/img/logo-256.png');
    $ilu = $obrazek
        ? '<tr><td align="center" style="padding:30px 32px 0"><img src="' . h($obrazek) . '" width="260" alt="" style="display:block;margin:0 auto;width:260px;max-width:80%;height:auto;border:6px solid #FFFFFF;border-radius:10px;box-shadow:0 6px 18px rgba(59,42,30,.18)"></td></tr>'
        : '';
    $sygn = $podpis
        ? '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:26px"><tr>'
            . '<td style="font-family:Georgia,serif;font-size:16px;font-style:italic;color:' . MAIL_TUSZ2 . ';padding-bottom:4px">Ściskam mocno,<br><b style="font-style:italic;color:#2F5D3A;font-size:19px">Twój Psotek</b></td></tr>'
            . '<tr><td><img src="' . h(mail_url('assets/img/psotek-podpis.png')) . '" width="96" alt="Psotek" style="display:block;width:96px;height:auto;border:0"></td></tr></table>'
        : '';

    return '<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light"><title>' . h($tytul) . '</title></head>'
        . '<body style="margin:0;padding:0;background:' . MAIL_TLO . '">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:' . MAIL_TLO . '">' . h($preheader) . str_repeat('&#8204;&nbsp;', 40) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . MAIL_TLO . '" style="background:' . MAIL_TLO . '"><tr><td align="center" style="padding:28px 12px">'
        . '<table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:560px">'
        // logo
        . '<tr><td align="center" style="padding:0 0 18px">'
        . '<a href="' . h(mail_url('')) . '" style="text-decoration:none"><img src="' . h($logo) . '" width="72" height="72" alt="" style="display:block;margin:0 auto 6px;width:72px;height:72px;border:0;border-radius:50%">'
        . '<span style="font-family:Georgia,\'Times New Roman\',serif;font-size:24px;font-weight:bold;color:' . MAIL_CZERWIEN . '">Elfia Poczta</span></a>'
        . '<div style="font-family:Arial,Helvetica,sans-serif;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:' . MAIL_TUSZ2 . ';margin-top:4px">Warsztat Świętego Mikołaja · Laponia</div>'
        . '</td></tr>'
        // karta
        . '<tr><td bgcolor="' . MAIL_PAPIER . '" style="background:' . MAIL_PAPIER . ';border:1px solid ' . MAIL_LINIA . ';border-radius:20px;overflow:hidden">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'
        . '<tr><td>' . mail_pasek() . '</td></tr>'
        . $ilu
        . '<tr><td style="padding:30px 32px 32px">'
        . '<h1 style="margin:0 0 16px;font-family:Georgia,\'Times New Roman\',serif;font-size:26px;line-height:1.25;color:' . MAIL_TUSZ . '">' . h($tytul) . '</h1>'
        . $tresc
        . $sygn
        . '</td></tr>'
        . '<tr><td>' . mail_pasek() . '</td></tr>'
        . '</table></td></tr>'
        // stopka
        . '<tr><td align="center" style="padding:22px 20px 0;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.6;color:' . MAIL_TUSZ2 . '">'
        . 'Masz pytanie? Po prostu odpisz na tę wiadomość, chętnie pomożemy.<br>'
        . '<a href="' . h(mail_url('')) . '" style="color:' . MAIL_TUSZ2 . '">elfiapoczta.pl</a> · '
        . '<a href="' . h(mail_url('regulamin.html')) . '" style="color:' . MAIL_TUSZ2 . '">Regulamin</a> · '
        . '<a href="' . h(mail_url('polityka-prywatnosci.html')) . '" style="color:' . MAIL_TUSZ2 . '">Prywatność</a>'
        . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/** Ramka z podsumowaniem: wiersze [etykieta, wartość]. */
function mail_ramka(string $naglowek, array $wiersze, ?array $suma = null): string
{
    $r = '';
    foreach ($wiersze as [$a, $b]) {
        $r .= '<tr><td style="padding:7px 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:' . MAIL_TUSZ2 . ';vertical-align:top;width:40%">' . h($a) . '</td>'
            . '<td style="padding:7px 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:' . MAIL_TUSZ . ';font-weight:bold;text-align:right">' . h($b) . '</td></tr>';
    }
    if ($suma) {
        $r .= '<tr><td colspan="2" style="border-top:1px dashed ' . MAIL_LINIA . ';font-size:0;line-height:0;padding-top:6px">&nbsp;</td></tr>'
            . '<tr><td style="padding:4px 0;font-family:Arial,Helvetica,sans-serif;font-size:15px;color:' . MAIL_TUSZ . '">' . h($suma[0]) . '</td>'
            . '<td style="padding:4px 0;font-family:Georgia,serif;font-size:20px;font-weight:bold;color:' . MAIL_CZERWIEN . ';text-align:right">' . h($suma[1]) . '</td></tr>';
    }
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:26px 0 8px;background:#FFFFFF;border:1px solid ' . MAIL_LINIA . ';border-radius:14px">'
        . '<tr><td style="padding:16px 20px 12px">'
        . '<div style="font-family:Arial,Helvetica,sans-serif;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:' . MAIL_ZIELEN . ';font-weight:bold;margin-bottom:6px">' . h($naglowek) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">' . $r . '</table>'
        . '</td></tr></table>';
}

/** Trzy kroki z numerami w złotych kółkach. */
function mail_kroki(array $kroki): string
{
    $r = '';
    foreach ($kroki as $i => [$tyt, $opis]) {
        $r .= '<tr><td width="40" style="vertical-align:top;padding:0 12px 14px 0">'
            . '<div style="width:32px;height:32px;line-height:32px;border-radius:50%;background:' . MAIL_ZLOTO . ';color:' . MAIL_TUSZ . ';font-family:Georgia,serif;font-weight:bold;font-size:16px;text-align:center">' . ($i + 1) . '</div></td>'
            . '<td style="vertical-align:top;padding:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:' . MAIL_TUSZ . '"><b>' . h($tyt) . '</b><br><span style="color:' . MAIL_TUSZ2 . '">' . h($opis) . '</span></td></tr>';
    }
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:22px 0 0">' . $r . '</table>';
}

function mail_obrazek_dnia(array $wpis): string
{
    $klucz = $wpis['typ'] === 'list' ? (string)$wpis['dzien'] : $wpis['typ'];
    return mail_url('assets/img/mail/ilu-' . $klucz . '.jpg');
}

/** Wersja tekstowa (dla skrzynek bez HTML i lepszej dostarczalności). */
function mail_tekst(string $html): string
{
    $html = (string)preg_replace(['#<head.*?</head>#s', '#<div style="display:none.*?</div>#s'], '', $html);
    $t = preg_replace('#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#s', '$2 ($1)', $html);
    $t = preg_replace('#<(br|/p|/tr|/h1|/div)[^>]*>#i', "\n", (string)$t);
    $t = html_entity_decode(strip_tags((string)$t), ENT_QUOTES, 'UTF-8');
    $t = preg_replace("/[ \t\x{200C}\x{00A0}]+/u", ' ', $t);
    return trim((string)preg_replace("/\n\s*\n+/", "\n\n", (string)$t));
}

/* ===================== Treści maili ===================== */

/** Mail po zakupie. Zwraca [temat, html]. */
function mail_potwierdzenie(array $z, array $s): array
{
    $imiona = mail_adresaci($z);
    $wiele = mail_wielu($z);
    $plan = $z['plan'];
    $pierwszy = $plan[0] ?? null;
    $ostatni = $plan ? $plan[count($plan) - 1] : null;
    $link = link_listy($z['id']);

    $tresc = mail_p('Dziękujemy za zamówienie! Psotek już siedzi przy biurku w warsztacie i macza pióro w atramencie. '
        . 'Wszystkie listy są gotowe do druku.');
    $tresc .= mail_p(($wiele ? 'Adresaci' : 'Adresat') . ': <b>' . h($imiona) . '</b>');
    if ($pierwszy) {
        $tresc .= mail_p('Pierwszy list jest na <b>' . h(data_listu($pierwszy['dzien'])) . '</b>. Wydrukuj go wieczorem dzień wcześniej'
            . ($pierwszy['dzien'] <= max(1, dzien_grudnia(time())) ? ', albo nawet dziś, jeśli dziecko jeszcze nie wstało' : '') . '.');
    }
    $tresc .= mail_przycisk('Otwórz listy do druku', $link);
    $tresc .= mail_p('Zachowaj tę wiadomość. Link działa przez cały Adwent i święta.', 'text-align:center;font-size:13px;color:' . MAIL_TUSZ2);
    $tresc .= mail_p('Przy zamówieniu zgodziłeś się na dostarczenie listów od razu po płatności i przyjąłeś do wiadomości, że w związku z tym nie przysługuje prawo odstąpienia od umowy (treść cyfrowa).', 'text-align:center;font-size:12px;color:' . MAIL_TUSZ2);

    $wiersze = [['Zamówienie', strtoupper(substr((string)$z['id'], -8))], ['Pakiet', $z['pakiet_nazwa']]];
    $wiersze[] = [$wiele ? 'Adresaci' : 'Adresat', $imiona];
    if ($pierwszy && $ostatni && count(array_filter($plan, fn($w) => $w['dzien'] !== null)) > 0) {
        $wiersze[] = ['Listy', count($plan) . ' (' . data_listu($pierwszy['dzien']) . ' – ' . data_listu($ostatni['dzien']) . ')'];
    }
    if ($z['magia']) {
        $wiersze[] = ['Gra wigilijna', 'w zestawie, do druku od razu'];
    }
    $kwota = (int)($s['amount_total'] ?? 0);
    $tresc .= mail_ramka('Twoje zamówienie', $wiersze, $kwota > 0 ? ['Zapłacono', mail_zl($kwota)] : null);

    $tresc .= '<h2 style="margin:28px 0 0;font-family:Georgia,serif;font-size:20px;color:' . MAIL_TUSZ . '">Jak to działa</h2>';
    $tresc .= mail_kroki([
        ['Wieczorem drukujesz list na jutro', 'Codziennie o 18:00 przypomnimy Ci mailem, który list wydrukować. Najlepiej w kolorze, z ilustracją.'],
        ['Kładziesz go, gdy dziecko śpi', 'Na parapecie, przy łóżku albo pod choinką. Psotek lubi zostawiać listy w widocznych miejscach.'],
        ['Rano dziecko znajduje list', 'Z imieniem, zadaniem na dziś i nowinami z Laponii. A Ty patrzysz na te wielkie oczy.'],
    ]);
    if ($z['magia']) {
        $tresc .= mail_ramka('Gra wigilijna', [['Wigilijne śledztwo Psotka', 'na końcu pliku z listami']]);
        $tresc .= mail_p('Wydrukuj grę dzień przed Wigilią i schowaj karty z zagadkami w miejscach z instrukcji dla dorosłych.', 'font-size:14px;color:' . MAIL_TUSZ2);
    }

    $temat = 'Listy od Psotka są gotowe do druku ✉️';
    $html = mail_szkielet('Listy od Psotka są gotowe do druku. Pierwszy list ' . ($pierwszy ? 'na ' . data_listu($pierwszy['dzien']) : '') . '.',
        'Listy od Psotka są gotowe!', $tresc, mail_url('assets/img/mail/ilu-startowy.jpg'));
    return [$temat, $html];
}

/** Wieczorne przypomnienie o liście na jutro. Zwraca [temat, html]. */
function mail_przypomnienie(array $z, int $jutro): array
{
    $imiona = mail_adresaci($z);
    $plan = $z['plan'];
    $nr = 0;
    $wpis = null;
    foreach ($plan as $i => $w) {
        if ($w['dzien'] === $jutro) {
            $nr = $i + 1;
            $wpis = $w;
        }
    }
    $wpis = $wpis ?? ['dzien' => $jutro, 'typ' => 'list'];
    $ostatni = $nr === count($plan);
    $data = data_listu($jutro);

    $tresc = mail_p('Psotek przygotował już list na jutro, <b>' . h($data) . '</b>. ' . (mail_wielu($z) ? 'Adresaci' : 'Adresat') . ': <b>' . h($imiona) . '</b>.');
    $tresc .= mail_p('To list <b>' . $nr . ' z ' . count($plan) . '</b>. Wydrukuj go wieczorem i połóż w widocznym miejscu, zanim dziecko się obudzi.');
    if ($jutro === 24) {
        $tresc .= mail_p('Jutro Wigilia! Psotek pisze wyjątkowy list. ' . ($z['magia'] ? 'Pamiętaj też o grze wigilijnej: karty z zagadkami najlepiej schować dziś wieczorem.' : ''));
    }
    if ($ostatni) {
        $tresc .= ($wpis['dzien'] ?? 0) < 24
            ? mail_p('To ostatni list z Twojego pakietu. Psotek zamyka w nim historię i zostawia furtkę: jeśli zechcesz, może pisać dalej aż do Wigilii.')
            : mail_p('To już ostatni list od Psotka w tym roku. Dziękujemy, że byliście z nami!');
    }
    // „Dokończ Adwent”: w trzech ostatnich przypomnieniach krótszej serii
    $kont = kontynuacja($z);
    $dniAdwentu = count(array_filter($plan, fn($w) => $w['dzien'] !== null && $w['dzien'] <= 24));
    if ($kont && $nr >= max(1, $dniAdwentu - 2) && $nr <= $dniAdwentu) {
        $ile = $kont['liczba'] . ' ' . ($kont['liczba'] === 1 ? 'list' : (in_array($kont['liczba'] % 10, [2, 3, 4], true) && !in_array($kont['liczba'] % 100, [12, 13, 14], true) ? 'listy' : 'listów'));
        $tresc .= mail_p('<b>Psotek może pisać dalej, aż do Wigilii.</b> ' . $ile . ' od ' . h(data_listu($kont['od'])) . ' za <b>' . mail_zl($kont['kwota']) . '</b>. Dopłacasz tylko różnicę do ceny całego Adwentu, bez wpisywania danych od nowa. Przed Wami jeszcze ' . ($kont['od'] <= 13 ? 'zaginiony Złoty Dzwoneczek i ' : '') . 'lot sań w Wigilię.', 'background:#EAF2E6;border-radius:12px;padding:14px 16px;font-size:15px')
            . mail_przycisk('Dokończ Adwent: ' . mail_zl($kont['kwota']), link_dokup($z['id']));
    }
    if ($nr === 4 || $ostatni) {
        $tresc .= mail_p('<b>Jak Psotek się sprawuje?</b> Odpisz na tę wiadomość i napisz, jak dziecko reaguje na listy. Możesz dołączyć zdjęcie. Za zgodą pokażemy Twoją historię na stronie.', 'background:#FFF4DC;border-radius:12px;padding:14px 16px;font-size:15px');
    }
    $tresc .= mail_przycisk('Otwórz list na jutro', link_listy($z['id'], $jutro));
    $tresc .= mail_p('Wskazówka: obok listu możesz położyć ilustrację na osobnej kartce. Dzieci uwielbiają ją kolorować i wieszać nad łóżkiem.', 'font-size:14px;color:' . MAIL_TUSZ2 . ';text-align:center');

    $temat = $imiona . ': jutro rano ' . (mail_wielu($z) ? 'czekają listy' : 'czeka list') . ' od Psotka ✉️';
    $html = mail_szkielet('List nr ' . $nr . ' na ' . $data . ' czeka na wydruk.', 'List na jutro czeka', $tresc, mail_obrazek_dnia($wpis));
    return [$temat, $html];
}

/** Powiadomienie dla właściciela sklepu. Zwraca [temat, html]. */
function mail_wlasciciel(array $z, array $s): array
{
    $imiona = mail_adresaci($z);
    $kwota = (int)($s['amount_total'] ?? 0);
    $wiersze = [['Pakiet', $z['pakiet_nazwa']], ['Dzieci', $imiona . ' (' . count($z['dzieci']) . ')'], ['E-mail', $z['email']], ['Listy', (string)count($z['plan'])]];
    if (($z['fv_nabywca'] ?? '') !== '') { $wiersze[] = ['Faktura: nabywca', $z['fv_nabywca']]; $wiersze[] = ['Faktura: odbiorca', $z['fv_odbiorca']]; }
    $tresc = mail_ramka('Nowe zamówienie', $wiersze, ['Kwota', mail_zl($kwota)]) . mail_przycisk('Podgląd listów', link_listy($z['id']));
    return ['Nowe zamówienie ' . mail_zl($kwota) . ': ' . $z['pakiet_nazwa'] . ' (' . $imiona . ')', mail_szkielet('Nowe zamówienie: ' . mail_zl($kwota), 'Ho, ho! Nowe zamówienie', $tresc, null, false)];
}
