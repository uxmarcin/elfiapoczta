<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/render.php';

$id = (string)($_GET['id'] ?? '');
$t = (string)($_GET['t'] ?? '');
$blad = null;
$z = null;

if ($id === '' || !hash_equals(podpis($id), $t)) {
    $blad = 'Ten link jest niepoprawny. Sprawdź, czy skopiowałeś go w całości z maila.';
} else {
    try {
        $z = zamowienie(stripe('GET', 'checkout/sessions/' . rawurlencode($id)));
        if (!$z['oplacone']) {
            $blad = 'Płatność jeszcze się nie zakończyła. Odśwież stronę za chwilę.';
        }
    } catch (Throwable $e) {
        $blad = 'Nie udało się wczytać zamówienia. Spróbuj ponownie za chwilę.';
    }
}
$dzis = dzien_grudnia(time());
?><!doctype html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Listy od Psotka – Elfia Poczta</title>
<link rel="icon" href="favicon.ico" sizes="any"><link rel="apple-touch-icon" href="apple-touch-icon.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;700&family=Nunito:wght@500;600;700;800;900&family=Fredoka:wght@600;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="assets/listy.css?v=<?= @filemtime(__DIR__.'/assets/listy.css') ?>">
</head>
<body>
<div class="pasek nie-drukuj">
  <a href="./" class="logo"><img src="assets/img/logo-256.png" alt=""><span>Elfia Poczta</span></a>
  <?php if ($z && !$blad): ?>
  <label class="ilu-przelacznik"><input type="checkbox" id="z-ilustracjami"> <span>Drukuj też duże ilustracje na osobnych kartkach</span></label>
  <button type="button" onclick="window.print()">Drukuj wszystko</button>
  <?php endif; ?>
</div>

<?php if ($blad): ?>
  <main class="info nie-drukuj"><img class="elf-info" src="assets/img/av-psotek.png" alt="" width="160"><h1>Ups!</h1><p><?= h($blad) ?></p></main>
<?php else:
  // Jednostki: dziecko (rodzice, listy imienne) albo grupa (placówka, listy do grupy)
  $grupowe = !empty($z['placowka']) && $z['wariant'] === 'grupa';
  $jedn = [];
  if ($grupowe) {
      foreach ($z['grupy'] as $gi => $gn) {
          $jedn[] = ['imie' => $gn, 'wolacz' => $gn, 'plec' => 'c', 'o1' => '', 'o2' => '', 'o3' => '', 'grupowy' => true,
              'dzieci' => array_values(array_filter($z['dzieci'], fn($x) => $x['grupa'] === $gi))];
      }
  } else {
      $jedn = $z['dzieci'];
  }
  $wiele = count($jedn) > 1;
  $hurt = !empty($z['placowka']) && $z['wariant'] === 'imienne';
  $gdzie = !empty($z['placowka']) ? 'w przedszkolu' : 'w domu';
  $jutro = $dzis + 1;
  $grupy = function (array $plan): array {
      $g = ['adwent' => [], 'swieta' => []];
      foreach ($plan as $n => $w) {
          $sw = $w['typ'] === 'swieta-start' || ($w['dzien'] !== null && $w['dzien'] > 24);
          $g[$sw ? 'swieta' : 'adwent'][] = [$n, $w];
      }
      return $g;
  };
  $krotko = fn(int $d) => $d > 31 ? ($d - 31) . ' sty' : $d . ' gru';
  $zId = function (string $html, string $id): string { return preg_replace('/<section class="kartka/', '<section id="' . $id . '" class="kartka', $html, 1); };
?>
  <main class="info nie-drukuj">
    <h1>Listy od Psotka są gotowe!</h1>
    <?php if (!empty($z['placowka'])): ?><p class="uwaga"><?= $grupowe ? 'Każdego dnia przeczytajcie list na głos całej grupie i wykonajcie razem misję. Na koniec rozdajcie imienne certyfikaty i powieście dyplom grupy.' : 'Każde dziecko ma swoje listy. Przycisk „Ten dzień dla wszystkich” drukuje list na wybrany dzień dla całej grupy naraz.' ?></p><?php endif; ?>
    <p>Twoje zamówienie: <strong><?= h($z['pakiet_nazwa']) ?></strong>. Drukuj na zwykłym papierze A4, najlepiej w kolorze. Co wieczór o 18:00 przypomnimy Ci mailem, który list wydrukować na następny dzień.</p>
    <?php $kontynuacja = kontynuacja($z); if ($kontynuacja): ?>
    <p class="dokoncz">Psotek może pisać dalej, aż do Wigilii: <b><?= (int)$kontynuacja['liczba'] ?> kolejnych poranków od <?= h(data_listu($kontynuacja['od'])) ?></b> za <?= h(number_format($kontynuacja['kwota'] / 100, $kontynuacja['kwota'] % 100 ? 2 : 0, ',', ' ')) ?> zł. Dopłacasz tylko różnicę do ceny całego Adwentu. <a href="<?= h(link_dokup($z['id'])) ?>">Dokończ Adwent</a></p>
    <?php endif; ?>
    <ol class="jak-drukowac">
      <li><b>Wybierz dzień</b> w pasku u góry.</li>
      <li><b>Kliknij „Drukuj ten list”</b> przy liście na jutro.</li>
      <li><?= !empty($z['placowka']) ? '<b>Rano przeczytajcie go</b> ' . ($grupowe ? 'całej grupie i zróbcie razem misję.' : 'dzieciom albo rozdajcie każdemu jego list.') : '<b>Połóż go wieczorem</b> na parapecie, zanim dziecko zaśnie.' ?></li>
    </ol>
  </main>

  <nav class="nawigacja nie-drukuj" id="nawigacja" aria-label="Spis listów">
    <?php if ($wiele): ?>
    <div class="nav-dzieci" role="tablist">
      <?php foreach ($jedn as $i => $d): ?><button type="button" role="tab" data-dziecko="<?= $i ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"><?= h($d['imie']) ?></button><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php foreach ($jedn as $i => $d): $g = $grupy($z['plan']); ?>
    <div class="nav-rzad" data-dla="<?= $i ?>"<?= $i > 0 ? ' hidden' : '' ?>>
      <?php if ($g['adwent']): ?><div class="nav-grupa"><span class="nav-etykieta">Listy adwentowe</span><?php foreach ($g['adwent'] as [$n, $w]): $k = 'c' . $i . '-d' . $w['dzien'] . '-' . $w['typ']; ?><a href="#<?= h($k) ?>-bar" class="<?= $w['dzien'] === $jutro ? 'jutro' : ($w['dzien'] <= $dzis && $dzis > 0 ? 'minal' : '') ?>"><?= h($krotko((int)$w['dzien'])) ?><?= $w['dzien'] === $jutro ? ' · jutro' : '' ?></a><?php endforeach; ?></div><?php endif; ?>
      <?php if ($g['swieta']): ?><div class="nav-grupa swieta"><span class="nav-etykieta">Listy świąteczne</span><?php foreach ($g['swieta'] as [$n, $w]): $k = 'c' . $i . '-d' . $w['dzien'] . '-' . $w['typ']; ?><a href="#<?= h($k) ?>-bar" class="<?= $w['dzien'] === $jutro ? 'jutro' : '' ?>"><?= h($krotko((int)$w['dzien'])) ?></a><?php endforeach; ?></div><?php endif; ?>
      <div class="nav-grupa dodatki"><span class="nav-etykieta">Dodatki do druku</span><a href="#c<?= $i ?>-legitymacja-bar"><?= $grupowe ? 'Dyplom grupy' : 'Zestaw i mapa' ?></a><a href="#c<?= $i ?>-certyfikat-bar"><?= $grupowe ? 'Certyfikaty' : 'Certyfikat' ?></a><?php if ($grupowe): ?><a href="#c<?= $i ?>-wpisz-bar">Dyplom do wpisania</a><?php endif; ?><?php if ($z['magia']): ?><a href="#c<?= $i ?>-gra-bar" class="gra">Gra wigilijna</a><?php endif; ?></div>
    </div>
    <?php endforeach; ?>
  </nav>

  <?php foreach ($jedn as $i => $d): $g = $grupy($z['plan']); $razem = count($z['plan']); ?>
  <div class="dla-dziecka" data-dla="<?= $i ?>">
    <?php foreach (['adwent' => 'Listy adwentowe', 'swieta' => 'Listy świąteczne'] as $gk => $gt): if (!$g[$gk]) { continue; } ?>
      <h2 class="sekcja-naglowek nie-drukuj"><?= $gt ?><?= $wiele ? ' · ' . h($d['imie']) : '' ?><small><?= count($g[$gk]) ?> <?= count($g[$gk]) === 1 ? 'list' : (count($g[$gk]) < 5 ? 'listy' : 'listów') ?></small></h2>
      <?php foreach ($g[$gk] as [$n, $w]): $k = 'c' . $i . '-d' . $w['dzien'] . '-' . $w['typ']; ?>
        <div class="list-bar nie-drukuj<?= $w['dzien'] === $jutro ? ' jutro' : '' ?>" id="<?= h($k) ?>-bar"><span class="lb-data"><b><?= h(data_listu((int)$w['dzien'])) ?></b> · list <?= $n + 1 ?> z <?= $razem ?><?= $w['dzien'] === $jutro ? '<em>Na jutro rano</em>' : '' ?></span><span id="dzien-<?= (int)$w['dzien'] ?>"></span><?php if ($hurt && $wiele): ?><button type="button" class="wszyscy" data-dzien-wszyscy="<?= h($w['dzien'] . '-' . $w['typ']) ?>">Ten dzień dla wszystkich (<?= count($jedn) ?>)</button><?php endif; ?><button type="button" data-cel="<?= h($k) ?>">Drukuj ten list</button></div>
        <?= html_listu($w, $d, $k) ?>
        <?= html_ilustracji($w, $k) ?>
      <?php endforeach; ?>
    <?php endforeach; ?>

    <h2 class="sekcja-naglowek nie-drukuj">Dodatki do druku<?= $wiele ? ' · ' . h($d['imie']) : '' ?><small>w zestawie</small></h2>
    <?php if ($grupowe): ?>
    <div class="list-bar nie-drukuj dodatek" id="c<?= $i ?>-legitymacja-bar"><span class="lb-data"><b>Dyplom dla całej grupy</b> · do powieszenia w sali po ostatnim liście</span><button type="button" data-cel="c<?= $i ?>-legitymacja">Drukuj</button></div>
    <?= $zId(html_dyplomu_grupy($d['imie'], (string)$z['placowka_nazwa']), 'c' . $i . '-legitymacja') ?>
    <div class="list-bar nie-drukuj dodatek" id="c<?= $i ?>-certyfikat-bar"><span class="lb-data"><b>Imienne certyfikaty</b> · <?= count($d['dzieci']) ?: 'brak listy dzieci, wydrukuj dyplom grupy albo dyplomy do wpisania imienia poniżej' ?><?= count($d['dzieci']) ? ' ' . (count($d['dzieci']) === 1 ? 'certyfikat' : 'certyfikatów') . ', po jednym dla każdego dziecka' : '' ?></span><?php if ($d['dzieci']): ?><button type="button" data-cel="c<?= $i ?>-certyfikat">Drukuj wszystkie</button><?php endif; ?></div>
    <?php if ($d['dzieci']): ?><div id="c<?= $i ?>-certyfikat" class="gra-paczka"><?php foreach ($d['dzieci'] as $dz): ?><?= html_certyfikatu($dz, $gdzie) ?><?php endforeach; ?></div><?php endif; ?>
    <div class="list-bar nie-drukuj dodatek" id="c<?= $i ?>-wpisz-bar"><span class="lb-data"><b>Dyplom do wpisania imienia</b> · wydrukuj tyle, ile dzieci w grupie, i wpisz imię i nazwisko ręcznie</span><button type="button" data-cel="c<?= $i ?>-wpisz">Drukuj</button></div>
    <?= $zId(html_dyplomu_do_wpisania($d['imie']), 'c' . $i . '-wpisz') ?>
    <?php else: ?>
    <div class="list-bar nie-drukuj dodatek" id="c<?= $i ?>-legitymacja-bar"><span class="lb-data"><b>Zestaw Pomocnika i mapa warsztatu</b> · legitymacja, order i gwiazda na choinkę do wycięcia (2 strony)</span><button type="button" data-cel="c<?= $i ?>-legitymacja">Drukuj</button></div>
    <div id="c<?= $i ?>-legitymacja" class="gra-paczka"><?= html_legitymacji($d, crc32($z['id'] . $i) % 9000 + 1000) ?></div>
    <div class="list-bar nie-drukuj dodatek" id="c<?= $i ?>-certyfikat-bar"><span class="lb-data"><b>Certyfikat Grzecznego Dziecka</b> · do wręczenia w Wigilię</span><button type="button" data-cel="c<?= $i ?>-certyfikat">Drukuj</button></div>
    <?= $zId(html_certyfikatu($d, $gdzie), 'c' . $i . '-certyfikat') ?>
    <?php endif; ?>
    <?php if ($z['magia']): ?>
    <div class="list-bar nie-drukuj dodatek gra" id="c<?= $i ?>-gra-bar"><span class="lb-data"><b>Gra wigilijna: Wigilijne śledztwo Psotka</b> · 6 stron, wydrukuj 23 grudnia</span><span id="gra-<?= (int)$i ?>"></span><button type="button" data-cel="c<?= $i ?>-gra">Drukuj grę</button></div>
    <div id="c<?= $i ?>-gra" class="gra-paczka"><?= html_gry($d) ?></div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
<?php endif; ?>

<script>
(function () {
  var cb = document.getElementById('z-ilustracjami');
  if (!cb) { return; }
  try { cb.checked = localStorage.getItem('elfia-ilu2') === '1'; } catch (e) {}
  var ustaw = function () { document.body.classList.toggle('bez-ilustracji', !cb.checked); try { localStorage.setItem('elfia-ilu2', cb.checked ? '1' : '0'); } catch (e) {} };
  cb.addEventListener('change', ustaw); ustaw();
})();
// Wysokość górnego paska, żeby nawigacja przyklejała się tuż pod nim
(function () { var p = document.querySelector('.pasek'), n = document.getElementById('nawigacja'); if (!p) { return; } var u = function () { document.documentElement.style.setProperty('--pasek', p.offsetHeight + 'px'); document.documentElement.style.scrollPaddingTop = (p.offsetHeight + (n ? n.offsetHeight : 0) + 12) + 'px'; }; u(); window.addEventListener('resize', u); })();
// Dzieci: zakładki
document.querySelectorAll('[data-dziecko]').forEach(function (b) {
  b.addEventListener('click', function () {
    var i = b.getAttribute('data-dziecko');
    document.querySelectorAll('[data-dziecko]').forEach(function (x) { x.setAttribute('aria-selected', String(x === b)); });
    document.querySelectorAll('.nav-rzad').forEach(function (r) { r.hidden = r.getAttribute('data-dla') !== i; });
    var sek = document.querySelector('.dla-dziecka[data-dla="' + i + '"]'); if (sek) { sek.scrollIntoView({ behavior: 'smooth' }); }
  });
});
// Podświetlenie aktywnego dnia w nawigacji i przewinięcie paska do niego
(function () {
  var linki = {}; document.querySelectorAll('.nav-rzad a').forEach(function (a) { linki[a.getAttribute('href').slice(1)] = a; });
  var bary = document.querySelectorAll('.list-bar');
  if (!('IntersectionObserver' in window) || !bary.length) { return; }
  var io = new IntersectionObserver(function (w) {
    w.forEach(function (e) {
      if (!e.isIntersecting) { return; }
      var a = linki[e.target.id]; if (!a) { return; }
      document.querySelectorAll('.nav-rzad a.aktywny').forEach(function (x) { x.classList.remove('aktywny'); });
      a.classList.add('aktywny');
      var r = a.parentElement; if (r.scrollWidth > r.clientWidth) { r.scrollLeft = a.offsetLeft - r.offsetLeft - 60; }
    });
  }, { rootMargin: '0px 0px -68% 0px' });
  bary.forEach(function (b) { io.observe(b); });
})();
document.querySelectorAll('[data-dzien-wszyscy]').forEach(function (b) {
  b.addEventListener('click', function () {
    var kon = '-d' + b.getAttribute('data-dzien-wszyscy');
    var wyb = [];
    document.querySelectorAll('.kartka[id]').forEach(function (k) { if (k.id.slice(-kon.length) === kon || k.id.slice(-(kon.length + 4)) === kon + '-ilu') { k.classList.add('wybrany'); wyb.push(k); } });
    document.querySelectorAll('.dla-dziecka').forEach(function (d) { d.classList.add('ma-wybrane'); });
    document.body.classList.add('tryb-jeden');
    window.print();
    setTimeout(function () { document.body.classList.remove('tryb-jeden'); wyb.forEach(function (k) { k.classList.remove('wybrany'); }); }, 500);
  });
});
document.querySelectorAll('[data-cel]').forEach(function (b) {
  b.addEventListener('click', function () {
    var cel = document.getElementById(b.getAttribute('data-cel'));
    document.body.classList.add('tryb-jeden');
    var ilu = document.getElementById(b.getAttribute('data-cel') + '-ilu');
    cel.classList.add('wybrany'); if (ilu) { ilu.classList.add('wybrany'); }
    window.print();
    setTimeout(function () { document.body.classList.remove('tryb-jeden'); cel.classList.remove('wybrany'); if (ilu) { ilu.classList.remove('wybrany'); } }, 500);
  });
});

(function(){function sk(){var w=document.documentElement.clientWidth;document.documentElement.style.setProperty('--skala-a4',Math.min(1,(w-16)/794).toFixed(4));}sk();addEventListener('resize',sk);})();
</script>
</body>
</html>
