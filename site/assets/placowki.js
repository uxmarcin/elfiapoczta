// Oferta dla placówek: wariant, liczba listów, grupy, imiona i suma (ceny jak w inc/core.php)
(function () {
  'use strict';
  var form = document.getElementById('pl-formularz');
  if (!form) { return; }
  function cenaListow(n) { return n <= 0 ? 0 : Math.round((1500 + 208 * n) / 100) * 100 - 1; }
  function cenaGrupy(n) { return n <= 0 ? 0 : Math.round((3900 + 375 * n) / 100) * 100; }
  function cenaKolejnej(n) { return Math.round(cenaGrupy(n) * 0.75 / 100) * 100; }
  function cenaImienna(n) { return n <= 0 ? 0 : Math.max(500, Math.round(cenaListow(n) * 0.45 / 100) * 100); }
  function zl(gr) { return (gr % 100 === 0 ? String(gr / 100) : (gr / 100).toFixed(2).replace('.', ',')) + ' zł'; }
  function slowo(n) { if (n === 1) { return 'list'; } var j = n % 10, d = n % 100; return (j >= 2 && j <= 4 && (d < 12 || d > 14)) ? 'listy' : 'listów'; }
  function dzieciSlowo(n) { return n === 1 ? 'dziecko' : ((n % 10 >= 2 && n % 10 <= 4 && (n % 100 < 12 || n % 100 > 14)) ? 'dzieci' : 'dzieci'); }
  function dzis() {
    var cz = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Warsaw', year: 'numeric', month: 'numeric', day: 'numeric' }).formatToParts(new Date());
    var r = {}; cz.forEach(function (c) { r[c.type] = parseInt(c.value, 10); });
    if (r.year < 2026 || (r.year === 2026 && r.month < 12)) { return 0; }
    if (r.year === 2026) { return r.day; }
    return 99;
  }
  function imiona(t) { return (t || '').split(/[\r\n,;]+/).map(function (x) { return x.trim(); }).filter(Boolean); }

  var DZIS = dzis();
  var MAX = Math.max(0, 24 - Math.max(1, DZIS) + 1);
  var suwak = document.getElementById('pl-liczba');
  suwak.max = Math.max(1, MAX); suwak.value = Math.max(1, MAX);
  var lista = document.getElementById('pl-lista-grup');
  var szablon = document.getElementById('pl-szablon-grupy');

  function wariant() { return (form.querySelector('input[name=wariant]:checked') || {}).value || 'grupa'; }

  function przenumeruj() {
    var g = lista.querySelectorAll('.pl-grupa');
    g.forEach(function (el, i) {
      el.querySelector('[data-nr]').textContent = 'Grupa ' + (i + 1) + (i ? ' (97 zł)' : '');
      el.querySelector('[data-usun]').hidden = g.length === 1;
      el.querySelector('[data-pole=grupa]').name = 'grupa[' + i + ']';
      el.querySelector('[data-pole=c]').name = 'dzieci[' + i + '][c]';
      el.querySelector('[data-pole=s]').name = 'dzieci[' + i + '][s]';
    });
    document.getElementById('pl-dodaj-grupe').hidden = g.length >= 12;
    przelicz();
  }
  function nowaGrupa() {
    var el = szablon.content.firstElementChild.cloneNode(true);
    el.querySelector('[data-usun]').addEventListener('click', function () { el.remove(); przenumeruj(); });
    lista.appendChild(el);
    przenumeruj();
    return el;
  }
  nowaGrupa();
  document.getElementById('pl-dodaj-grupe').addEventListener('click', function () { nowaGrupa().querySelector('input').focus(); });

  function przelicz() {
    var n = parseInt(suwak.value, 10) || 1;
    var w = wariant();
    document.getElementById('pl-liczba-wartosc').textContent = n;
    document.getElementById('pl-liczba-slowo').textContent = slowo(n);
    document.getElementById('pl-liczba-opis').textContent = n === 1 ? 'Jeden list, 24 grudnia' : 'Od ' + (25 - n) + ' do 24 grudnia, ostatni list w Wigilię';
    document.getElementById('pl-mniej').disabled = n <= 1;
    document.getElementById('pl-wiecej').disabled = n >= MAX;
    suwak.style.setProperty('--wypelnienie', (MAX > 1 ? ((n - 1) / (MAX - 1)) * 100 : 100) + '%');
    form.querySelectorAll('[data-pokaz]').forEach(function (el) {
      el.hidden = el.getAttribute('data-pokaz') !== w;
      el.querySelectorAll('input,textarea').forEach(function (i) { i.disabled = el.hidden; });
    });
    var suma = 0, opis = '';
    if (w === 'grupa') {
      var g = lista.querySelectorAll('.pl-grupa').length;
      suma = cenaGrupy(n) + (g - 1) * cenaKolejnej(n);
      opis = n + ' ' + slowo(n) + ' · ' + g + (g === 1 ? ' grupa' : (g < 5 ? ' grupy' : ' grup')) + ' · ' + zl(cenaGrupy(n)) + (g > 1 ? ' + ' + (g - 1) + ' × ' + zl(cenaKolejnej(n)) : '');
    } else {
      var d = imiona(document.getElementById('pl-dziewczynki').value).length + imiona(document.getElementById('pl-chlopcy').value).length;
      document.getElementById('pl-licznik-imion').textContent = d + ' ' + dzieciSlowo(d) + (d < 10 ? ' · minimum 10' : '');
      suma = d * cenaImienna(n);
      opis = d + ' × ' + zl(cenaImienna(n)) + ' · ' + n + ' ' + slowo(n) + ' dla każdego dziecka';
    }
    document.getElementById('pl-suma').textContent = zl(suma);
    document.getElementById('pl-suma-opis').textContent = opis;
  }

  suwak.addEventListener('input', przelicz);
  document.getElementById('pl-mniej').addEventListener('click', function () { suwak.value = Math.max(1, +suwak.value - 1); przelicz(); });
  document.getElementById('pl-wiecej').addEventListener('click', function () { suwak.value = Math.min(MAX, +suwak.value + 1); przelicz(); });
  form.addEventListener('change', przelicz);
  form.addEventListener('input', function (e) { if (e.target.tagName === 'TEXTAREA') { przelicz(); } });
  document.querySelectorAll('[data-wariant]').forEach(function (a) {
    a.addEventListener('click', function () {
      var r = form.querySelector('input[name=wariant][value=' + a.getAttribute('data-wariant') + ']');
      if (r) { r.checked = true; przelicz(); }
    });
  });

  form.addEventListener('submit', function (e) {
    if (wariant() === 'imienne') {
      var d = imiona(document.getElementById('pl-dziewczynki').value).length + imiona(document.getElementById('pl-chlopcy').value).length;
      if (d < 10) { e.preventDefault(); pokazBlad('Listy imienne hurtem zamawia się dla co najmniej 10 dzieci. Wpiszcie imiona, jedno w linii.'); return; }
    }
    if (window.elfTrack) { window.elfTrack('InitiateCheckout', { value: parseFloat(document.getElementById('pl-suma').textContent.replace(/[^0-9,]/g, '').replace(',', '.')) || 0, currency: 'PLN', content_category: 'placowka' }); }
    var b = document.getElementById('pl-zaplac'); b.disabled = true; b.textContent = 'Otwieram płatność…';
    setTimeout(function () { b.disabled = false; b.textContent = 'Zamawiam i płacę'; }, 8000);
  });

  // Faktura: nabywca i odbiorca
  var fvJst = document.getElementById('pl-fv-jst'), fvBox = document.getElementById('pl-fv');
  if (fvJst && fvBox) {
    var fvSync = function () { fvBox.hidden = !fvJst.checked; fvBox.querySelectorAll('textarea').forEach(function (t) { t.required = fvJst.checked; }); };
    fvJst.addEventListener('change', fvSync); fvSync();
  }
  // Komunikaty przeglądarki po polsku, niezależnie od języka telefonu
  form.addEventListener('invalid', function (e) {
    var el = e.target;
    el.setCustomValidity(el.type === 'checkbox' ? 'Zaznaczcie to pole, żeby przejść dalej.' : 'Uzupełnijcie to pole.');
  }, true);
  form.addEventListener('input', function (e) { if (e.target.setCustomValidity) { e.target.setCustomValidity(''); } }, true);
  form.addEventListener('change', function (e) { if (e.target.setCustomValidity) { e.target.setCustomValidity(''); } }, true);

  function pokazBlad(t) { var b = document.getElementById('blad'); b.textContent = t; b.hidden = false; b.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
  var q = new URLSearchParams(location.search).get('blad');
  if (q) { pokazBlad(q); }
  if (MAX === 0) { pokazBlad('Listy adwentowe dla placówek można zamawiać do 24 grudnia. Zapraszamy w przyszłym roku!'); document.getElementById('pl-zaplac').disabled = true; }
  przelicz();
})();
