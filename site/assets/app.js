(function () {
  'use strict';

  // Śnieg
  var snieg = document.getElementById('snieg');
  if (snieg) {
    for (var i = 0; i < 46; i++) {
      var p = document.createElement('span');
      var size = 2 + ((i * 7) % 5);
      var dur = 9 + ((i * 13) % 11);
      p.className = 'platek';
      p.style.left = ((i * 37) % 100) + '%';
      p.style.width = p.style.height = size + 'px';
      p.style.opacity = Math.min(0.35 + ((i * 11) % 6) / 10, 0.9);
      p.style.animationDuration = dur + 's';
      p.style.animationDelay = (-((i * 3.7) % dur)).toFixed(1) + 's';
      snieg.appendChild(p);
    }
  }

  // Formularz: dzieci (wybór liczby dzieci + zakładki)
  var lista = document.getElementById('dzieci');
  var szablon = document.getElementById('szablon-dziecka');
  var zakladki = document.getElementById('zakladki');
  var aktywne = 0;

  function plecK(k) { return (k.querySelector('[data-name="plec"]:checked') || {}).value || 'c'; }
  function imieK(k) { return k.querySelector('[data-name="imie"]').value.trim(); }

  function odswiezKarte(k) {
    var p = plecK(k), im = imieK(k);
    k.querySelectorAll('[data-lc]').forEach(function (el) { el.textContent = el.getAttribute(p === 'c' ? 'data-lc' : 'data-ls'); });
    k.querySelectorAll('[data-ph-c]').forEach(function (el) { el.placeholder = el.getAttribute('data-ph-' + p); });
    var w = k.querySelector('[data-name="wolacz"]').value.trim() || (im ? wolaczImienia(im, p) : (p === 'c' ? 'Zosiu' : 'Kubo'));
    k.querySelector('[data-witaj]').textContent = 'Tak zacznie się każdy list: „' + (p === 'c' ? 'Kochana ' : 'Kochany ') + w + '!”';
    k.querySelector('[data-duma-tytul]').textContent = 'Z czego ' + (p === 'c' ? 'jest dumna ' : 'jest dumny ') + (im || (p === 'c' ? 'Twoja córka' : 'Twój syn')) + '?';
  }

  function rysujZakladki() {
    var karty = lista.querySelectorAll('.dziecko');
    zakladki.hidden = karty.length < 2;
    zakladki.innerHTML = '';
    karty.forEach(function (k, i) {
      var im = imieK(k);
      var b = document.createElement('button');
      b.type = 'button'; b.setAttribute('role', 'tab');
      b.setAttribute('aria-selected', String(i === aktywne));
      b.className = 'zakladka' + (im ? ' gotowa' : '');
      b.innerHTML = '<span class="znak">' + (im ? '✓' : (i + 1)) + '</span>';
      b.appendChild(document.createTextNode(im || 'Dziecko ' + (i + 1)));
      b.addEventListener('click', function () { pokaz(i); });
      zakladki.appendChild(b);
    });
  }

  function pokaz(i) {
    var karty = lista.querySelectorAll('.dziecko');
    aktywne = Math.max(0, Math.min(i, karty.length - 1));
    karty.forEach(function (k, j) { k.hidden = karty.length > 1 && j !== aktywne; });
    rysujZakladki();
  }

  function przenumeruj() {
    var karty = lista.querySelectorAll('.dziecko');
    karty.forEach(function (k, idx) {
      var n = idx + 1;
      k.querySelectorAll('[data-name]').forEach(function (el) {
        var nazwa = 'c' + n + '_' + el.getAttribute('data-name');
        el.name = nazwa;
        if (el.type !== 'radio') { el.id = nazwa; }
      });
      k.querySelectorAll('[data-for]').forEach(function (l) { l.htmlFor = 'c' + n + '_' + l.getAttribute('data-for'); });
      k.querySelector('[data-name="imie"]').required = true;
      var d = k.querySelector('[data-dalej]');
      d.hidden = n >= karty.length;
      d.textContent = 'Dalej: Dziecko ' + (n + 1) + ' →';
    });
    pokaz(aktywne);
    przelicz();
  }

  // Pola „z czego dumne”: rosną razem z tekstem, nic się nie ucina
  function rozciagnij(t) { t.style.height = 'auto'; t.style.height = Math.max(t.scrollHeight, 44) + 'px'; }

  function nowe() {
    var k = szablon.content.firstElementChild.cloneNode(true);
    k.addEventListener('change', function () { odswiezKarte(k); });
    k.addEventListener('input', function (e) { odswiezKarte(k); rysujZakladki(); if (e.target.tagName === 'TEXTAREA') { rozciagnij(e.target); } });
    k.querySelector('[data-dalej]').addEventListener('click', function () {
      var karty = [].slice.call(lista.querySelectorAll('.dziecko'));
      pokaz(karty.indexOf(k) + 1);
      zakladki.scrollIntoView({ behavior: 'smooth', block: 'start' });
      lista.querySelectorAll('.dziecko')[aktywne].querySelector('[data-name="imie"]').focus({ preventScroll: true });
    });
    lista.appendChild(k);
    odswiezKarte(k);
    return k;
  }

  function ustawLiczbeDzieci(n) {
    var karty = lista.querySelectorAll('.dziecko');
    for (var i = karty.length; i < n; i++) { nowe(); }
    for (var j = karty.length - 1; j >= n; j--) { karty[j].remove(); }
    przenumeruj();
  }

  if (lista && szablon) {
    nowe();
    przenumeruj();
    var MAX_DZIECI = 7;
    var dMniej = document.getElementById('dzieci-mniej'), dWiecej = document.getElementById('dzieci-wiecej'), dIle = document.getElementById('dzieci-ile');
    function zmienDzieci(d) {
      var n = Math.max(1, Math.min(MAX_DZIECI, lista.querySelectorAll('.dziecko').length + d));
      ustawLiczbeDzieci(n);
      // nowa zakładka tylko wtedy, gdy obecne dziecko ma już imię; inaczej zostajemy przy pustym
      if (d > 0) {
        var karty = lista.querySelectorAll('.dziecko'), puste = -1;
        for (var q = 0; q < karty.length - 1; q++) { if (!imieK(karty[q])) { puste = q; break; } }
        aktywne = puste >= 0 ? puste : n - 1;
        pokaz(aktywne);
      }
      dIle.textContent = n;
      dMniej.disabled = n <= 1;
      dWiecej.disabled = n >= MAX_DZIECI;
    }
    dMniej.addEventListener('click', function () { zmienDzieci(-1); });
    dWiecej.addEventListener('click', function () { zmienDzieci(1); });
    // Brakujące imię w ukrytej zakładce: pokaż tę zakładkę
    var form = document.getElementById('formularz');
    if (form) {
      form.addEventListener('invalid', function (e) {
        var el = e.target;
        el.setCustomValidity(el.type === 'checkbox' ? 'Zaznacz to pole, żeby przejść dalej.' : (el.getAttribute('data-name') === 'imie' ? 'Wpisz imię dziecka.' : 'Uzupełnij to pole.'));
        var k = e.target.closest && e.target.closest('.dziecko');
        if (k && k.hidden) { pokaz([].slice.call(lista.querySelectorAll('.dziecko')).indexOf(k)); }
      }, true);
      ['input', 'change'].forEach(function (t) { form.addEventListener(t, function (e) { if (e.target.setCustomValidity) { e.target.setCustomValidity(''); } }, true); });
    }
  }

  // ===== Liczba listów, dodatki i suma =====
  // Ceny jak na serwerze (inc/core.php): 15 zł + 2,08 zł za list, zaokrąglone do x,99
  function cenaListow(n) { return n <= 0 ? 0 : Math.round((1500 + 208 * n) / 100) * 100 - 1; }
  function cenaRodzenstwa() { return 999; }
  function zl(gr) { return (gr % 100 === 0 ? (gr / 100) : (gr / 100).toFixed(2).replace('.', ',')) + ' zł'; }
  function dzisAkcji(przesuniecieH) {
    var cz = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Warsaw', year: 'numeric', month: 'numeric', day: 'numeric' }).formatToParts(new Date(Date.now() - (przesuniecieH || 0) * 3600000));
    var r = {}; cz.forEach(function (c) { r[c.type] = parseInt(c.value, 10); });
    if (r.year < 2026 || (r.year === 2026 && r.month < 12)) { return 0; }
    if (r.year === 2026) { return r.day; }
    if (r.year === 2027 && r.month === 1) { return 31 + r.day; }
    return 99;
  }
  function slowo(n) { if (n === 1) { return 'list'; } var j = n % 10, d = n % 100; return (j >= 2 && j <= 4 && (d < 12 || d > 14)) ? 'listy' : 'listów'; }
  var DZIS = dzisAkcji();
  // Każda seria zaczyna się jutro rano (jak dzien_startu() w inc/core.php); zakup do 5:00 = poprzedni dzień; w Wigilię list na dziś
  var OD = (function () { var d = dzisAkcji(5); if (d >= 99) { return 99; } if (DZIS === 24) { return 24; } return Math.max(1, d + 1); })();
  var MAX = OD <= 24 ? 25 - OD : 0;
  var TYDZIEN = 7;
  function dataDnia(d) { return d > 31 ? (d - 31) + ' stycznia' : d + ' grudnia'; }
  function jutroTxt() { return OD === DZIS ? 'dziś (' + dataDnia(OD) + ')' : 'jutra (' + dataDnia(OD) + ')'; }
  var suwak = document.getElementById('liczba');
  var opSwieta = document.getElementById('opcja-swieta');
  var opMagia = document.getElementById('opcja-magia');

  var opPakiet = document.getElementById('opcja-pakiet');
  function wycena(n, swieta, magia, dzieci) {
    var bonus = swieta && n > 0 && DZIS <= 6 && n >= MAX;
    var poz = [];
    if (n > 0) { poz.push(cenaListow(n)); }
    if (false) { }
    else {
      if (swieta) { poz.push(bonus ? 0 : (n > 0 ? 499 : 1500)); }
      if (magia) { poz.push(n > 0 && n >= MAX ? 0 : (n > 0 ? 499 : 999)); }
    }
    if (dzieci > 1) { poz.push(cenaRodzenstwa() * (dzieci - 1)); }
    return poz.reduce(function (s, x) { return s + x; }, 0);
  }

  var ruszone = false; // pasek na dole: „Pierwszy list jutro rano”, dopóki rodzic nie ruszy zamówienia
  function przelicz() {
    if (!suwak || !lista) { return; }
    var n = MAX > 0 ? parseInt(suwak.value, 10) : 0;
    var koniec = OD + n - 1;
    if (MAX > 0) {
      document.getElementById('liczba-wartosc').textContent = n;
      document.getElementById('liczba-slowo').textContent = n === 0 ? 'listów' : slowo(n);
      document.getElementById('liczba-opis').textContent = n === 0 ? 'Bez listów adwentowych, tylko dodatki poniżej'
        : (n === 1 ? 'Jeden list na ' + (OD === 24 ? 'Wigilię, 24 grudnia' : jutroTxt().replace(/^jutra/, 'jutro').replace(/^dziś/, 'dziś'))
          : 'Od ' + jutroTxt() + (koniec >= 24 ? ' aż do Wigilii' : ' do ' + dataDnia(koniec)) + ', codziennie rano');
      // Przelicznik: cena za wybraną liczbę listów i za jeden poranek; przy całym Adwencie co jest w prezencie
      var lc = document.getElementById('liczba-cena');
      if (lc) {
        if (n <= 0) { lc.innerHTML = ''; }
        else {
          var c = cenaListow(n), por = Math.floor(c / n);
          lc.innerHTML = '<b>' + zl(c) + '</b>' + (n > 1 ? '<span>ok. ' + zl(por).replace(' zł', '') + ' zł za poranek</span>' : '')
            + (n >= MAX ? '<span class="lc-gratis">' + (DZIS <= 6 ? 'gra i listy świąteczne gratis' : 'gra gratis') + '</span>'
              : '<span class="lc-dalej">cały Adwent (' + MAX + ' ' + slowo(MAX) + '): ' + zl(cenaListow(MAX)) + '</span>');
        }
      }
      document.getElementById('mniej').disabled = n <= 1;
      document.getElementById('wiecej').disabled = n >= MAX;
      suwak.style.setProperty('--wypelnienie', (MAX > 0 ? (n / MAX) * 100 : 100) + '%');
    }
    // Cały Adwent: gra w cenie (zaznaczona i zablokowana); przy krótszej serii wraca wybór rodzica
    var pelny = n > 0 && n >= MAX;
    var gl = document.getElementById('opcja-magia-label');
    if (opMagia) {
      if (pelny) { if (!opMagia.disabled) { opMagia.dataset.wybor = opMagia.checked ? '1' : '0'; } opMagia.checked = true; opMagia.disabled = true; }
      else if (opMagia.disabled) { opMagia.disabled = false; opMagia.checked = opMagia.dataset.wybor === '1'; }
      if (gl) { gl.classList.toggle('w-cenie', pelny); }
      var gd = document.getElementById('gra-dopisek'); if (gd) { gd.textContent = pelny ? 'Dodajemy ją do pakietu Adwent.' : ''; }
      var gt = document.getElementById('gra-tytul'); if (gt) { gt.textContent = pelny ? 'W prezencie: gra' : 'Dodaj grę'; }
    }
    var swieta = opSwieta && opSwieta.checked;
    var magia = opMagia && opMagia.checked && DZIS <= 24;
    var bonus = n > 0 && DZIS <= 6 && n >= MAX;
    document.getElementById('cena-swieta').textContent = bonus ? 'GRATIS do 6 grudnia' : (n > 0 ? '+4,99 zł' + (DZIS <= 6 ? ' (gratis przy całym Adwencie)' : '') : '15 zł');
    var cm = document.getElementById('cena-magia'); if (cm) { cm.textContent = pelny ? 'GRATIS' : (n > 0 ? '+4,99 zł' : '9,99 zł'); }
    var pl = document.getElementById('opcja-pakiet-label');
    if (pl) { pl.hidden = true; }
    if (opPakiet) { opPakiet.checked = swieta && magia; }
    var dzieci = lista.querySelectorAll('.dziecko').length;
    var suma = wycena(n, swieta, magia, dzieci);
    document.getElementById('suma').textContent = zl(suma);
    var cr = cenaRodzenstwa();
    document.querySelectorAll('[data-doplata]').forEach(function (el) { el.textContent = '+' + zl(cr); });
    var cz = [];
    if (n > 0) { cz.push(n + ' ' + slowo(n) + ' ' + zl(cenaListow(n))); }
    if (false) { }
    else {
      if (swieta) { cz.push('święta ' + (bonus ? 'gratis' : (n > 0 ? '+4,99 zł' : '15 zł'))); }
      if (magia) { cz.push('gra ' + (pelny ? 'gratis' : (n > 0 ? '+4,99 zł' : '9,99 zł'))); }
    }
    if (dzieci > 1) { cz.push((dzieci - 1) + ' × rodzeństwo +' + zl(cr)); }
    document.getElementById('suma-opis').textContent = cz.join(' · ');
    var ps = document.getElementById('pasek-suma'), po = document.getElementById('pasek-opis');
    if (ps) { ps.textContent = zl(suma); }
    if (po) {
      var ile = n > 0 ? '<b class="pasek-ile">' + n + ' ' + slowo(n) + '</b>' : '';
      po.innerHTML = !ruszone && n > 0 ? 'Pierwszy list ' + (OD === DZIS ? 'dziś' : 'jutro') + ' rano · ' + ile
        : (n > 0 ? ile : (magia ? 'Gra wigilijna' : (swieta ? 'Listy świąteczne' : 'Twoje zamówienie'))) + (dzieci > 1 ? ' · ' + dzieci + ' dzieci' : '');
    }
    // Kafle pakietów w formularzu: zaznaczony ten, który odpowiada liczbie listów; inna liczba = rozwinięty suwak
    var kafle = document.querySelectorAll('[data-wybierz]'), trafiony = false;
    kafle.forEach(function (kf) {
      var w = kf.getAttribute('data-wybierz') === 'max' ? MAX : Math.min(TYDZIEN, MAX);
      var tak = n === w && !(kf.getAttribute('data-wybierz') !== 'max' && w === MAX && kafle.length > 1);
      kf.setAttribute('aria-checked', tak ? 'true' : 'false'); if (tak) { trafiony = true; }
      if (kf.getAttribute('data-wybierz') !== 'max') { kf.hidden = MAX <= TYDZIEN; }
    });
    var lb = document.getElementById('liczba-box'), il = document.getElementById('inna-liczba');
    if (lb && MAX > 0 && !trafiony) { lb.hidden = false; if (il) { il.setAttribute('aria-expanded', 'true'); } }
    // Podpowiedź pod sumą: ile kosztuje cały Adwent zamiast krótszej serii
    var dop = document.getElementById('dopelnij');
    if (dop) {
      var roznica = wycena(MAX, swieta, true, dzieci) - suma; // cały Adwent z grą w cenie vs obecny koszyk
      dop.hidden = !(n > 0 && n < MAX);
      if (!dop.hidden) {
        dop.innerHTML = (roznica > 0 ? 'Psst… cały Adwent to tylko <b>+' + zl(roznica) + '</b>: ' : 'Psst… cały Adwent wyjdzie Cię <b>taniej' + (roznica < 0 ? ' o ' + zl(-roznica) : '') + '</b>: ') + (MAX - n) + ' ' + (MAX - n === 1 ? 'poranek' : ((MAX - n) % 10 >= 2 && (MAX - n) % 10 <= 4 && ((MAX - n) % 100 < 12 || (MAX - n) % 100 > 14) ? 'poranki' : 'poranków')) + ' więcej, gra „Wigilijny detektyw” gratis' + (DZIS <= 6 ? ' i listy świąteczne gratis' : '') + '. <button type="button" id="na-adwent">Zamień na cały Adwent</button>';
      }
    }
    // „mniej niż 3 zł za poranek” tylko, gdy da się jeszcze kupić 16+ listów
    document.querySelectorAll('[data-3zl]').forEach(function (el) { if (MAX < 16) { el.textContent = el.getAttribute('data-3zl'); } });
    document.querySelectorAll('[data-bonus]').forEach(function (el) { el.hidden = !(DZIS <= 6); });
  }
  // Suma przyklejona do dołu: wypełnij szczelinę pod nią (pływający pasek Safari na iPhonie)
  (function () {
    var k = document.querySelector('.podsumowanie-koniec'), p = document.querySelector('.formularz .podsumowanie');
    if (!k || !p || !('IntersectionObserver' in window)) { return; }
    // wyłączone: przełączanie zmieniało wysokość sumy i strona mrugała; jest jeden stały pasek na dole
    return;
  })();
  // Dolny pasek pojawia się dopiero po przewinięciu nagłówka (pierwszy ekran zostaje czysty)
  (function () {
    var h = document.querySelector('header.hero, header');
    if (!h || !('IntersectionObserver' in window)) { return; }
    new IntersectionObserver(function (w) { document.body.classList.toggle('nad-hero', w[0].isIntersecting); }, { rootMargin: '0px 0px -55% 0px' }).observe(h);
  })();
  // Pasek na dole ekranu znika, gdy widać formularz (tam jest własna, przyklejona suma)
  (function () {
    var f = document.getElementById('formularz');
    if (!f || !('IntersectionObserver' in window)) { return; }
    var pasekBtn = document.querySelector('.pasek-mobile .btn');
    new IntersectionObserver(function (w) {
      var w_f = w[0].isIntersecting;
      document.body.classList.toggle('w-formularzu', w_f);
      // Na telefonie zostaje jeden, biały pasek: w formularzu jego przycisk wysyła zamówienie
      if (pasekBtn) { pasekBtn.textContent = w_f ? 'Zamawiam i płacę' : 'Zamawiam'; }
    }, { rootMargin: '0px 0px -30% 0px' }).observe(f);
    if (pasekBtn) {
      pasekBtn.addEventListener('click', function (e) {
        if (!document.body.classList.contains('w-formularzu')) { return; }
        e.preventDefault();
        if (f.requestSubmit) { f.requestSubmit(); } else if (f.reportValidity()) { f.submit(); }
      });
    }
  })();
  if (opPakiet) {
    opPakiet.addEventListener('change', function () { opSwieta.checked = opPakiet.checked; opMagia.checked = opPakiet.checked; przelicz(); });
  }

  if (suwak) {
    if (MAX > 0) {
      suwak.max = MAX;
      var pk = new URLSearchParams(location.search).get('pakiet');
      suwak.value = (pk === 'adwent' || MAX <= 10) ? MAX : Math.min(TYDZIEN, MAX);
    } else {
      document.getElementById('liczba-box').hidden = true;
      document.getElementById('po-wigilii').hidden = false;
      opSwieta.checked = true;
      document.getElementById('opcja-magia-label').hidden = true;
      suwak.disabled = true;
    }
    if (DZIS > 36) {
      var f = document.getElementById('formularz');
      f.innerHTML = '<p class="lead" style="text-align:center">Psotek odpoczywa już po świętach. Zapraszamy w listopadzie!</p>';
      suwak = null;
    }
  }
  (function () {
    var dzis = document.getElementById('ups-dzis'), war = document.getElementById('ups-wariant'), btn = document.getElementById('ups-btn');
    if (!dzis) { return; }
    var MIES = ['stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia'];
    var d = new Date(new Date().toLocaleString('en-US', { timeZone: 'Europe/Warsaw' }));
    var data = d.getDate() + ' ' + MIES[d.getMonth()];
    var tekst = '', wariant = '';
    if (DZIS === 0) {
      tekst = 'Dziś jest ' + data + '. Zdążysz na cały Adwent: Psotek napisze 24 listy, pierwszy 1 grudnia, ostatni w Wigilię.';
    } else if (DZIS <= 24) {
      tekst = 'Dziś jest ' + data + '. Psotek zdąży napisać jeszcze ' + MAX + ' ' + slowo(MAX) + ', ostatni w Wigilię.';
      if (DZIS <= 17) { wariant = 'Psotek zdąży się przedstawić, narozrabiać w warsztacie i przynieść certyfikat na Wigilię.'; }
      else if (DZIS <= 23) { wariant = 'Kilka listów i certyfikat na Wigilię. Zdążysz.'; }
      else { wariant = 'Zamów rano, wydrukuj i połóż list na parapecie przed kolacją.'; btn.textContent = 'Zamawiam list na Wigilię'; }
    } else if (DZIS <= 36) {
      tekst = 'Dziś jest ' + data + '. Psotek pisze dalej, aż do Trzech Króli.';
      wariant = 'Listy świąteczne za 15 zł, do 5 stycznia. Psotek odezwie się w Sylwestra i na Trzech Króli.';
      btn.textContent = 'Zamawiam listy świąteczne';
    }
    if (tekst) { dzis.textContent = tekst; dzis.hidden = false; }
    if (wariant) { war.textContent = wariant; war.hidden = false; }
  })();
  if (suwak) {
    suwak.addEventListener('input', przelicz);
    document.querySelectorAll('[data-wybierz]').forEach(function (kf) {
      kf.addEventListener('click', function () {
        suwak.value = kf.getAttribute('data-wybierz') === 'max' ? MAX : Math.min(TYDZIEN, MAX);
        ruszone = true; przelicz();
      });
    });
    var il = document.getElementById('inna-liczba');
    if (il) { il.addEventListener('click', function () { var lb = document.getElementById('liczba-box'); lb.hidden = !lb.hidden; il.setAttribute('aria-expanded', String(!lb.hidden)); }); }
    ['input', 'change'].forEach(function (zd) { document.getElementById('formularz').addEventListener(zd, function () { if (!ruszone) { ruszone = true; przelicz(); } }, true); });
    document.getElementById('formularz').addEventListener('click', function (e) { if (e.target && e.target.id === 'na-adwent') { suwak.value = MAX; ruszone = true; przelicz(); } });
    document.getElementById('mniej').addEventListener('click', function () { suwak.value = Math.max(1, +suwak.value - 1); przelicz(); });
    document.getElementById('wiecej').addEventListener('click', function () { suwak.value = Math.min(MAX, +suwak.value + 1); przelicz(); });
    [opSwieta, opMagia].forEach(function (o) { if (o) { o.addEventListener('change', przelicz); } });
    przelicz();
  }
  document.querySelectorAll('[data-liczba]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (!suwak || MAX === 0) { return; }
      suwak.value = Math.min(MAX, parseInt(b.getAttribute('data-liczba'), 10));
      przelicz();
    });
  });
  // Karty cennika: daty od jutra, cena i dopłata całego Adwentu liczone na dziś
  if (MAX > 0) {
    document.querySelectorAll('[data-daty]').forEach(function (el) {
      var n = Math.min(MAX, parseInt(el.getAttribute('data-daty'), 10)), k = OD + n - 1;
      el.textContent = n + ' ' + slowo(n) + ': od ' + jutroTxt() + (k >= 24 ? ' do Wigilii' : ' do ' + dataDnia(k));
    });
    document.querySelectorAll('[data-cena-max]').forEach(function (el) { el.textContent = zl(cenaListow(MAX)); });
    document.querySelectorAll('[data-cena-tydz]').forEach(function (el) { el.textContent = zl(cenaListow(Math.min(TYDZIEN, MAX))); });
    document.querySelectorAll('[data-roznica]').forEach(function (el) {
      var r = cenaListow(MAX) - cenaListow(Math.min(TYDZIEN, MAX));
      if (r > 0) { el.textContent = 'Tylko +' + zl(r) + ' więcej niż tydzień'; } else { el.hidden = true; }
    });
    if (MAX <= 10) { var kt = document.querySelector('[data-karta="tydzien"]'); if (kt) { kt.hidden = true; } }
  }


  // Wołacz imienia: ta sama heurystyka co wolacz_imienia() w inc/core.php – zmieniaj obie razem.
  // Prawdziwy wołacz (Zosiu, Kubo, Antku) przechodzi bez zmian, mianownik (Kaja, Kuba, Jan) zostaje odmieniony.
  function wolaczImienia(imie, plec) {
    imie = (imie || '').replace(/\s+/g, ' ').trim();
    if (imie.indexOf('/') >= 0) { var cz = imie.split('/'), w = cz.slice(1).join('/').trim(); return w || wolaczImienia(cz[0], plec); }
    if (!imie) { return ''; }
    if (imie.indexOf(' ') >= 0) { var sp = imie.indexOf(' '); return wolaczImienia(imie.slice(0, sp), plec) + imie.slice(sp); }
    var zn = Array.from(imie); imie = zn[0].toUpperCase() + zn.slice(1).join('').toLowerCase();
    var m = imie.toLowerCase();
    var konc = function (k) { return m.slice(-k.length) === k; };
    var zamien = function (ile, na) { var a = Array.from(imie); return a.slice(0, a.length - ile).join('') + na; };
    if (konc('a')) {
      if (['antonia', 'melania', 'stefania', 'leonia', 'apolonia', 'ksenia', 'eugenia', 'wirginia'].indexOf(m) >= 0) { return zamien(1, 'o'); }
      if (['sia', 'zia', 'cia', 'nia', 'dzia'].some(konc)) { return zamien(1, 'u'); }
      if (/[aeiouyąęó]ja$/.test(m)) { return zamien(1, 'u'); }
      if (konc('ja')) { return zamien(1, 'o'); }
      if (konc('la') && Array.from(m).length <= 4) { return zamien(1, 'u'); }
      return zamien(1, 'o');
    }
    if (plec === 'c') { return imie; }
    var reguly = [['io', 'iu', 2], ['ko', 'ku', 2], ['siek', 'śku', 4], ['ziek', 'źku', 4], ['niek', 'ńku', 4], ['niec', 'ńcze', 4],
      ['ander', 'andrze', 5], ['cper', 'cprze', 4], ['ciek', 'ćku', 4], ['ek', 'ku', 2], ['st', 'ście', 2], ['eł', 'le', 2], ['ł', 'le', 1], ['ś', 'siu', 1], ['ź', 'ziu', 1], ['ć', 'ciu', 1],
      ['sz', 'szu', 2], ['cz', 'czu', 2], ['rz', 'rzu', 2], ['ch', 'chu', 2], ['x', 'ksie', 1],
      ['n', 'nie', 1], ['m', 'mie', 1], ['p', 'pie', 1], ['b', 'bie', 1], ['f', 'fie', 1], ['w', 'wie', 1],
      ['r', 'rze', 1], ['s', 'sie', 1], ['z', 'zie', 1], ['d', 'dzie', 1], ['t', 'cie', 1],
      ['l', 'lu', 1], ['k', 'ku', 1], ['g', 'gu', 1], ['j', 'ju', 1], ['c', 'cu', 1]];
    for (var i = 0; i < reguly.length; i++) { if (konc(reguly[i][0])) { return zamien(reguly[i][2], reguly[i][1]); } }
    return imie;
  }
  window.wolaczImienia = wolaczImienia;
  function plecPodgladu() { var b = document.querySelector('[data-plec][aria-pressed="true"]'); return b ? b.getAttribute('data-plec') : 'c'; }
  // Złoty przycisk w nagłówku: przewiń do podglądu i od razu daj wpisać imię
  (function () {
    var cta = document.getElementById('cta-imie');
    if (!cta) { return; }
    cta.addEventListener('click', function (e) {
      var pole = document.getElementById('podglad-imie') || document.querySelector('#zamow [data-name="imie"]');
      var cel = document.getElementById('podglad-imie') ? document.getElementById('podglad') : (pole && pole.closest('.dziecko')) || document.getElementById('zamow');
      if (!pole || !cel) { return; }
      e.preventDefault();
      // fokus od razu w obsłudze kliknięcia: tylko wtedy iPhone (też w aplikacji Facebooka) otwiera klawiaturę
      try { pole.focus({ preventScroll: true }); } catch (er) { pole.focus(); }
      cel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  })();
  // Podgląd listu w hero
  var podgladImie = document.getElementById('podglad-imie');
  var recznie = false;
  function pierwszeDziecko() { return lista ? lista.querySelector('.dziecko') : null; }
  if (podgladImie) {
    podgladImie.addEventListener('input', function () {
      var v = wolaczImienia(podgladImie.value, plecPodgladu()) || 'Zosiu';
      document.querySelectorAll('[data-imie]').forEach(function (el) { el.textContent = v; });
      // imię z podglądu trafia do formularza (pierwsze dziecko), dopóki rodzic nie wpisze tam własnego
      var k = pierwszeDziecko(), im = k && k.querySelector('[data-name="imie"]');
      if (im && (im.value === '' || im.dataset.zPodgladu === '1')) {
        im.value = podgladImie.value.trim().replace(/^./, function (c) { return c.toUpperCase(); });
        im.dataset.zPodgladu = im.value ? '1' : '';
        podpowiedzWolacz(k); rysujZakladki();
        k.dispatchEvent(new Event('change', { bubbles: true }));
      }
    });
  }
  if (lista) {
    lista.addEventListener('input', function (e) {
      if (e.target.getAttribute('data-name') === 'wolacz') { recznie = true; }
    });
  }
  // Formularz: pole „Jak się zwracasz” podpowiada wołacz z imienia, dopóki rodzic go sam nie zmieni
  function podpowiedzWolacz(k) {
    if (!k) { return; }
    var im = k.querySelector('[data-name="imie"]'), w = k.querySelector('[data-name="wolacz"]');
    if (im && w && (w.value === '' || w.dataset.auto === '1')) {
      w.value = im.value.trim() ? wolaczImienia(im.value, plecK(k)) : '';
      w.dataset.auto = '1';
    }
    odswiezKarte(k);
  }
  if (lista) {
    lista.addEventListener('input', function (e) {
      if (e.target.matches('[data-name="imie"]')) { podpowiedzWolacz(e.target.closest('.dziecko')); }
      if (e.target.matches('[data-name="wolacz"]')) { e.target.dataset.auto = '0'; }
      if (e.target.matches('[data-name="imie"]')) { e.target.dataset.zPodgladu = ''; }
    });
    lista.addEventListener('change', function (e) { if (e.target.matches('[data-name="plec"]')) { podpowiedzWolacz(e.target.closest('.dziecko')); } });
  }
  // Zwinięty list w podglądzie (telefon)
  (function () {
    var btn = document.getElementById('list-rozwin'), l = document.querySelector('.hero-list .list');
    if (!btn || !l) { return; }
    l.classList.add('zwiniety');
    btn.addEventListener('click', function () { l.classList.remove('zwiniety'); btn.hidden = true; l.focus && l.setAttribute('tabindex','-1'); });
  })();
  document.querySelectorAll('[data-plec]').forEach(function (b) {
    b.addEventListener('click', function () {
      var plec = b.getAttribute('data-plec');
      document.querySelectorAll('[data-plec]').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
      document.querySelectorAll('[data-c]').forEach(function (el) { el.textContent = el.getAttribute('data-' + plec); });
      if (podgladImie && podgladImie.value.trim()) { podgladImie.dispatchEvent(new Event('input')); }
      var k = pierwszeDziecko();
      if (k) {
        var r = k.querySelector('[data-name="plec"][value="' + plec + '"]');
        if (r) { r.checked = true; podpowiedzWolacz(k); r.dispatchEvent(new Event('change', { bubbles: true })); }
      }
    });
  });

  // Błąd z serwera i blokada podwójnego kliknięcia
  var blad = new URLSearchParams(location.search).get('blad');
  if (blad) {
    var box = document.getElementById('blad');
    box.textContent = blad;
    box.hidden = false;
  }
  var form = document.getElementById('formularz');
  if (form) {
    form.addEventListener('submit', function () {
      if (window.elfTrack) {
        var kw = parseFloat(((document.getElementById('suma') || {}).textContent || '0').replace(/[^0-9,]/g, '').replace(',', '.')) || 0;
        window.elfTrack('InitiateCheckout', { value: kw, currency: 'PLN', num_items: document.querySelectorAll('.dziecko').length });
      }
      var btn = document.getElementById('zaplac');
      btn.disabled = true;
      btn.textContent = 'Otwieram płatność…';
      setTimeout(function () { btn.disabled = false; btn.textContent = 'Przejdź do płatności'; }, 8000);
    });
  }
})();

// ===== Magia: lampki, gwiazdki, odliczanie, kalendarz, odsłanianie sekcji =====
(function () {
  'use strict';

  // Lampki na sznurku
  var lampki = document.getElementById('lampki');
  if (lampki) {
    var kolory = ['#E9B949', '#EE5A4F', '#7FD1A3', '#8FB8FF'];
    var ile = window.innerWidth < 720 ? 11 : 24;
    var d = 'M0 6';
    for (var i = 0; i < ile; i++) {
      var x0 = (i / ile) * 100, x1 = ((i + 1) / ile) * 100;
      d += ' Q' + ((x0 + x1) / 2).toFixed(2) + ' 30 ' + x1.toFixed(2) + ' 6';
    }
    lampki.innerHTML = '<svg viewBox="0 0 100 46" preserveAspectRatio="none"><path d="' + d + '" fill="none" stroke="#2B3B6B" stroke-width="1.5" vector-effect="non-scaling-stroke"/></svg>';
    for (var j = 0; j < ile; j++) {
      var l = document.createElement('span');
      l.className = 'lampka';
      l.style.left = (((j + 0.5) / ile) * 100) + '%';
      l.style.top = '42%';
      l.style.background = l.style.color = kolory[j % kolory.length];
      l.style.animationDelay = (-(j * 0.37) % 2.4).toFixed(2) + 's';
      lampki.appendChild(l);
    }
  }

  // Migoczące gwiazdki
  var snieg = document.getElementById('snieg');
  if (snieg) {
    for (var g = 0; g < 26; g++) {
      var s = document.createElement('span');
      s.className = 'gwiazdka';
      s.style.left = ((g * 53) % 100) + '%';
      s.style.top = (4 + (g * 29) % 48) + '%';
      s.style.animationDelay = (-(g * 0.61) % 3).toFixed(2) + 's';
      snieg.appendChild(s);
    }
  }


  // Kalendarz adwentowy
  var kal = document.getElementById('kalendarz');
  if (kal) {
    var dni = [
      ['Dzień dobry, tu Psotek', 'Najmłodszy elf poprawia czapkę, przedstawia się i obiecuje pisać codziennie aż do Wigilii.'],
      ['Wycieczka po warsztacie', 'Hala Zabawek, Fabryka Pierników i Wieża Listów. A Psotek śpi w szufladzie z kokardkami.'],
      ['Kometka ma katar', 'Reniferka kicha tak głośno, że z półek spadają bombki. Ktoś musi się nią zaopiekować.'],
      ['Fabryka Pierników', 'Psotek miał tylko układać pierniki na blasze. Zjadł siedem. Może osiem.'],
      ['Buty na błysk', 'Jutro Mikołajki, więc buty przy drzwiach mają lśnić jak sopelki.'],
      ['Mikołajki', 'Mikołaj wraca nad ranem, a Psotek zostaje sam z Bombką i jednym bardzo złym guzikiem.'],
      ['Kropki, wszędzie kropki', 'Warsztat zasypany papierem w kropki aż po sufit. Sprzątają wszyscy razem.'],
      ['Szkoła latania', 'Młode renifery uczą się startować, a Kometka ląduje prosto w zaspie.'],
      ['Wieża Listów', 'Mikołaj czyta listy przy kominku i wspomina Twoje dziecko po imieniu.'],
      ['Elfi szyfr', 'Tajna wiadomość z samych liczb. Odczyta ją tylko prawdziwy Pomocnik Mikołaja.'],
      ['Wielka Księga', 'Przy imieniu Twojego dziecka błyszczy nowa złota gwiazdka.'],
      ['Zawody bałwanów', 'Bombka maluje bałwana na różowo, a Kometka zjada wszystkie marchewki.'],
      ['Dzwoneczek zaginął', 'Ze sań zniknął Złoty Dzwoneczek, a bez niego sanie nie wzniosą się nawet na centymetr.'],
      ['Lista podejrzanych', 'Kometka, Bombka, a może kot Mruczek? Psotek notuje i prosi o pomoc w śledztwie.'],
      ['Zagadka dla detektywa', 'Na miejscu zdarzenia leży karteczka z wierszykiem. Trzeba ją rozgryźć.'],
      ['Znalazł się', 'Dzwoneczek spał w kłębku włóczki Mruczka, a Mruczek udaje, że pierwsze słyszy.'],
      ['Choinka w warsztacie', 'Każdy elf wiesza ozdobę zrobioną własnymi rękami. Ta od Psotka jest trochę krzywa.'],
      ['Trema Psotka', 'Psotek będzie trzymał mapę w saniach i trzęsą mu się kolana.'],
      ['Kolędy przy kominku', 'Mikołaj gra na akordeonie, a Kometka buczy basem, trochę fałszuje, ale za to z serca.'],
      ['Pakowanie prezentów', 'Kilometry wstążki, a na półce „Polska” mignęło jedno znajome imię.'],
      ['Najkrótszy dzień', 'Nad Laponią tańczy zorza, a elfy zapalają w oknach wszystkie lampiony.'],
      ['Ostatnie sprawdzanie', 'Mikołaj liczy gwiazdki w Wielkiej Księdze i uśmiecha się pod nosem.'],
      ['Wolne miejsce przy stole', 'Psotek pyta, czy u Was też zostawia się nakrycie dla niespodziewanego gościa.'],
      ['Pierwsza gwiazdka', 'Psotek żegna się czule i razem z Twoim dzieckiem wypatruje pierwszej gwiazdki.']
    ];
    var gwiazda = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l3 6.5 7 1-5 5 1.2 7L12 18l-6.2 3.5L7 14.5l-5-5 7-1z" fill="#B42318"/></svg>';
    var opis = document.getElementById('kal-opis');
    var pokaz = function (n, btn) {
      kal.querySelectorAll('.okno').forEach(function (o) { o.classList.remove('wybrane'); o.setAttribute('aria-pressed', 'false'); });
      btn.classList.add('otwarte', 'wybrane');
      btn.setAttribute('aria-pressed', 'true');
      document.getElementById('kal-data').textContent = n + ' grudnia';
      document.getElementById('kal-tytul').textContent = dni[n - 1][0];
      document.getElementById('kal-tekst').textContent = dni[n - 1][1];
      opis.classList.remove('zmiana');
      void opis.offsetWidth;
      opis.classList.add('zmiana');
    };
    dni.forEach(function (_, idx) {
      var n = idx + 1;
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'okno' + (n === 6 || n === 24 ? ' wazne' : '');
      b.setAttribute('aria-label', n + ' grudnia: ' + dni[idx][0]);
      b.setAttribute('aria-pressed', 'false');
      b.innerHTML = '<span class="srodek">' + gwiazda + '</span><span class="drzwi">' + n + '</span>';
      b.addEventListener('click', function () { pokaz(n, b); });
      kal.appendChild(b);
    });
    kal.firstElementChild.classList.add('otwarte', 'wybrane');
  }

  // Odsłanianie sekcji przy przewijaniu
  var cele2 = document.querySelectorAll('.naglowek, .krok, .mini, .pakiet, .kalendarz-box, .srodek-uklad, .rodzice-tekst, .w-kopercie li, .ups, .formularz, .faq details, .kraina-tekst, .final-tekst, .podglad-tekst, .hero-list');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (wpisy) {
      wpisy.forEach(function (w) {
        if (w.isIntersecting) { w.target.classList.add('widac'); io.unobserve(w.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    cele2.forEach(function (el, k) {
      el.classList.add('odslon');
      el.style.transitionDelay = ((k % 3) * 90) + 'ms';
      io.observe(el);
    });
  }
})();

// ===== Żywa scena: paralaksa, śnieg w sekcjach, iskierki za kursorem =====
(function () {
  'use strict';
  var spokojnie = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  var warstwy = document.querySelectorAll('.warstwa');
  if (warstwy.length && !spokojnie) {
    var mx = 0, sy = 0, czeka = false;
    var rysuj = function () {
      czeka = false;
      warstwy.forEach(function (w) {
        var g = parseFloat(w.getAttribute('data-g')) || 0;
        w.style.transform = 'translate3d(' + (mx * g * -26).toFixed(1) + 'px,' + (sy * (1 - g) * 0.22).toFixed(1) + 'px,0)';
      });
    };
    var popros = function () { if (!czeka) { czeka = true; requestAnimationFrame(rysuj); } };
    window.addEventListener('scroll', function () { sy = Math.min(window.scrollY, 900); popros(); }, { passive: true });
    window.addEventListener('mousemove', function (e) { mx = e.clientX / window.innerWidth - 0.5; popros(); }, { passive: true });
  }

  document.querySelectorAll('.snieg-sekcja').forEach(function (box) {
    for (var i = 0; i < 30; i++) {
      var p = document.createElement('span');
      var size = 2 + ((i * 7) % 4), dur = 10 + ((i * 13) % 10);
      p.className = 'platek';
      p.style.left = ((i * 43) % 100) + '%';
      p.style.width = p.style.height = size + 'px';
      p.style.opacity = 0.3 + ((i * 11) % 5) / 10;
      p.style.animationDuration = dur + 's';
      p.style.animationDelay = (-((i * 3.1) % dur)).toFixed(1) + 's';
      box.appendChild(p);
    }
  });

  if (!spokojnie && window.matchMedia('(hover: hover)').matches) {
    var ostatnio = 0;
    window.addEventListener('mousemove', function (e) {
      var teraz = Date.now();
      if (teraz - ostatnio < 70) { return; }
      ostatnio = teraz;
      var s = document.createElement('span');
      s.className = 'iskierka';
      s.style.left = e.clientX + 'px';
      s.style.top = e.clientY + 'px';
      s.style.setProperty('--dx', ((Math.random() - 0.5) * 40).toFixed(0) + 'px');
      s.style.setProperty('--dy', (10 + Math.random() * 30).toFixed(0) + 'px');
      document.body.appendChild(s);
      setTimeout(function () { s.remove(); }, 820);
    }, { passive: true });
  }
})();

// ===== Paralaksa ilustracji =====
(function () {
  'use strict';
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
  var el = document.querySelectorAll('.kraina-obraz img');
  if (!el.length) { return; }
  var czeka = false;
  var rysuj = function () {
    czeka = false;
    el.forEach(function (img) {
      var r = img.parentNode.parentNode.getBoundingClientRect();
      var p = Math.max(-1, Math.min(1, (r.top + r.height / 2 - window.innerHeight / 2) / window.innerHeight));
      img.style.transform = 'translate3d(0,' + (p * -50).toFixed(1) + 'px,0) scale(1.05)';
    });
  };
  window.addEventListener('scroll', function () { if (!czeka) { czeka = true; requestAnimationFrame(rysuj); } }, { passive: true });
  rysuj();
})();

// ===== Hero: niebo (gwiazdy, spadające gwiazdy, sanie Mikołaja), koperty, paralaksa =====
(function () {
  var hero = document.querySelector('.hero');
  var c = document.getElementById('niebo');
  if (!hero || !c || !c.getContext) { return; }
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
  var ctx = c.getContext('2d'), W = 0, H = 0, dpr = Math.min(window.devicePixelRatio || 1, 2);
  var gwiazdy = [], pyl = [], spadajace = [], sanie = null, nastepneSanie = 2500, nastepnaSpadajaca = 3500;
  var mobile = false, obrazTop = 0;

  function rozmiar() {
    var r = hero.getBoundingClientRect();
    W = r.width; H = r.height; mobile = W < 900;
    var o = hero.querySelector('.hero-obraz');
    obrazTop = o ? o.getBoundingClientRect().top - r.top : 0;
    c.width = Math.round(W * dpr); c.height = Math.round(H * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    gwiazdy = [];
    var n = mobile ? 40 : 90;
    for (var i = 0; i < n; i++) {
      gwiazdy.push({ x: Math.random() * W, y: Math.random() * H * (mobile ? 0.5 : 0.42), r: Math.random() * 1.3 + 0.4, f: Math.random() * 6.28, s: 0.6 + Math.random() * 1.8 });
    }
  }

  // Sanie z reniferami, skierowane w lewo, rysowane jako złota sylwetka
  function rysujSanie(x, y, skala, t) {
    ctx.save();
    ctx.translate(x, y); ctx.scale(skala, skala);
    ctx.fillStyle = '#FFE9B0'; ctx.strokeStyle = '#FFE9B0';
    ctx.shadowColor = 'rgba(255,205,110,.95)'; ctx.shadowBlur = 14;
    ctx.lineCap = 'round'; ctx.lineWidth = 2.2;
    for (var k = 0; k < 2; k++) {
      var rx = k * 46, faza = t * 0.012 + k * 1.4, bob = Math.sin(faza) * 2;
      ctx.save(); ctx.translate(rx, bob);
      ctx.beginPath(); ctx.ellipse(0, 0, 15, 6.5, -0.08, 0, 6.283); ctx.fill();           // tułów
      ctx.beginPath(); ctx.moveTo(-11, -3); ctx.lineTo(-17, -12); ctx.lineWidth = 5; ctx.stroke(); // szyja
      ctx.beginPath(); ctx.ellipse(-20, -13, 5.5, 3.4, -0.3, 0, 6.283); ctx.fill();         // głowa
      ctx.lineWidth = 1.6; ctx.beginPath();                                                   // poroże
      ctx.moveTo(-18, -16); ctx.lineTo(-15, -25); ctx.moveTo(-16.5, -21); ctx.lineTo(-11, -24);
      ctx.moveTo(-20, -16); ctx.lineTo(-23, -25); ctx.moveTo(-22, -21); ctx.lineTo(-27, -23); ctx.stroke();
      ctx.lineWidth = 2.4; ctx.beginPath();                                                   // nogi w galopie
      var a = Math.sin(faza * 2) * 7;
      ctx.moveTo(-9, 4); ctx.lineTo(-16 - a, 13); ctx.moveTo(-5, 4); ctx.lineTo(-10 + a, 14);
      ctx.moveTo(8, 4); ctx.lineTo(14 + a, 13); ctx.moveTo(11, 3); ctx.lineTo(19 - a, 11); ctx.stroke();
      ctx.restore();
    }
    ctx.lineWidth = 1; ctx.beginPath(); ctx.moveTo(12, -2); ctx.quadraticCurveTo(70, 6, 104, -2); ctx.stroke(); // lejce
    ctx.beginPath();                                                                            // sanie
    ctx.moveTo(96, -2); ctx.quadraticCurveTo(94, 12, 108, 14); ctx.lineTo(150, 14); ctx.quadraticCurveTo(158, 12, 156, -12);
    ctx.lineTo(146, -10); ctx.quadraticCurveTo(140, 2, 128, 2); ctx.lineTo(108, 2); ctx.quadraticCurveTo(104, -2, 104, -6); ctx.closePath(); ctx.fill();
    ctx.lineWidth = 2; ctx.beginPath(); ctx.moveTo(88, 16); ctx.quadraticCurveTo(92, 22, 104, 22); ctx.lineTo(158, 22); ctx.stroke(); // płoza
    ctx.beginPath(); ctx.arc(124, -6, 9, 3.14, 0); ctx.fill();                                   // Mikołaj
    ctx.beginPath(); ctx.arc(123, -18, 5, 0, 6.283); ctx.fill();
    ctx.beginPath(); ctx.moveTo(118, -21); ctx.quadraticCurveTo(124, -32, 132, -26); ctx.lineTo(128, -20); ctx.fill(); // czapka
    ctx.beginPath(); ctx.arc(141, -12, 8, 0, 6.283); ctx.fill();                                 // worek
    ctx.restore();
  }

  function klatka(t, dt) {
    ctx.clearRect(0, 0, W, H);
    // migoczące gwiazdy
    for (var i = 0; i < gwiazdy.length; i++) {
      var g = gwiazdy[i], al = 0.25 + 0.75 * Math.pow((Math.sin(g.f + t * 0.001 * g.s) + 1) / 2, 3);
      ctx.globalAlpha = al; ctx.fillStyle = '#FFF8E0';
      ctx.beginPath(); ctx.arc(g.x, g.y, g.r, 0, 6.283); ctx.fill();
      if (g.r > 1.45 && al > 0.8) { ctx.fillRect(g.x - 4, g.y - 0.4, 8, 0.8); ctx.fillRect(g.x - 0.4, g.y - 4, 0.8, 8); }
    }
    ctx.globalAlpha = 1;
    // spadające gwiazdy
    nastepnaSpadajaca -= dt;
    if (nastepnaSpadajaca <= 0) {
      spadajace.push({ x: W * (0.45 + Math.random() * 0.5), y: H * (0.04 + Math.random() * 0.18), vx: -(0.7 + Math.random() * 0.4), vy: 0.32 + Math.random() * 0.15, z: 0 });
      nastepnaSpadajaca = 4500 + Math.random() * 5000;
    }
    for (var s = spadajace.length - 1; s >= 0; s--) {
      var sp = spadajace[s]; sp.z += dt;
      var p = sp.z / 900; if (p >= 1) { spadajace.splice(s, 1); continue; }
      var hx = sp.x + sp.vx * sp.z, hy = sp.y + sp.vy * sp.z;
      var gr = ctx.createLinearGradient(hx, hy, hx - sp.vx * 140, hy - sp.vy * 140);
      gr.addColorStop(0, 'rgba(255,250,230,' + (1 - p) + ')'); gr.addColorStop(1, 'rgba(255,250,230,0)');
      ctx.strokeStyle = gr; ctx.lineWidth = 2; ctx.beginPath(); ctx.moveTo(hx, hy); ctx.lineTo(hx - sp.vx * 140, hy - sp.vy * 140); ctx.stroke();
    }
    // sanie Mikołaja
    nastepneSanie -= dt;
    if (!sanie && nastepneSanie <= 0) { sanie = { z: 0, czas: mobile ? 7000 : 10000 }; }
    if (sanie) {
      sanie.z += dt;
      var q = sanie.z / sanie.czas;
      if (q >= 1) { sanie = null; nastepneSanie = 14000 + Math.random() * 6000; }
      else {
        var skala = mobile ? 0.6 : Math.max(0.7, Math.min(1.05, W / 1400));
        var x = W + 60 - q * (W + 260);
        var y = (mobile ? obrazTop + 70 - Math.sin(q * Math.PI) * 30 : H * 0.32 - Math.sin(q * Math.PI) * H * 0.13) + Math.sin(q * 18) * 3;
        // złoty pył za saniami
        for (var n = 0; n < 2; n++) {
          pyl.push({ x: x + 150 * skala + Math.random() * 6, y: y + 18 * skala + (Math.random() - 0.5) * 8, vx: 0.02 + Math.random() * 0.05, vy: 0.01 + Math.random() * 0.04, z: 0, zycie: 900 + Math.random() * 900, r: Math.random() * 1.8 + 0.6 });
        }
        rysujSanie(x, y, skala, t);
      }
    }
    for (var j = pyl.length - 1; j >= 0; j--) {
      var d = pyl[j]; d.z += dt;
      if (d.z > d.zycie) { pyl.splice(j, 1); continue; }
      var w = 1 - d.z / d.zycie;
      ctx.globalAlpha = w; ctx.fillStyle = j % 3 ? '#FFD97A' : '#FFFFFF';
      ctx.beginPath(); ctx.arc(d.x + d.vx * d.z, d.y + d.vy * d.z, d.r * w + 0.3, 0, 6.283); ctx.fill();
    }
    ctx.globalAlpha = 1;
  }

  var widoczny = true, ost = 0;
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (e) { widoczny = e[0].isIntersecting; }).observe(hero);
  }
  function petla(t) {
    var dt = Math.min(50, t - (ost || t)); ost = t;
    if (widoczny && !document.hidden) { klatka(t, dt); }
    requestAnimationFrame(petla);
  }
  rozmiar();
  window.addEventListener('resize', rozmiar);
  requestAnimationFrame(petla);

  // koperty unoszące się z sanek elfów i z worka Mikołaja
  var koperty = document.getElementById('koperty');
  var zrodla = [[75.5, 78], [72, 80], [21.5, 64]];
  var licznik = 0;
  setInterval(function () {
    if (!widoczny || document.hidden || !koperty) { return; }
    var z = zrodla[licznik++ % zrodla.length];
    var k = document.createElement('span');
    k.className = 'koperta';
    k.style.left = (z[0] + (Math.random() - 0.5) * 3) + '%';
    k.style.top = (z[1] + (Math.random() - 0.5) * 2) + '%';
    k.style.setProperty('--dx', ((Math.random() - 0.5) * 12) + 'cqw');
    k.style.setProperty('--r', ((Math.random() - 0.5) * 70) + 'deg');
    k.style.setProperty('--t', (4.5 + Math.random() * 2) + 's');
    k.addEventListener('animationend', function () { k.remove(); });
    koperty.appendChild(k);
  }, 1300);

  // delikatna paralaksa za kursorem
  var ruch = document.querySelector('.scena-ruch');
  if (ruch && window.matchMedia('(pointer: fine)').matches) {
    hero.addEventListener('pointermove', function (e) {
      var r = hero.getBoundingClientRect();
      ruch.style.setProperty('--px', (((e.clientX - r.left) / r.width - 0.5) * -18).toFixed(1) + 'px');
      ruch.style.setProperty('--py', (((e.clientY - r.top) / r.height - 0.5) * -10).toFixed(1) + 'px');
    });
    hero.addEventListener('pointerleave', function () { ruch.style.setProperty('--px', '0px'); ruch.style.setProperty('--py', '0px'); });
  }
})();

// ===== Przyklejony nagłówek =====
(function () {
  var belka = document.getElementById('belka');
  var hero = document.querySelector('.hero');
  if (!belka || !hero) { return; }
  var pokaz = function (tak) {
    belka.classList.toggle('widac', tak);
    belka.setAttribute('aria-hidden', tak ? 'false' : 'true');
    belka.querySelectorAll('a').forEach(function (a) { a.tabIndex = tak ? 0 : -1; });
  };
  // Nagłówek tylko przy przewijaniu w górę (po minięciu hero); w dół chowa się, żeby nie zasłaniać treści
  var ostatnieY = window.scrollY, widac = false;
  var sprawdz = function () {
    var y = window.scrollY, d = y - ostatnieY;
    if (hero.getBoundingClientRect().bottom >= 80) { widac = false; }
    else if (d < -6) { widac = true; }
    else if (d > 6) { widac = false; }
    if (Math.abs(d) > 6 || hero.getBoundingClientRect().bottom >= 80) { ostatnieY = y; }
    pokaz(widac);
  };
  window.addEventListener('scroll', sprawdz, { passive: true });
  sprawdz();
  // podświetlenie sekcji, w której jesteśmy
  var linki = belka.querySelectorAll('.belka-linki a');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (wpisy) {
      wpisy.forEach(function (w) {
        if (w.isIntersecting) {
          linki.forEach(function (a) { a.classList.toggle('aktywny', a.getAttribute('href') === '#' + w.target.id); });
        }
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    linki.forEach(function (a) { var s = document.querySelector(a.getAttribute('href')); if (s) { io.observe(s); } });
  }
})();

// Opinie rodziców: tylko prawdziwe, z pliku assets/opinie.json
// Format wpisu: {"tekst": "...", "autor": "Ania, mama Zosi (5 l.)", "miasto": "Kraków", "gwiazdki": 5, "zdjecie": "assets/img/opinie/ania.jpg"}
(function () {
  var lista = document.getElementById('opinie-lista'), puste = document.getElementById('opinie-puste');
  if (!lista || !window.fetch) { return; }
  fetch('assets/opinie.json?v=' + Date.now()).then(function (r) { return r.json(); }).then(function (op) {
    if (!Array.isArray(op) || !op.length) { return; }
    op.forEach(function (o) {
      var f = document.createElement('figure'); f.className = 'opinia';
      if (o.zdjecie) { var im = document.createElement('img'); im.src = o.zdjecie; im.alt = ''; im.loading = 'lazy'; f.appendChild(im); }
      var g = document.createElement('div'); g.className = 'gwiazdki'; g.setAttribute('aria-label', (o.gwiazdki || 5) + ' na 5');
      g.textContent = '★★★★★'.slice(0, o.gwiazdki || 5); f.appendChild(g);
      var q = document.createElement('blockquote'); q.textContent = o.tekst; f.appendChild(q);
      var c = document.createElement('figcaption'); c.textContent = o.autor + (o.miasto ? ', ' + o.miasto : ''); f.appendChild(c);
      lista.appendChild(f);
    });
    lista.hidden = false; puste.hidden = true;
    var sek = document.getElementById('opinie'); if (sek) { sek.hidden = false; }
  }).catch(function () {});
})();

// Meta: obejrzenie przykładowego listu (raz)
(function () {
  var l = document.getElementById('podglad-list');
  if (!l || !('IntersectionObserver' in window)) { return; }
  var io = new IntersectionObserver(function (w) {
    if (w[0].isIntersecting) { io.disconnect(); if (window.elfTrack) { window.elfTrack('ViewContent', { content_name: 'Przykładowy list od Psotka', content_type: 'product' }); } }
  }, { threshold: 0.4 });
  io.observe(l);
})();
