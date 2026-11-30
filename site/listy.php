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
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;700&family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="assets/listy.css">
</head>
<body>
<div class="pasek nie-drukuj">
  <a href="./" class="logo"><img src="assets/img/logo-256.png" alt="">Elfia Poczta</a>
  <?php if ($z && !$blad): ?>
  <label class="ilu-przelacznik"><input type="checkbox" id="z-ilustracjami" checked> Drukuj z ilustracjami</label>
  <button type="button" onclick="window.print()">Drukuj wszystko</button>
  <?php endif; ?>
</div>

<?php if ($blad): ?>
  <main class="info nie-drukuj"><img class="elf-info" src="assets/img/av-psotek.png" alt="" width="160"><h1>Ups!</h1><p><?= h($blad) ?></p></main>
<?php else: ?>
  <main class="info nie-drukuj">
    <h1>Listy od Psotka są gotowe!</h1>
    <p>Twoje zamówienie: <strong><?= h($z['pakiet_nazwa']) ?></strong>. Drukuj na zwykłym papierze A4. Kliknij „Drukuj wszystko” albo wydrukuj pojedynczy list przyciskiem przy nim. Co wieczór o 18:00 przypomnimy Ci mailem o liście na następny dzień.</p>
    <?php if ($z['magia']): ?><p class="uwaga">Na końcu znajdziesz też <a href="#gra-0">Wigilijne śledztwo Psotka</a>, czyli grę dla całej rodziny na 24 grudnia. Wydrukuj ją dzień wcześniej.</p><?php endif; ?>
    <nav class="spis">
      <?php foreach ($z['dzieci'] as $i => $d): foreach ($z['plan'] as $w): $k = 'c' . $i . '-d' . $w['dzien'] . '-' . $w['typ']; ?>
        <a href="#<?= h($k) ?>" class="<?= $w['dzien'] === $dzis + 1 ? 'jutro' : '' ?>"><?= count($z['dzieci']) > 1 ? h($d['imie']) . ' · ' : '' ?><?= h(data_listu((int)$w['dzien'])) ?></a>
      <?php endforeach; endforeach; ?>
    </nav>
  </main>

  <?php foreach ($z['dzieci'] as $i => $d): ?>
    <?php foreach ($z['plan'] as $n => $w): $k = 'c' . $i . '-d' . $w['dzien'] . '-' . $w['typ']; ?>
      <div class="drukuj-jeden nie-drukuj" id="dzien-<?= (int)$w['dzien'] ?>"><button type="button" data-cel="<?= h($k) ?>">Drukuj tylko ten list</button></div>
      <?= html_listu($w, $d, $k) ?>
      <?= html_ilustracji($w, $k) ?>
      <?php if ($n === 0): ?><?= html_legitymacji($d, crc32($z['id'] . $i) % 9000 + 1000) ?><?php endif; ?>
    <?php endforeach; ?>
    <?= html_certyfikatu($d) ?>
    <?php if ($z['magia']): ?><div class="drukuj-jeden nie-drukuj gra-naglowek" id="gra-<?= (int)$i ?>"><b>Wigilijne śledztwo Psotka</b> · gra dla całej rodziny na 24 grudnia (6 stron)</div><?= html_gry($d) ?><?php endif; ?>
  <?php endforeach; ?>
<?php endif; ?>

<script>
(function () {
  var cb = document.getElementById('z-ilustracjami');
  if (!cb) { return; }
  try { cb.checked = localStorage.getItem('elfia-ilu') !== '0'; } catch (e) {}
  var ustaw = function () { document.body.classList.toggle('bez-ilustracji', !cb.checked); try { localStorage.setItem('elfia-ilu', cb.checked ? '1' : '0'); } catch (e) {} };
  cb.addEventListener('change', ustaw); ustaw();
})();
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
</script>
</body>
</html>
