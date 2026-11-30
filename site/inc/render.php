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

function html_listu(array $wpis, array $d, string $klucz): string
{
    $L = tresc_listow(!empty($d['grupowy']));
    $l = in_array($wpis['typ'], ['startowy', 'swieta-start'], true) ? $L[$wpis['typ']] : $L[$wpis['dzien']];
    $p = fn(string $s) => personalizuj($s, $d);
    $html = '<section class="kartka list" id="' . h($klucz) . '">';
    $html .= '<div class="ramka"></div><div class="ramka2"></div>';
    $html .= '<header><div class="marka-rzad"><img src="assets/img/logo-256.png" alt=""><div><div class="nad">Warsztat Świętego Mikołaja · Laponia</div><div class="marka">Elfia Poczta</div>'
        . '<div class="data">' . h(data_listu((int)$wpis['dzien'])) . '</div></div></div>'
        . '<div class="znaczek-druk"><img src="assets/img/znaczek.png" alt=""><svg viewBox="0 0 160 110" aria-hidden="true"><circle cx="48" cy="55" r="40" fill="none" stroke="#2F5D3A" stroke-width="2.5" opacity=".75"/><circle cx="48" cy="55" r="32" fill="none" stroke="#2F5D3A" stroke-width="1.2" opacity=".75"/><text x="48" y="50" text-anchor="middle" font-family="Inter,sans-serif" font-weight="800" font-size="11" fill="#2F5D3A" opacity=".8">LAPONIA</text><text x="48" y="66" text-anchor="middle" font-family="Inter,sans-serif" font-weight="800" font-size="12" fill="#2F5D3A" opacity=".8">' . h(data_stempla((int)$wpis['dzien'])) . '</text><path d="M92 30q8-8 16 0t16 0 16 0 16 0M92 45q8-8 16 0t16 0 16 0 16 0M92 60q8-8 16 0t16 0 16 0 16 0M92 75q8-8 16 0t16 0 16 0 16 0" fill="none" stroke="#2F5D3A" stroke-width="2.2" opacity=".7"/></svg></div></header><hr>';
    $html .= '<div class="pismo"><div class="powitanie">' . $p($l['powitanie']) . '</div>';
    foreach ($l['akapity'] as $a) {
        $html .= '<p>' . $p($a) . '</p>';
    }
    $html .= '</div>';
    $html .= '<div class="misja"><div class="etykieta">' . h($l['misja_etykieta'] ?? 'Misja na dziś') . '</div><div>'
        . $p(ucfirst_pl($l['misja'])) . '</div><div class="check"><span></span>Misja wykonana!</div></div>';
    $html .= '<div class="podpis-rzad"><div class="podpis">' . $p($l['podpis']) . '</div><img class="podpis-elf" src="assets/img/psotek-podpis.png" alt=""></div>';
    if (!empty($l['ps'])) {
        $html .= '<div class="ps">P.S. ' . $p($l['ps']) . '</div>';
    }
    if (!empty($l['dla_rodzica'])) {
        $html .= '<div class="rodzic">Dla rodzica: ' . h($l['dla_rodzica']) . '</div>';
    }
    $html .= '<footer><span>Elfia Poczta · ' . h($l['tytul']) . '</span><span>Poczta Laponia · ' . ROK . '</span></footer>';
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
    return '<section class="kartka dodatki"><h2 class="tytul-dodatku">Legitymacja do wycięcia</h2>'
        . '<div class="legit"><div class="foto">Tu wklej lub narysuj swoje zdjęcie</div><div class="dane">'
        . '<div class="nad zl">Warsztat Świętego Mikołaja</div><div class="legit-tytul">Legitymacja Pomocnika Mikołaja</div>'
        . '<div class="pole"><span>Imię</span><b class="reka">' . h($d['imie']) . '</b></div>'
        . '<div class="pole"><span>Stopień</span><b>Pomocnik Pierwszej Gwiazdki</b></div>'
        . '<div class="pole"><span>Ważna do</span><b>24.12.' . ROK . '</b></div>'
        . '<div class="pole"><span>Numer</span><b>' . ROK . '-' . str_pad((string)$nr, 4, '0', STR_PAD_LEFT) . '</b></div>'
        . '<div class="legit-podpis"><span class="reka">Psotek</span><img src="assets/img/logo-256.png" alt=""></div></div></div>'
        . '<h2 class="tytul-dodatku">Mapa warsztatu Mikołaja</h2>' . mapa_svg() . '</section>';
}

function html_certyfikatu(array $d, string $gdzie = 'w domu'): string
{
    $p = fn(string $s) => personalizuj($s, $d);
    return '<section class="kartka certyfikat"><div class="ramka"></div><div class="ramka2"></div>'
        . '<img class="elf-cert" src="assets/img/av-psotek.png" alt="">'
        . '<div class="nad">Warsztat Świętego Mikołaja · Laponia</div>'
        . '<div class="cert-tytul">CERTYFIKAT</div><div class="cert-pod">Lista Grzecznych Dzieci · Adwent ' . ROK . '</div>'
        . '<div class="cert-tekst">Niniejszym potwierdzam, że</div><div class="cert-imie">' . h($d['imie']) . '</div>'
        . '<div class="cert-tekst">' . $p('przez cały grudzień {wykonywała|wykonywał} misje dobroci, {pomagała|pomagał} ' . $gdzie . ' i {była|był} dla innych {dobra|dobry}, i zostaje {wpisana|wpisany} na Listę Grzecznych Dzieci.') . '</div>'
        . '<div class="cert-podpisy"><div><span class="reka">Mikołaj</span><i></i>Święty Mikołaj</div>'
        . '<div class="pieczec pieczec-logo"><img src="assets/img/logo-256.png" alt=""></div>'
        . '<div><span class="reka">Psotek</span><i></i>Świadek: elf Psotek</div></div></section>';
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
    $html = '<section class="kartka list gra-strona"><div class="ramka"></div><div class="ramka2"></div>'
        . '<header><div class="marka-rzad"><img src="assets/img/logo-256.png" alt=""><div><div class="nad">Warsztat Świętego Mikołaja · Laponia</div><div class="marka">Wigilijne śledztwo</div><div class="data">24 grudnia</div></div></div></header><hr>'
        . '<div class="pismo"><div class="powitanie">' . $p('{Droga Detektywko|Drogi Detektywie} {WOLACZ}!') . '</div>'
        . '<p>' . $p('Mam pilną sprawę. W nocy reniferka Kometka machnęła ogonem i z sań wypadło sześć złotych karteczek. Na każdej jest jedna litera tajnego hasła. Bez tego hasła Mikołaj nie otworzy dziś wieczorem drzwi do worka z prezentami!') . '</p>'
        . '<p>' . $p('Karteczki spadły prosto do Twojego domu. Każda ma zagadkę, która prowadzi do następnej. Zbierz wszystkie litery, wpisz je na Karcie Detektywa i odczytaj hasło. Możesz poprosić o pomoc całą rodzinę. Detektywi zawsze pracują w drużynie.') . '</p>'
        . '<p>' . $p('Pierwsza zagadka jest tutaj, na dole. Powodzenia, {Pomocniczko|Pomocniku} Mikołaja!') . '</p></div>'
        . '<div class="misja gra-start"><strong>Zagadka nr 1:</strong> ' . h($karty[0][1]) . '</div>'
        . '<div class="podpis-rzad"><div class="podpis">Liczę na Ciebie,<br>Psotek</div><img class="podpis-elf" src="assets/img/psotek-podpis.png" alt=""></div>'
        . '</section>';

    // 2. Instrukcja dla dorosłego
    $html .= '<section class="kartka gra-instrukcja"><div class="ramka"></div><div class="ramka2"></div>'
        . '<h2 class="gra-h">Dla dorosłego: jak przygotować grę</h2>'
        . '<p class="gra-lead">Zajmie Ci to 5 minut, a dzieciom da pół godziny wigilijnej zabawy, np. w oczekiwaniu na pierwszą gwiazdkę.</p>'
        . '<ol class="gra-lista"><li>Wydrukuj wszystkie strony. Wytnij 6 kart z zagadkami (strony 3 i 4).</li>'
        . '<li>Daj dziecku list od Psotka (strona 1). Zagadka nr 1 prowadzi do pierwszej kryjówki.</li>'
        . '<li>Schowaj karty według tabeli poniżej. W każdej kryjówce leży karta z literą i zagadką do następnego miejsca.</li>'
        . '<li>Dziecko wpisuje litery na Karcie Detektywa (strona 5). Hasło to <b>PSOTEK</b>.</li>'
        . '<li>Na koniec wręcz Dyplom Detektywa (strona 6). Możesz położyć go na parapecie, tam gdzie listy.</li></ol>'
        . '<table class="gra-tabela"><tr><th>Karta</th><th>Gdzie ją schować</th></tr>';
    foreach ($karty as $i => $k) {
        $html .= '<tr><td>' . ($i + 1) . ' (litera ' . $k[0] . ')</td><td>' . h($k[2]) . '</td></tr>';
    }
    $html .= '</table><p class="gra-mini">Karta 1 trafia do kryjówki, do której prowadzi zagadka z listu. Każda kolejna karta leży tam, dokąd prowadzi zagadka z poprzedniej. Nie macie któregoś miejsca? Wybierzcie inne i podpowiedzcie dziecku. Każda karta ma też zadanie dla całej rodziny.</p>'
        . '</section>';

    // 3–4. Karty z zagadkami (po 3 na stronę)
    foreach (array_chunk($karty, 3, true) as $strona) {
        $html .= '<section class="kartka gra-karty">';
        foreach ($strona as $i => $k) {
            $nast = $karty[$i + 1][1] ?? null;
            $html .= '<div class="gra-karta"><div class="gra-litera">' . $k[0] . '</div><div class="gra-tresc">'
                . '<div class="gra-nr">Złota karteczka ' . ($i + 1) . ' z 6</div>'
                . '<div class="gra-zad"><b>Zadanie dla rodziny:</b> ' . h($k[3]) . '</div>'
                . ($nast ? '<div class="gra-zagadka"><b>Następna zagadka:</b> ' . h($nast) . '</div>' : '<div class="gra-zagadka"><b>To ostatnia karteczka!</b> Wpisz literę na Karcie Detektywa i odczytaj hasło.</div>')
                . '</div></div>';
        }
        $html .= '<div class="gra-ciecie">✂ Wytnij karteczki wzdłuż przerywanych linii</div></section>';
    }

    // 5. Karta detektywa
    $html .= '<section class="kartka gra-detektyw"><div class="ramka"></div><div class="ramka2"></div>'
        . $ilu('detektyw.webp') . '<h2 class="gra-h">Karta Detektywa</h2>'
        . '<p class="gra-lead">' . $p('{Detektywka|Detektyw}: **{IMIE}**. Wpisz literę z każdej złotej karteczki do okienka z jej numerem.') . '</p>'
        . '<div class="gra-okienka">';
    for ($i = 1; $i <= 6; $i++) {
        $html .= '<div><span></span><i>' . $i . '</i></div>';
    }
    $html .= '</div><p class="gra-lead">Hasło brzmi: ________________</p>'
        . '<p class="gra-mini">Odczytaj je głośno. Jeśli wyszło imię pewnego elfa, sprawa jest rozwiązana!</p>'
        . '<div class="gra-pole"><b>Narysuj, jak wyglądała Twoja najtrudniejsza kryjówka:</b></div></section>';

    // 6. Dyplom
    $html .= '<section class="kartka certyfikat"><div class="ramka"></div><div class="ramka2"></div>'
        . '<img class="elf-cert" src="assets/img/av-psotek.png" alt="">'
        . '<div class="nad">Warsztat Świętego Mikołaja · Laponia</div>'
        . '<div class="cert-tytul">DYPLOM</div><div class="cert-pod">' . $p('{Detektywka|Detektyw} Wigilijnego Śledztwa · ' . ROK) . '</div>'
        . '<div class="cert-tekst">Niniejszym potwierdzam, że</div><div class="cert-imie">' . h($d['imie']) . '</div>'
        . '<div class="cert-tekst">' . $p('{odnalazła|odnalazł} wszystkie złote karteczki, {odczytała|odczytał} tajne hasło i {uratowała|uratował} wigilijny worek z prezentami.') . '</div>'
        . '<div class="cert-podpisy"><div><span class="reka">Mikołaj</span><i></i>Święty Mikołaj</div>'
        . '<div class="pieczec pieczec-logo"><img src="assets/img/logo-256.png" alt=""></div>'
        . '<div><span class="reka">Psotek</span><i></i>Główny detektyw: elf Psotek</div></div></section>';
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
function html_dyplomu_grupy(string $grupa, string $placowka): string
{
    return '<section class="kartka certyfikat"><div class="ramka"></div><div class="ramka2"></div>'
        . '<img class="elf-cert" src="assets/img/av-psotek.png" alt="">'
        . '<div class="nad">Warsztat Świętego Mikołaja · Laponia</div>'
        . '<div class="cert-tytul">DYPLOM</div><div class="cert-pod">Najlepsza Grupa Pomocników Mikołaja · Adwent ' . ROK . '</div>'
        . '<div class="cert-tekst">Niniejszym potwierdzam, że grupa</div><div class="cert-imie">' . h($grupa) . '</div>'
        . '<div class="cert-tekst">' . ($placowka !== '' ? h($placowka) . '<br>' : '') . 'przez cały grudzień razem wykonywała misje dobroci, pomagała sobie nawzajem i zostaje wpisana do Wielkiej Księgi Mikołaja jako Najlepsza Grupa Pomocników.</div>'
        . '<div class="cert-podpisy"><div><span class="reka">Mikołaj</span><i></i>Święty Mikołaj</div>'
        . '<div class="pieczec pieczec-logo"><img src="assets/img/logo-256.png" alt=""></div>'
        . '<div><span class="reka">Psotek</span><i></i>Świadek: elf Psotek</div></div></section>';
}
