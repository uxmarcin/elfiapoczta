<?php
declare(strict_types=1);

require_once __DIR__ . '/core.php';

function tresc_listow(bool $grupa = false): array
{
    static $t = [];
    $plik = $grupa && is_file(__DIR__ . '/listy-tresc-grupa.php') ? 'listy-tresc-grupa.php' : 'listy-tresc.php';
    return $t[$plik] ??= require __DIR__ . '/' . $plik;
}

/** Podstawia dane dziecka i odmienia formy {córka|syn}. Zwraca bezpieczny HTML. */
function personalizuj(string $tekst, array $d): string
{
    $czysc = fn(string $s): string => h(str_replace(['{', '}', '|'], '', $s));
    $dom = [
        'o1' => '{byłaś|byłeś} w tym roku bardzo {dzielna|dzielny}',
        'o2' => 'zawsze {pomagałaś|pomagałeś} innym',
        'o3' => '{byłaś|byłeś} {miła|miły} dla wszystkich w domu',
    ];
    $out = h($tekst);
    $out = strtr($out, [
        '{IMIE}' => $czysc($d['imie']),
        '{GRUPA}' => $czysc($d['imie']),
        '{WOLACZ}' => $czysc($d['wolacz']),
        '{O1}' => $d['o1'] !== '' ? $czysc($d['o1']) : $dom['o1'],
        '{O2}' => $d['o2'] !== '' ? $czysc($d['o2']) : $dom['o2'],
        '{O3}' => $d['o3'] !== '' ? $czysc($d['o3']) : $dom['o3'],
    ]);
    $idx = $d['plec'] === 's' ? 2 : 1;
    $out = preg_replace_callback('/\{([^{}|]*)\|([^{}|]*)\}/u', fn($m) => $m[$idx], $out);
    $out = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $out);
    $out = preg_replace('/\*(.+?)\*/us', '<em>$1</em>', $out);
    return nl2br($out, false);
}

/** Strona A4 z akwarelową ilustracją sceny z listu. */
function html_ilustracji(array $wpis, string $klucz): string
{
    $nazwa = in_array($wpis['typ'], ['startowy', 'swieta-start'], true) ? $wpis['typ'] : (string)(int)$wpis['dzien'];
    $plik = 'assets/img/ilu-' . $nazwa . '.jpg';
    if (!is_file(__DIR__ . '/../' . $plik)) {
        return '';
    }
    return '<section class="kartka ilustracja" id="' . h($klucz) . '-ilu">'
        . '<img src="' . h($plik) . '" alt="Ilustracja do listu od Psotka" loading="lazy">'
        . '<div class="ilu-podpis">Elfia Poczta · ' . h(data_listu((int)$wpis['dzien'])) . '</div>'
        . '</section>';
}

const PS_KONIEC = 'Mikołaj właśnie zawołał mnie do Szkoły Latania i do pakowania prezentów. Nie wiem, kiedy znów znajdę chwilę na pisanie. Ale jeśli któregoś ranka zobaczysz na parapecie list z nadgryzionym rogiem, to znak, że mi się udało. A w Wigilię, kiedy zobaczysz pierwszą gwiazdkę, pomachaj w stronę nieba. Mikołaj ma dla Ciebie coś specjalnego z Wielkiej Księgi.';
const WSTEP_POWROT = 'Udało się! Mikołaj powiedział: „Psotku, pisz dalej, aż do samej Wigilii”. Tak się ucieszyłem, że reniferka Kometka ze szczęścia zjadła pół mojego kalendarza. Wracam więc do Ciebie i opowiadam, co dziś działo się w warsztacie.';
const WSTEP_POWROT_GRUPA = 'Udało się! Mikołaj powiedział: „Psotku, pisz dalej, aż do samej Wigilii”. Tak się ucieszyłem, że reniferka Kometka ze szczęścia zjadła pół mojego kalendarza.';
const PS_KONIEC_GRUPA = 'Mikołaj właśnie zawołał mnie do Szkoły Latania i do pakowania prezentów. Nie wiem, kiedy znów znajdę chwilę na pisanie. Ale jeśli któregoś ranka zobaczycie w sali list z nadgryzionym rogiem, to znak, że mi się udało. A w Wigilię, kiedy zobaczycie pierwszą gwiazdkę, pomachajcie w stronę nieba.';

/** Krótkie wersje listów (nowy układ z okrzykiem i ilustracją); tylko listy imienne. */
function krotkie_listy(bool $grupa = false): array
{
    static $k = [];
    $plik = $grupa ? 'listy-krotkie-grupa.php' : 'listy-krotkie.php';
    return $k[$plik] ??= (is_file(__DIR__ . '/' . $plik) ? require __DIR__ . '/' . $plik : []);
}

const PS_KONIEC_KROTKO = 'To na razie mój ostatni list, bo Mikołaj woła mnie do pakowania prezentów. W Wigilię pomachaj do pierwszej gwiazdki!';
const PS_KONIEC_KROTKO_GRUPA = 'To na razie mój ostatni list, bo Mikołaj woła mnie do pakowania prezentów. W Wigilię pomachajcie do pierwszej gwiazdki!';
const WSTEP_POWROT_KROTKO_GRUPA = 'Udało się! Mikołaj powiedział: „Psotku, pisz dalej, aż do Wigilii”. Więc wracam do Was!';
const WSTEP_POWROT_KROTKO = 'Udało się! Mikołaj powiedział: „Psotku, pisz dalej, aż do Wigilii”. Więc wracam!';

function html_listu(array $wpis, array $d, string $klucz): string
{
    $L = tresc_listow(!empty($d['grupowy']));
    $klucz_tresci = in_array($wpis['typ'], ['startowy', 'swieta-start'], true) ? $wpis['typ'] : $wpis['dzien'];
    $l = $L[$klucz_tresci];
    $p = fn(string $s) => personalizuj($s, $d);
    $K = krotkie_listy(!empty($d['grupowy']))[$klucz_tresci] ?? null;
    if ($K) {
        return html_listu_krotkiego(array_merge($l, $K), $wpis, $p, $klucz, (string)$klucz_tresci, !empty($d['grupowy']));
    }
    $html = '<section class="kartka list" id="' . h($klucz) . '">';
    $html .= '<div class="ramka"></div><div class="ramka2"></div>';
    $html .= '<header><div class="marka-rzad"><img src="assets/img/logo-256.png" alt=""><div><div class="nad">Warsztat Świętego Mikołaja · Laponia</div><div class="marka">Elfia Poczta</div>'
        . '<div class="data">' . h(data_listu((int)$wpis['dzien'])) . '</div></div></div>'
        . '<div class="znaczek-druk"><img src="assets/img/znaczek.png" alt=""><svg viewBox="0 0 160 110" aria-hidden="true"><circle cx="48" cy="55" r="40" fill="none" stroke="#2F5D3A" stroke-width="2.5" opacity=".75"/><circle cx="48" cy="55" r="32" fill="none" stroke="#2F5D3A" stroke-width="1.2" opacity=".75"/><text x="48" y="50" text-anchor="middle" font-family="Inter,sans-serif" font-weight="800" font-size="11" fill="#2F5D3A" opacity=".8">LAPONIA</text><text x="48" y="66" text-anchor="middle" font-family="Inter,sans-serif" font-weight="800" font-size="12" fill="#2F5D3A" opacity=".8">' . h(data_stempla((int)$wpis['dzien'])) . '</text><path d="M92 30q8-8 16 0t16 0 16 0 16 0M92 45q8-8 16 0t16 0 16 0 16 0M92 60q8-8 16 0t16 0 16 0 16 0M92 75q8-8 16 0t16 0 16 0 16 0" fill="none" stroke="#2F5D3A" stroke-width="2.2" opacity=".7"/></svg></div></header><hr>';
    $html .= '<div class="pismo"><div class="powitanie">' . $p($l['powitanie']) . '</div>';
    if (!empty($wpis['powrot'])) {
        $html .= '<p>' . $p(!empty($d['grupowy']) ? WSTEP_POWROT_GRUPA : WSTEP_POWROT) . '</p>';
    }
    foreach ($l['akapity'] as $a) {
        $html .= '<p>' . $p($a) . '</p>';
    }
    $html .= '</div>';
    $html .= '<div class="misja"><div class="etykieta">' . h($l['misja_etykieta'] ?? 'Misja na dziś') . '</div><div>'
        . $p(ucfirst_pl($l['misja'])) . '</div><div class="check"><span></span>Misja wykonana!</div></div>';
    $html .= '<div class="podpis-rzad"><div class="podpis">' . $p($l['podpis']) . '</div><img class="podpis-elf" src="assets/img/psotek-podpis.png" alt=""></div>';
    // Ostatni list krótszej serii: Psotek zamyka historię, zamiast zapowiadać jutrzejszy list
    $ps = !empty($wpis['koniec']) ? (!empty($d['grupowy']) ? PS_KONIEC_GRUPA : PS_KONIEC) : ($l['ps'] ?? '');
    if ($ps !== '') {
        $html .= '<div class="ps">P.S. ' . $p($ps) . '</div>';
    }
    if (!empty($l['dla_rodzica'])) {
        $html .= '<div class="rodzic">Dla rodzica: ' . h($l['dla_rodzica']) . '</div>';
    }
    $html .= '<footer><span>Elfia Poczta · ' . h($l['tytul']) . '</span><span>Poczta Laponia · ' . ROK . '</span></footer>';
    return $html . '</section>';
}

function html_listu_krotkiego(array $l, array $wpis, callable $p, string $klucz, string $nazwa, bool $grupa = false): string
{
    $ilu = 'assets/img/ilu-' . $nazwa . '.jpg';
    $html = '<section class="kartka list list2" id="' . h($klucz) . '">';
    $html .= '<div class="l2-gora"><span>Elfia Poczta · ' . h(data_listu((int)$wpis['dzien'])) . '</span><img src="assets/img/av-psotek.png" alt=""></div>';
    $html .= '<div class="l2-naglowek"><div class="l2-okrzyk">' . h($l['okrzyk']) . '</div><div class="l2-wstega" aria-hidden="true"></div></div>';
    $html .= '<div class="l2-srodek">';
    if (is_file(__DIR__ . '/../' . $ilu)) {
        $html .= '<img class="l2-ilu" src="' . h($ilu) . '" alt="">';
    }
    $html .= '<div class="l2-tekst"><div class="powitanie">' . $p($l['powitanie']) . '</div>';
    if (!empty($wpis['powrot'])) {
        $html .= '<p>' . $p($grupa ? WSTEP_POWROT_KROTKO_GRUPA : WSTEP_POWROT_KROTKO) . '</p>';
    }
    foreach ($l['akapity'] as $a) {
        $html .= '<p>' . $p($a) . '</p>';
    }
    $html .= '</div></div>';
    $html .= '<div class="misja"><div class="check-pole"></div><div><div class="etykieta">' . h($l['misja_etykieta'] ?? 'Misja na dziś') . '</div><div>'
        . $p(ucfirst_pl($l['misja'])) . '</div></div></div>';
    $ps = !empty($wpis['koniec']) ? ($grupa ? PS_KONIEC_KROTKO_GRUPA : PS_KONIEC_KROTKO) : ($l['ps'] ?? '');
    $html .= '<div class="l2-dol"><div class="ps">' . ($ps !== '' ? 'P.S. ' . $p($ps) : '') . '</div><div class="podpis">' . $p($l['podpis']) . '</div></div>';
    if (!empty($l['dla_rodzica'])) {
        $html .= '<div class="rodzic">Dla rodzica: ' . h($l['dla_rodzica']) . '</div>';
    }
    return $html . '</section>';
}

function data_stempla(int $dzien): string
{
    return $dzien > 31 ? ($dzien - 31) . '.I.' . (ROK + 1) : $dzien . '.XII.' . ROK;
}

function ucfirst_pl(string $s): string
{
    return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
}

function html_legitymacji(array $d, int $nr): string
{
    $numer = ROK . '-' . str_pad((string)$nr, 4, '0', STR_PAD_LEFT);
    $imie = h($d['imie']);
    $zestaw = '<div class="zp-naglowek">' . wstega('Zestaw Pomocnika', 'maly') . '<p>Wytnij wzdłuż przerywanych linii. Najtrwalej będzie, gdy przed wycięciem nakleisz kartkę na tekturkę, np. z pudełka po płatkach.</p></div>'
        // 1. Legitymacja składana (rozmiar karty płatniczej)
        . '<div class="zp-rzad"><div class="zp-opis"><b>1. Legitymacja</b>Wytnij cały pasek, zegnij na pół po linii środkowej i sklej. Mieści się w kieszeni jak prawdziwa karta.</div>'
        . '<div class="zp-ciecie zp-legit"><span class="nozyczki">✂</span>'
        . '<div class="lk lk-przod"><div class="l2-tlo"></div><div class="lk-gora"><img src="assets/img/logo-256.png" alt=""><b>Warsztat Świętego Mikołaja</b><div class="l2-chip"></div></div>'
        . '<div class="lk-srodek"><div class="lk-foto"><span>zdjęcie<br>albo<br>autoportret</span></div><div class="lk-dane"><span>Legitymacja Pomocnika</span><b class="reka">' . $imie . '</b><i>' . personalizuj('{Pomocniczka|Pomocnik} Pierwszej Gwiazdki', $d) . '</i></div></div>'
        . '<div class="lk-dol"><span>Nr ' . $numer . '</span><div class="l2-holo">★</div></div></div>'
        . '<div class="lk-zgiecie"><span>zegnij tutaj</span></div>'
        . '<div class="lk lk-tyl"><div class="lk-tyl-tytul">Przywileje Pomocnika</div><ol><li>Wstęp do warsztatu Mikołaja</li><li>Pierwszy kawałek piernika</li><li>Głaskanie reniferów bez kolejki</li></ol>'
        . '<div class="lk-tyl-dol"><span>Ważna do 24.12.' . ROK . '</span><span class="reka">Psotek</span></div></div>'
        . '</div></div>'
        // 2. Order
        . '<div class="zp-rzad dwa"><div class="zp-el"><div class="zp-opis"><b>2. Order Pomocnika</b>Przypnij do swetra taśmą albo agrafką.</div>'
        . '<div class="zp-ciecie okragle"><span class="nozyczki">✂</span><div class="order"><div class="order-wst">' . $imie . '</div><img src="assets/img/av-psotek.png" alt=""><div class="order-napis">Order Pomocnika<br>Mikołaja ' . ROK . '</div></div></div></div>'
        // 3. Zawieszka gwiazda
        . '<div class="zp-el"><div class="zp-opis"><b>3. Gwiazda na choinkę</b>Zrób dziurkę w kółeczku i przewlecz wstążkę.</div>'
        . '<div class="zp-gwiazda-wrap"><svg class="zp-gwiazda" viewBox="0 0 200 200" aria-hidden="true"><polygon points="100,6 126,72 196,74 140,118 160,190 100,148 40,190 60,118 4,74 74,72" fill="#F3D37A" stroke="#6B5A3A" stroke-width="1.6" stroke-dasharray="5 4"/><polygon points="100,26 120,80 176,82 132,116 148,172 100,140 52,172 68,116 24,82 80,80" fill="#E2B04A"/><circle cx="100" cy="40" r="6" fill="#fff" stroke="#6B5A3A" stroke-width="1.2"/></svg>'
        . '<div class="zp-gwiazda-imie reka">' . $imie . '</div><div class="zp-gwiazda-rok">' . ROK . '</div></div></div></div>';
    return strona_swiateczna('zestaw', $zestaw)
        . strona_swiateczna('mapa-strona', '<div class="zp-naglowek">' . wstega('Mapa warsztatu', 'maly') . '<p>Tu dzieją się przygody z listów Psotka. Powieś mapę nad łóżkiem i zaznaczaj miejsca, o których już było w listach.</p></div>' . mapa_ilustrowana());
}

/** Ilustrowana mapa warsztatu: medaliony z ilustracjami połączone ścieżką. */
function mapa_ilustrowana(): string
{
    $miejsca = [
        ['latanie', 'Szkoła Latania', 16, 22],
        ['dom', 'Dom Mikołaja', 50, 30],
        ['wieza', 'Wieża Listów', 84, 18],
        ['hala', 'Hala Zabawek', 16, 72],
        ['piernik', 'Fabryka Pierników', 50, 80],
        ['stajnia', 'Stajnia Reniferów', 84, 66],
    ];
    $h = '<div class="mapa2"><div class="m2-tlo"></div>'
        . '<svg class="m2-sciezka" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><path d="M16 22 C30 14 38 34 50 30 S72 10 84 18 M50 30 C52 46 22 52 16 72 M16 72 C30 92 40 84 50 80 S76 82 84 66 M84 66 C92 50 80 36 84 18" fill="none" stroke="#A8261D" stroke-width=".6" stroke-dasharray="1.6 1.4" vector-effect="non-scaling-stroke"/></svg>'
        . '<div class="m2-roza">N<br>✦</div>';
    foreach ($miejsca as [$plik, $nazwa, $x, $y]) {
        $h .= '<div class="m2-miejsce" style="left:' . $x . '%;top:' . $y . '%"><img src="assets/img/mapa/' . $plik . '.jpg" alt=""><span>' . h($nazwa) . '</span></div>';
    }
    return $h . '<div class="m2-podpis">rys. elf Psotek</div></div>';
}

function html_certyfikatu(array $d, string $gdzie = 'w domu'): string
{
    $p = fn(string $s) => personalizuj($s, $d);
    return html_cert_swiateczny('Certyfikat', 'Lista Grzecznych Dzieci · Adwent ' . ROK, 'Niniejszym potwierdzam, że', $d['imie'],
        $p('przez cały grudzień {wykonywała|wykonywał} misje dobroci, {pomagała|pomagał} ' . $gdzie . ' i {była|był} dla innych {dobra|dobry}, i zostaje {wpisana|wpisany} na Listę Grzecznych Dzieci.'),
        'mikolaj.jpg');
}

/** Okrągła pieczątka tuszem (SVG) z napisem po okręgu. */
function svg_pieczatka(string $srodek): string
{
    $id = 'pk' . substr(md5($srodek . mt_rand()), 0, 6);
    return '<svg class="cs-pieczatka" viewBox="0 0 200 200" aria-hidden="true"><defs><path id="' . $id . '" d="M100 100 m-74 0 a74 74 0 1 1 148 0 a74 74 0 1 1 -148 0"/></defs>'
        . '<circle cx="100" cy="100" r="94" fill="none" stroke="#B3261E" stroke-width="5"/><circle cx="100" cy="100" r="84" fill="none" stroke="#B3261E" stroke-width="2"/>'
        . '<circle cx="100" cy="100" r="52" fill="none" stroke="#B3261E" stroke-width="2"/>'
        . '<text font-family="Fraunces, serif" font-weight="800" font-size="15.5" letter-spacing="3" fill="#B3261E"><textPath href="#' . $id . '" startOffset="0">BIURO MIKOŁAJA ★ LAPONIA ★ LISTA GRZECZNYCH DZIECI ★</textPath></text>'
        . '<text x="100" y="92" text-anchor="middle" font-family="Fraunces, serif" font-weight="800" font-size="13" letter-spacing="1" fill="#B3261E">' . h(mb_strtoupper($srodek)) . '</text>'
        . '<text x="100" y="118" text-anchor="middle" font-family="Fraunces, serif" font-weight="800" font-size="24" fill="#B3261E">' . ROK . '</text>'
        . '<text x="100" y="140" text-anchor="middle" font-size="16" fill="#B3261E">★ ★ ★</text></svg>';
}

/** Gałązka ostrokrzewu (SVG) do rogów certyfikatu. */
function svg_ostrokrzew(string $klasa): string
{
    return '<svg class="ostrokrzew ' . $klasa . '" viewBox="0 0 120 120" aria-hidden="true">'
        . '<path d="M14 62c10-6 16-18 14-30 8 6 18 6 26 0-2 10 4 20 14 24-10 4-16 14-14 24-8-6-18-6-26 0 2-10-4-16-14-18z" fill="#2F5D3A"/>'
        . '<path d="M58 30c8-8 10-20 6-30 8 8 20 10 30 6-6 8-6 20 2 28-10-2-20 2-26 10-2-10-6-12-12-14z" fill="#3E7A4C"/>'
        . '<path d="M28 34 L52 58 M64 6 L74 34" stroke="#1F3F27" stroke-width="2.5" fill="none" stroke-linecap="round"/>'
        . '<circle cx="54" cy="56" r="9" fill="#C0392B"/><circle cx="68" cy="50" r="8" fill="#A8261D"/><circle cx="62" cy="66" r="7.5" fill="#D64535"/>'
        . '<circle cx="51" cy="53" r="2.4" fill="#fff" opacity=".7"/><circle cx="65.5" cy="47.5" r="2" fill="#fff" opacity=".7"/></svg>';
}

/** Świąteczna strona A4: ramka, ostrokrzew w rogach, śnieżynki. */
function strona_swiateczna(string $klasa, string $tresc): string
{
    return '<section class="kartka swiat ' . $klasa . '"><div class="cs-sniezynki" aria-hidden="true"></div><div class="cs-ramka"></div>'
        . svg_ostrokrzew('lg') . svg_ostrokrzew('pg') . svg_ostrokrzew('ld') . svg_ostrokrzew('pd') . $tresc . '</section>';
}

/** Czerwona wstęga z tytułem. */
function wstega(string $t, string $klasa = ''): string
{
    return '<div class="cs-wstega ' . $klasa . '"><span>' . h($t) . '</span></div>';
}

/** Lupa (SVG). */
function svg_lupa(): string
{
    return '<svg class="lupa" viewBox="0 0 48 48" aria-hidden="true"><circle cx="20" cy="20" r="13" fill="#FFF8E1" stroke="#B5842A" stroke-width="4"/><circle cx="16" cy="16" r="4" fill="#fff" opacity=".9"/><path d="M30 30 L43 43" stroke="#7A4E1C" stroke-width="7" stroke-linecap="round"/></svg>';
}

/** Świąteczny certyfikat / dyplom A4 z ilustracją, wstęgą i ostrokrzewem. */
function html_cert_swiateczny(string $tytul, string $pod, string $wstep, string $imie, string $tekstHtml, string $obraz, string $rolaPsotka = 'Świadek: elf Psotek', string $pieczatka = 'Zatwierdzono'): string
{
    return '<section class="kartka certyfikat cert-swiateczny">'
        . '<div class="cs-sniezynki" aria-hidden="true"></div>'
        . '<div class="cs-ramka"></div>'
        . svg_ostrokrzew('lg') . svg_ostrokrzew('pg') . svg_ostrokrzew('ld') . svg_ostrokrzew('pd')
        . '<div class="cs-obraz"><img src="assets/img/' . h($obraz) . '" alt=""></div>'
        . '<div class="cs-wstega"><span>' . h($tytul) . '</span></div>'
        . '<div class="cs-pod">' . h($pod) . '</div>'
        . '<div class="cs-wstep">' . h($wstep) . '</div>'
        . '<div class="cs-imie"><i>★</i>' . h($imie) . '<i>★</i></div>'
        . '<div class="cs-tekst">' . $tekstHtml . '</div>'
        . '<div class="cs-podpisy">'
        . '<div class="cs-osoba"><img class="cs-portret" src="assets/img/av-mikolaj.png" alt=""><span class="reka">Mikołaj</span><i></i>Święty Mikołaj</div>'
        . '<div class="cs-srodek">' . svg_pieczatka($pieczatka) . '</div>'
        . '<div class="cs-osoba"><img class="cs-portret" src="assets/img/av-psotek.png" alt=""><span class="reka">Psotek</span><i></i>' . h($rolaPsotka) . '</div>'
        . '</div>'
        . '<div class="cs-datownik">★ Elfia Poczta ★<b>24 XII ' . ROK . '</b>Laponia</div>'
        . '<div class="cs-stopka">Warsztat Świętego Mikołaja · Laponia · Elfia Poczta</div>'
        . '</section>';
}

/**
 * Gra wigilijna „Wigilijne śledztwo Psotka”: list z zadaniem, instrukcja dla dorosłego,
 * 6 kart z zagadkami do ukrycia w domu (litery hasła PSOTEK), karta detektywa i dyplom.
 */
function html_gry(array $d): string
{
    $p = fn(string $s) => personalizuj($s, $d);
    $karty = [
        ['P', 'Co wieczór kładziesz na niej głowę, a rano jest cała pognieciona. Zajrzyj pod nią!', 'łóżko, pod poduszką', 'Zaśpiewajcie razem jedną zwrotkę ulubionej kolędy.'],
        ['S', 'Stoją parami przy drzwiach i czekają, aż ktoś wsunie w nie stopy. Jeden jest lewy, drugi prawy!', 'buty w przedpokoju', 'Każdy mówi jedną miłą rzecz osobie po swojej prawej stronie.'],
        ['O', 'Odkręcasz kurek i leci z niego woda. Tu myjesz ręce i zęby przed snem.', 'łazienka, przy umywalce', 'Zróbcie najśmieszniejszą minę świata. Kto pierwszy się zaśmieje?'],
        ['T', 'Duża i zimna jak Laponia. Otwierasz ją, gdy masz ochotę na mleko albo jogurt.', 'lodówka (na drzwiach albo obok)', 'Przytulcie się wszyscy naraz, jak pingwiny na mrozie.'],
        ['E', 'Ma szybę, przez którą widać, czy pada śnieg. Wieczorem wypatrujesz przez nią pierwszej gwiazdki.', 'okno', 'Wypatrzcie razem przez okno pierwszą gwiazdkę. Albo wymyślcie, gdzie się schowała.'],
        ['K', 'Codziennie rano czekał tu na Ciebie list ode mnie. Wróć w to miejsce!', 'parapet, na którym leżały listy', 'Hasło gotowe? Powiedzcie je wszyscy razem, głośno!'],
    ];
    $ilu = fn(string $plik) => is_file(__DIR__ . '/../assets/img/' . $plik) ? '<img class="gra-ilu" src="assets/img/' . $plik . '" alt="">' : '';

    // 1. List z zadaniem
    $html = strona_swiateczna('gra-list',
        '<div class="cs-obraz gra-obraz"><img src="assets/img/detektyw.jpg" alt=""></div>' . wstega('Wigilijne śledztwo')
        . '<div class="gra-pismo"><div class="powitanie">' . $p('{Droga Detektywko|Drogi Detektywie} {WOLACZ}!') . '</div>'
        . '<p>' . $p('Mam pilną sprawę. W nocy reniferka Kometka machnęła ogonem i z sań wypadło sześć złotych karteczek. Na każdej jest jedna litera tajnego hasła. Bez tego hasła Mikołaj nie otworzy dziś wieczorem worka z prezentami!') . '</p>'
        . '<p>' . $p('Karteczki spadły prosto do Twojego domu. Każda ma zagadkę, która prowadzi do następnej. Zbierz wszystkie litery i wpisz je na Karcie Detektywa. Możesz poprosić o pomoc całą rodzinę.') . '</p></div>'
        . '<div class="gra-zagadka1">' . svg_lupa() . '<div><b>Zagadka nr 1</b><span>' . h($karty[0][1]) . '</span></div></div>'
        . '<div class="gra-podpis"><div class="reka">Liczę na Ciebie,<br>Psotek</div><img src="assets/img/av-psotek.png" alt=""></div>');

    // 2. Instrukcja dla dorosłego
    $trasa = '';
    foreach ($karty as $i => $k) {
        $trasa .= '<div class="gra-moneta-mala">' . $k[0] . '</div>' . ($i < 5 ? '<i></i>' : '');
    }
    $wiersze = '';
    foreach ($karty as $i => $k) {
        $wiersze .= '<tr><td><span class="gra-moneta-mala">' . $k[0] . '</span></td><td><b>Karteczka ' . ($i + 1) . '</b></td><td>' . h($k[2]) . '</td></tr>';
    }
    $html .= strona_swiateczna('gra-instr',
        '<div class="gra-instr-gora">' . wstega('Dla dorosłego', 'maly') . '<p class="gra-lead">5 minut przygotowań, pół godziny wigilijnej zabawy, np. w oczekiwaniu na pierwszą gwiazdkę.</p></div>'
        . '<div class="gra-trasa">' . $trasa . '</div><p class="gra-trasa-pod">Trasa śledztwa: z liter wychodzi hasło <b>PSOTEK</b></p>'
        . '<ol class="gra-kroki"><li><b>Wydrukuj i wytnij</b> 6 złotych karteczek (strony 3 i 4).</li>'
        . '<li><b>Schowaj karteczki</b> według tabeli, gdy dziecko nie patrzy.</li>'
        . '<li><b>Daj dziecku list</b> od Psotka. Zagadka nr 1 prowadzi do pierwszej kryjówki.</li>'
        . '<li><b>Każda karteczka</b> ma literę, zadanie dla rodziny i zagadkę do następnego miejsca.</li>'
        . '<li><b>Na koniec</b> dziecko odczytuje hasło na Karcie Detektywa, a Ty wręczasz dyplom.</li></ol>'
        . '<table class="gra-tabela2"><tr><th></th><th>Karteczka</th><th>Gdzie ją schować</th></tr>' . $wiersze . '</table>'
        . '<p class="gra-mini">Nie macie któregoś miejsca? Wybierz inne i podpowiedz dziecku po swojemu. Psotek się nie obrazi.</p>');

    // 3–4. Złote karteczki
    foreach (array_chunk($karty, 3, true) as $strona) {
        $html .= '<section class="kartka gra-karty2">';
        foreach ($strona as $i => $k) {
            $nast = $karty[$i + 1][1] ?? null;
            $html .= '<div class="zk-ciecie"><span class="nozyczki">✂</span><div class="zk">'
                . '<div class="zk-moneta"><span>' . $k[0] . '</span></div>'
                . '<div class="zk-tresc"><div class="zk-nr">★ Złota karteczka ' . ($i + 1) . ' z 6 ★</div>'
                . '<div class="zk-zad"><b>Zadanie dla rodziny</b>' . h($k[3]) . '</div>'
                . ($nast ? '<div class="zk-zag">' . svg_lupa() . '<div><b>Następna zagadka</b><span>' . h($nast) . '</span></div></div>'
                         : '<div class="zk-zag ost">' . svg_lupa() . '<div><b>To ostatnia karteczka!</b><span>Wpisz literę na Karcie Detektywa i odczytaj hasło.</span></div></div>')
                . '</div></div></div>';
        }
        $html .= '</section>';
    }

    // 5. Karta detektywa
    $okienka = '';
    for ($i = 1; $i <= 6; $i++) {
        $okienka .= '<div class="kd-ok"><span></span><i>' . $i . '</i></div>';
    }
    $html .= strona_swiateczna('gra-karta-det',
        '<div class="kd-gora"><img src="assets/img/mapa/latanie.jpg" alt="" class="kd-foto">' . wstega('Karta Detektywa', 'maly')
        . '<p class="gra-lead">' . $p('{Detektywka|Detektyw}: **{IMIE}**') . '</p></div>'
        . '<p class="kd-inst">Wpisz literę z każdej złotej karteczki do okienka z jej numerem.</p>'
        . '<div class="kd-okienka">' . $okienka . '</div>'
        . '<div class="kd-haslo"><span>Tajne hasło:</span><i></i></div>'
        . '<p class="gra-mini">Odczytaj je głośno. Jeśli wyszło imię pewnego elfa, sprawa jest rozwiązana!</p>'
        . '<div class="kd-rys"><b>Narysuj swoją najtrudniejszą kryjówkę</b></div>');

    // 6. Dyplom
    $html .= html_cert_swiateczny('Dyplom', $p('{Detektywka|Detektyw} Wigilijnego Śledztwa · ' . ROK), 'Niniejszym potwierdzam, że', $d['imie'],
        $p('{odnalazła|odnalazł} wszystkie złote karteczki, {odczytała|odczytał} tajne hasło i {uratowała|uratował} wigilijny worek z prezentami.'),
        'detektyw.jpg', 'Główny detektyw: elf Psotek', 'Rozwiązano');
    return $html;
}

function mapa_svg(): string
{
    $miejsca = [
        [110, 300, 'Hala Zabawek', '#A8261D'],
        [300, 360, 'Fabryka Pierników', '#C2622D'],
        [470, 250, 'Stajnia Reniferów', '#2F7D4F'],
        [300, 160, 'Dom Mikołaja', '#A8261D'],
        [520, 90, 'Wieża Listów', '#E2B04A'],
        [120, 110, 'Szkoła Latania', '#256B42'],
    ];
    $s = '<svg class="mapa" viewBox="0 0 640 440" role="img" aria-label="Mapa warsztatu Mikołaja">'
        . '<rect x="0" y="0" width="640" height="440" rx="18" fill="#FFF8E6" stroke="#C9B48A" stroke-width="2"/>'
        . '<path d="M110 300 C180 380 240 380 300 360 S440 300 470 250 S360 170 300 160 S420 60 520 90 M300 160 C220 120 170 100 120 110" fill="none" stroke="#A8261D" stroke-width="3" stroke-dasharray="8 8"/>';
    foreach ($miejsca as [$x, $y, $n, $k]) {
        $s .= '<circle cx="' . $x . '" cy="' . $y . '" r="22" fill="' . $k . '"/><circle cx="' . $x . '" cy="' . $y . '" r="9" fill="#FFFDF7"/>'
            . '<text x="' . $x . '" y="' . ($y + 46) . '" text-anchor="middle" font-family="Caveat, cursive" font-size="26" font-weight="700" fill="#A8261D">' . h($n) . '</text>';
    }
    return $s . '<text x="600" y="420" text-anchor="end" font-family="Caveat, cursive" font-size="22" fill="#6B5A3A">rys. elf Psotek</text></svg>';
}


/** Dyplom dla całej grupy przedszkolnej. */
/** Dyplom do wpisania imienia ręcznie (placówki): pusta linia zamiast imienia, tekst bez form zależnych od płci. */
function html_dyplomu_do_wpisania(string $grupa): string
{
    $h = html_cert_swiateczny('Dyplom', 'Pomocnik Mikołaja · Adwent ' . ROK, 'Niniejszym potwierdzam, że', ' ',
        'z grupy „' . h($grupa) . '” należy do Najlepszej Grupy Pomocników Mikołaja. Za misje dobroci, wspólną pracę i uśmiech każdego dnia trafia do Wielkiej Księgi Mikołaja.',
        'prezenty.jpg');
    return str_replace('<div class="cs-imie">', '<div class="cs-imie cs-imie-puste" aria-label="miejsce na imię i nazwisko">', $h);
}

function html_dyplomu_grupy(string $grupa, string $placowka): string
{
    return html_cert_swiateczny('Dyplom', 'Najlepsza Grupa Pomocników Mikołaja · Adwent ' . ROK, 'Niniejszym potwierdzam, że grupa', $grupa,
        ($placowka !== '' ? h($placowka) . '<br>' : '') . 'przez cały grudzień razem wykonywała misje dobroci, pomagała sobie nawzajem i zostaje wpisana do Wielkiej Księgi Mikołaja jako Najlepsza Grupa Pomocników.',
        'prezenty.jpg');
}
