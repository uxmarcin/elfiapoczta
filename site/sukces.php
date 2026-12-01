<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/maile.php';

$id = (string)($_GET['id'] ?? '');
$z = null;
$sesja = [];
if (preg_match('/^cs_[A-Za-z0-9_]+$/', $id)) {
    try {
        $sesja = stripe('GET', 'checkout/sessions/' . rawurlencode($id));
        $z = zamowienie($sesja);
    } catch (Throwable $e) {
        $z = null;
    }
}
?><!doctype html>
<html lang="pl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Dziękujemy! – Elfia Poczta</title>
<link rel="icon" href="favicon.ico" sizes="any"><link rel="apple-touch-icon" href="apple-touch-icon.png">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=Fraunces:opsz,wght@9..144,700&family=Nunito:wght@400;800&display=swap">
<link rel="stylesheet" href="assets/zgoda.css?v=46">
<style>
body{margin:0;min-height:100vh;background:#F3E9D6;color:#3B2A1E;font-family:Nunito,Arial,sans-serif;display:flex;align-items:center;justify-content:center;padding:24px;box-sizing:border-box;text-align:center}
main{max-width:560px;background:#FFFBF3;border:1px solid #E6D3AE;border-radius:24px;padding:36px 28px 32px;box-shadow:0 10px 0 #E6D3AE,0 20px 40px rgba(59,42,30,.08);position:relative;overflow:hidden}
main::before{content:"";position:absolute;left:0;right:0;top:0;height:6px;background:repeating-linear-gradient(90deg,#A8261D 0 28px,#FFFBF3 28px 40px,#2F5D3A 40px 68px,#FFFBF3 68px 80px)}
h1{font-family:Fraunces,Georgia,serif;font-size:38px;margin:8px 0 12px;color:#3B2A1E}
p{color:#6B5A3A;line-height:1.6;font-size:17px}
p b{color:#3B2A1E}
.btn{display:inline-flex;align-items:center;min-height:54px;padding:0 30px;border-radius:999px;background:#A8261D;color:#fff;font-weight:800;text-decoration:none;font-size:17px;margin-top:8px;box-shadow:0 5px 0 #7A1A13}
.reka{font-family:Caveat,cursive;font-size:30px;color:#2F5D3A;margin:18px 0 0}
.mini{font-size:14px}
</style>
</head>
<body>
<main>
  <img src="assets/img/psotek-podpis.png" alt="Elf Psotek" width="180">
  <?php if ($z && $z['oplacone']): ?>
    <h1>Dziękujemy!</h1>
    <p>Psotek już siedzi przy biurku. Listy są gotowe do druku.<br><?= mail_wielu($z) ? 'Adresaci' : 'Adresat' ?>: <b><?= h(mail_adresaci($z)) ?></b></p>
    <a class="btn" href="<?= h(link_listy($z['id'])) ?>">Otwórz listy do druku</a>
    <p class="mini">Link do listów wysłaliśmy też na <b><?= h($z['email']) ?></b>. Jeśli maila nie ma za kilka minut, zajrzyj do folderu Spam lub Oferty. Co wieczór o 18:00 przypomnimy Ci o liście na jutro.</p>
    <p class="reka">Wesołych Świąt!</p>
  <?php elseif ($z): ?>
    <h1>Czekamy na płatność</h1>
    <p>Gdy bank potwierdzi płatność, wyślemy Ci maila z listami. Zwykle trwa to kilka minut.</p>
  <?php else: ?>
    <h1>Coś poszło nie tak</h1>
    <p>Nie widzimy tego zamówienia. Jeśli zapłaciłeś, sprawdź skrzynkę mailową albo napisz do nas.</p>
  <?php endif; ?>
</main>
<script src="assets/zgoda.js?v=46"></script>
<?php if ($z && $z['oplacone'] && (int)($sesja['amount_total'] ?? 0) > 0): /* prezent z kodem 100% nie liczy się jako sprzedaż z reklam */ ?>
<script>
window.elfTrack && window.elfTrack('Purchase', { value: <?= json_encode(round(((int)($sesja['amount_total'] ?? 0)) / 100, 2)) ?>, currency: 'PLN', content_name: <?= json_encode($z['pakiet_nazwa']) ?>, num_items: <?= count($z['dzieci']) ?> }, <?= json_encode($z['id']) ?>);
</script>
<?php endif; ?>
</body>
</html>
