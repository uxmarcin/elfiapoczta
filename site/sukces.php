<?php
declare(strict_types=1);

require_once __DIR__ . '/inc/core.php';

$id = (string)($_GET['id'] ?? '');
$z = null;
if (preg_match('/^cs_[A-Za-z0-9_]+$/', $id)) {
    try {
        $z = zamowienie(stripe('GET', 'checkout/sessions/' . rawurlencode($id)));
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
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=Fraunces:opsz,wght@9..144,700&family=Inter:wght@400;600&display=swap">
<style>
body{margin:0;min-height:100vh;background:#0E1A3A;color:#fff;font-family:Inter,sans-serif;display:flex;align-items:center;justify-content:center;padding:24px;box-sizing:border-box;text-align:center}
main{max-width:520px}
h1{font-family:Fraunces,serif;font-size:40px;margin:8px 0 12px}
p{color:#C9D2EA;line-height:1.6;font-size:17px}
.btn{display:inline-flex;align-items:center;min-height:52px;padding:0 28px;border-radius:999px;background:#E9B949;color:#0E1A3A;font-weight:700;text-decoration:none;font-size:17px;margin-top:12px}
.reka{font-family:Caveat,cursive;font-size:30px;color:#E9B949}
</style>
</head>
<body>
<main>
  <img src="assets/img/psotek-podpis.png" alt="Elf Psotek" width="180">
  <?php if ($z && $z['oplacone']): ?>
    <h1>Dziękujemy!</h1>
    <p>Psotek już pisze do: <strong><?= h(implode(', ', array_column($z['dzieci'], 'imie'))) ?></strong>. Listy są gotowe do druku, a link wysłaliśmy też na <?= h($z['email']) ?>.</p>
    <a class="btn" href="<?= h(link_listy($z['id'])) ?>">Otwórz listy do druku</a>
    <p class="reka">Wesołych Świąt!</p>
  <?php elseif ($z): ?>
    <h1>Czekamy na płatność</h1>
    <p>Gdy bank potwierdzi płatność, wyślemy Ci maila z listami. Zwykle trwa to kilka minut.</p>
  <?php else: ?>
    <h1>Coś poszło nie tak</h1>
    <p>Nie widzimy tego zamówienia. Jeśli zapłaciłeś, sprawdź skrzynkę mailową albo napisz do nas.</p>
  <?php endif; ?>
</main>
</body>
</html>
