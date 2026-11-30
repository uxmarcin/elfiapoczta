<?php
// „Dokończ Adwent”: dalszy ciąg krótszej serii aż do Wigilii, za różnicę ceny.
declare(strict_types=1);

require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/maile.php';

$id = (string)($_GET['id'] ?? '');
$t = (string)($_GET['t'] ?? '');
$blad = (string)($_GET['blad'] ?? '');
$z = null;
$k = null;
if ($id !== '' && hash_equals(podpis($id), $t)) {
    try {
        $z = zamowienie(stripe('GET', 'checkout/sessions/' . rawurlencode($id)));
        $k = $z['oplacone'] ? kontynuacja($z) : null;
    } catch (Throwable $e) {
        $z = null;
    }
}
$slowo = fn(int $n) => $n === 1 ? 'list' : (in_array($n % 10, [2, 3, 4], true) && !in_array($n % 100, [12, 13, 14], true) ? 'listy' : 'listów');
?><!doctype html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Dokończ Adwent z Psotkiem – Elfia Poczta</title>
<link rel="icon" href="favicon.ico" sizes="any">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=Fraunces:opsz,wght@9..144,700&family=Nunito:wght@400;800&display=swap">
<style>
body{margin:0;min-height:100vh;background:#F3E9D6;color:#3B2A1E;font-family:Nunito,Arial,sans-serif;display:flex;align-items:center;justify-content:center;padding:24px;box-sizing:border-box;text-align:center}
main{max-width:560px;background:#FFFBF3;border:1px solid #E6D3AE;border-radius:24px;padding:36px 28px 32px;box-shadow:0 10px 0 #E6D3AE,0 20px 40px rgba(59,42,30,.08);position:relative;overflow:hidden}
main::before{content:"";position:absolute;left:0;right:0;top:0;height:6px;background:repeating-linear-gradient(90deg,#A8261D 0 28px,#FFFBF3 28px 40px,#2F5D3A 40px 68px,#FFFBF3 68px 80px)}
h1{font-family:Fraunces,Georgia,serif;font-size:34px;margin:8px 0 12px;line-height:1.15}
p{color:#6B5A3A;line-height:1.6;font-size:17px}
p b{color:#3B2A1E}
.cena{font-family:Fraunces,Georgia,serif;font-size:44px;color:#A8261D;margin:6px 0 0}
.cena small{display:block;font-family:Nunito,Arial,sans-serif;font-size:14px;color:#6B5A3A;font-weight:400}
.btn{display:inline-flex;align-items:center;min-height:54px;padding:0 30px;border-radius:999px;background:#A8261D;color:#fff;font-weight:800;border:0;font-size:17px;margin-top:10px;box-shadow:0 5px 0 #7A1A13;cursor:pointer;font-family:inherit}
.zgoda{display:flex;gap:10px;text-align:left;font-size:13px;line-height:1.5;color:#6B5A3A;margin:18px 0 6px;align-items:flex-start}
.zgoda input{margin-top:3px;width:18px;height:18px;flex:none}
.blad{background:#FBE3DF;color:#7E1A13;border-radius:12px;padding:10px 14px;font-size:15px}
.reka{font-family:Caveat,cursive;font-size:28px;color:#2F5D3A;margin:14px 0 0}
img.elf{width:120px;height:auto}
</style>
</head>
<body>
<main>
  <img class="elf" src="assets/img/psotek-podpis.png" alt="Elf Psotek">
<?php if ($z && $k): ?>
  <h1>Psotek może pisać dalej, aż do Wigilii</h1>
  <p>Do: <b><?= h(mail_adresaci($z)) ?></b><br><?= $k['liczba'] ?> <?= $slowo($k['liczba']) ?>, codziennie rano od <b><?= h(data_listu($k['od'])) ?></b> do Wigilii. Po drodze <?= $k['od'] <= 13 ? 'zaginiony Złoty Dzwoneczek, ' : '' ?>lot sań i certyfikat na Wigilię.</p>
  <div class="cena"><?= h(mail_zl($k['kwota'])) ?><small>dopłacasz tylko różnicę do ceny całego Adwentu</small></div>
  <?php if ($blad !== ''): ?><p class="blad"><?= h($blad) ?></p><?php endif; ?>
  <form method="post" action="api/dokup.php">
    <input type="hidden" name="id" value="<?= h($id) ?>"><input type="hidden" name="t" value="<?= h($t) ?>">
    <label class="zgoda"><input type="checkbox" name="zgoda" value="1" required><span>Akceptuję <a href="regulamin.html" target="_blank">regulamin</a> i proszę o dostarczenie listów od razu po płatności. Wiem, że po rozpoczęciu dostarczania treści cyfrowej tracę prawo do odstąpienia od umowy.</span></label>
    <button class="btn" type="submit">Dokończ Adwent: <?= h(mail_zl($k['kwota'])) ?></button>
  </form>
  <p style="font-size:14px">Dane dziecka już mamy, nic nie musisz wpisywać. Nowe listy dostaniesz od razu po płatności, a przypomnienia przyjdą jak dotąd.</p>
  <p class="reka">Ściskam mocno, Psotek</p>
<?php elseif ($z): ?>
  <h1>Psotek pisze już do Wigilii</h1>
  <p>To zamówienie obejmuje już listy aż do Wigilii albo nie da się go przedłużyć. Masz pytanie? Napisz na <a href="mailto:kontakt@elfiapoczta.pl">kontakt@elfiapoczta.pl</a>.</p>
  <p><a href="<?= h(link_listy($id)) ?>">Otwórz swoje listy</a></p>
<?php else: ?>
  <h1>Ups!</h1>
  <p>Ten link jest niepoprawny albo wygasł. Sprawdź, czy skopiowałeś go w całości z maila, albo napisz na <a href="mailto:kontakt@elfiapoczta.pl">kontakt@elfiapoczta.pl</a>.</p>
<?php endif; ?>
</main>
</body>
</html>
