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

  // Formularz: dzieci
  var lista = document.getElementById('dzieci');
  var szablon = document.getElementById('szablon-dziecka');
  var dodaj = document.getElementById('dodaj');
  var podpowiedzi = {
    c: ['byłaś bardzo dzielna u dentysty', 'pomagasz młodszemu bratu', 'nauczyłaś się jeździć na rowerze'],
    s: ['byłeś bardzo dzielny u dentysty', 'pomagasz młodszej siostrze', 'nauczyłeś się jeździć na rowerze']
  };

  function przenumeruj() {
    var karty = lista.querySelectorAll('.dziecko');
    karty.forEach(function (k, idx) {
      var n = idx + 1;
      k.querySelector('[data-tytul]').textContent = karty.length > 1 ? 'Dziecko ' + n : 'Dziecko';
      k.querySelector('[data-usun]').hidden = n === 1;
      k.querySelectorAll('[data-name]').forEach(function (el) {
        var nazwa = 'c' + n + '_' + el.getAttribute('data-name');
        el.name = nazwa;
        if (el.type !== 'radio') { el.id = nazwa; }
      });
      k.querySelectorAll('[data-for]').forEach(function (l) {
        l.htmlFor = 'c' + n + '_' + l.getAttribute('data-for');
      });
      k.querySelector('[data-name="imie"]').required = n === 1;
    });
    dodaj.hidden = karty.length >= 3;
    przelicz();
  }

  function ustawPodpowiedzi(k) {
    var plec = (k.querySelector('[data-name="plec"]:checked') || {}).value || 'c';
    ['o1', 'o2', 'o3'].forEach(function (o, i) {
      k.querySelector('[data-name="' + o + '"]').placeholder = podpowiedzi[plec][i];
    });
  }

  function nowe() {
    var k = szablon.content.firstElementChild.cloneNode(true);
    k.querySelector('[data-usun]').addEventListener('click', function () { k.remove(); przenumeruj(); });
    k.querySelectorAll('[data-name="plec"]').forEach(function (r) {
      r.addEventListener('change', function () { ustawPodpowiedzi(k); });
    });
    lista.appendChild(k);
    przenumeruj();
    ustawPodpowiedzi(k);
    return k;
  }

  if (lista && szablon) {
    nowe();
    dodaj.addEventListener('click', function () {
      var k = nowe();
      k.querySelector('[data-name="imie"]').focus();
    });
  }

  // ===== Liczba listów, dodatki i suma =====
  function cenaListow(n) { return n <= 0 ? 0 : Math.max(9, 5 + n); }
  function dzisAkcji() {
    var cz = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Warsaw', year: 'numeric', month: 'numeric', day: 'numeric' }).formatToParts(new Date());
    var r = {}; cz.forEach(function (c) { r[c.type] = parseInt(c.value, 10); });
    if (r.year < 2026 || (r.year === 2026 && r.month < 12)) { return 0; }
    if (r.year === 2026) { return r.day; }
    if (r.year === 2027 && r.month === 1) { return 31 + r.day; }
    return 99;
  }
  function slowo(n) { if (n === 1) { return 'list'; } var j = n % 10, d = n % 100; return (j >= 2 && j <= 4 && (d < 12 || d > 14)) ? 'listy' : 'listów'; }
  var DZIS = dzisAkcji();
  var MAX = Math.max(0, 24 - Math.max(1, DZIS) + 1);
  var suwak = document.getElementById('liczba');
  var opSwieta = document.getElementById('opcja-swieta');
  var opMagia = document.getElementById('opcja-magia');

  function przelicz() {
    if (!suwak || !lista) { return; }
    var n = MAX > 0 ? parseInt(suwak.value, 10) : 0;
    var start = 25 - n;
    if (MAX > 0) {
      document.getElementById('liczba-wartosc').textContent = n;
      document.getElementById('liczba-slowo').textContent = slowo(n);
      document.getElementById('liczba-opis').textContent = (n === 1 ? 'Jeden list na Wigilię, 24 grudnia' : 'Od ' + start + ' do 24 grudnia, ostatni list w Wigilię') + ' · ' + cenaListow(n) + ' zł';
      document.getElementById('mniej').disabled = n <= 1;
      document.getElementById('wiecej').disabled = n >= MAX;
      suwak.style.setProperty('--wypelnienie', (MAX > 1 ? ((n - 1) / (MAX - 1)) * 100 : 100) + '%');
    }
    var swieta = opSwieta && opSwieta.checked;
    var magia = opMagia && opMagia.checked && n > 0;
    var cenaSw = n > 0 ? 10 : 15;
    document.getElementById('cena-swieta').textContent = (n > 0 ? '+' : '') + cenaSw + ' zł';
    var dzieci = lista.querySelectorAll('.dziecko').length;
    var suma = cenaListow(n) + (swieta ? cenaSw : 0) + (magia ? 20 : 0) + 9 * (dzieci - 1);
    document.getElementById('suma').textContent = suma + ' zł';
    var cz = [];
    if (n > 0) { cz.push(n + ' ' + slowo(n)); }
    if (swieta) { cz.push('listy świąteczne'); }
    if (magia) { cz.push('piosenka i gra'); }
    if (dzieci > 1) { cz.push('rodzeństwo ×' + (dzieci - 1)); }
    document.getElementById('suma-opis').textContent = cz.length ? ' · ' + cz.join(', ') : '';
  }

  if (suwak) {
    if (MAX > 0) {
      suwak.max = MAX;
      suwak.value = MAX;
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
  if (suwak) {
    suwak.addEventListener('input', przelicz);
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
  // Ceny kart, gdy do Wigilii zostało mniej dni
  if (MAX > 0 && MAX < 24) {
    document.querySelectorAll('[data-liczba]').forEach(function (b) {
      var chce = parseInt(b.getAttribute('data-liczba'), 10);
      if (chce > MAX) {
        b.textContent = 'Wybieram ' + MAX + ' ' + slowo(MAX) + ' do Wigilii';
        var cena = b.closest('.pakiet') && b.closest('.pakiet').querySelector('.cena');
        if (cena) { cena.textContent = cenaListow(MAX) + ' zł'; }
      }
    });
  }

  // Podgląd listu w hero
  var podgladImie = document.getElementById('podglad-imie');
  var recznie = false;
  function pierwszeDziecko() { return lista ? lista.querySelector('.dziecko') : null; }
  if (podgladImie) {
    podgladImie.addEventListener('input', function () {
      var v = podgladImie.value.trim() || 'Zosiu';
      document.querySelectorAll('[data-imie]').forEach(function (el) { el.textContent = v; });
      var k = pierwszeDziecko();
      if (k && !recznie) { k.querySelector('[data-name="wolacz"]').value = podgladImie.value.trim(); }
    });
  }
  if (lista) {
    lista.addEventListener('input', function (e) {
      if (e.target.getAttribute('data-name') === 'wolacz') { recznie = true; }
    });
  }
  document.querySelectorAll('[data-plec]').forEach(function (b) {
    b.addEventListener('click', function () {
      var plec = b.getAttribute('data-plec');
      document.querySelectorAll('[data-plec]').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
      document.querySelectorAll('[data-c]').forEach(function (el) { el.textContent = el.getAttribute('data-' + plec); });
      var k = pierwszeDziecko();
      if (k) {
        var r = k.querySelector('[data-name="plec"][value="' + plec + '"]');
        if (r) { r.checked = true; ustawPodpowiedzi(k); }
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

  // Odliczanie (czas polski, zimowy: UTC+1)
  var box = document.getElementById('odliczanie');
  if (box) {
    var cele = [
      ['Pierwszy list od Psotka przyjdzie za:', Date.parse('2026-12-01T00:00:00+01:00')],
      ['Psotek przypomina o czystych butach. Mikołajki za:', Date.parse('2026-12-06T00:00:00+01:00')],
      ['Do pierwszej gwiazdki zostało:', Date.parse('2026-12-24T00:00:00+01:00')]
    ];
    var dwa = function (n) { return (n < 10 ? '0' : '') + n; };
    var tik = function () {
      var teraz = Date.now(), cel = null;
      for (var c = 0; c < cele.length; c++) { if (cele[c][1] > teraz) { cel = cele[c]; break; } }
      if (!cel) { box.hidden = true; return; }
      var sek = Math.floor((cel[1] - teraz) / 1000);
      document.getElementById('odl-etykieta').textContent = cel[0];
      document.getElementById('odl-d').textContent = Math.floor(sek / 86400);
      document.getElementById('odl-h').textContent = dwa(Math.floor(sek % 86400 / 3600));
      document.getElementById('odl-m').textContent = dwa(Math.floor(sek % 3600 / 60));
      document.getElementById('odl-s').textContent = dwa(sek % 60);
      box.hidden = false;
    };
    tik();
    setInterval(tik, 1000);
  }

  // Kalendarz adwentowy
  var kal = document.getElementById('kalendarz');
  if (kal) {
    var dni = [
      ['Dzień dobry, tu Psotek', 'Najmłodszy elf poprawia czapkę, przedstawia się i obiecuje pisać codziennie aż do Wigilii.'],
      ['Wycieczka po warsztacie', 'Hala Zabawek, Fabryka Pierników i Wieża Listów. A Psotek śpi w szufladzie z kokardkami.'],
      ['Kometka ma katar', 'Reniferka kicha tak głośno, że z półek spadają bombki. Trzeba się kimś zaopiekować.'],
      ['Fabryka Pierników', 'Psotek miał tylko układać pierniki na blasze. Zjadł siedem. Może osiem.'],
      ['Buty na błysk', 'Jutro Mikołajki, więc buty przy drzwiach mają lśnić jak sopelki.'],
      ['Mikołajki', 'Mikołaj wraca nad ranem, a Psotek zostaje sam z Bombką i jednym bardzo złym guzikiem.'],
      ['Kropki, wszędzie kropki', 'Warsztat zasypany papierem w kropki aż po sufit. Sprzątają wszyscy razem.'],
      ['Szkoła latania', 'Młode renifery uczą się startować, a Kometka ląduje prosto w zaspie.'],
      ['Wieża Listów', 'Mikołaj czyta listy przy kominku i wspomina Twoje dziecko po imieniu.'],
      ['Elfi szyfr', 'Tajna wiadomość z samych liczb. Odczyta ją tylko prawdziwy Pomocnik Mikołaja.'],
      ['Wielka Księga', 'Przy imieniu Twojego dziecka błyszczy nowa złota gwiazdka.'],
      ['Zawody bałwanów', 'Bombka maluje bałwana na różowo, a Kometka zjada wszystkie marchewki.'],
      ['Dzwoneczek zaginął', 'Ze sań zniknął Złoty Dzwoneczek, a bez niego nie wzniosą się nawet na centymetr.'],
      ['Lista podejrzanych', 'Kometka, Bombka, a może kot Mruczek? Psotek notuje i prosi o pomoc w śledztwie.'],
      ['Zagadka dla detektywa', 'Na miejscu zdarzenia leży karteczka z wierszykiem. Trzeba ją rozgryźć.'],
      ['Znalazł się', 'Dzwoneczek spał w kłębku włóczki Mruczka, a Mruczek udaje, że pierwsze słyszy.'],
      ['Choinka w warsztacie', 'Każdy elf wiesza ozdobę zrobioną własnymi rękami. Psotka jest trochę krzywa.'],
      ['Trema Psotka', 'Psotek będzie trzymał mapę w saniach i trzęsą mu się kolana.'],
      ['Kolędy przy kominku', 'Mikołaj gra na akordeonie, a Kometka buczy basem, trochę fałszuje, za to z serca.'],
      ['Pakowanie prezentów', 'Kilometry wstążki, a na półce „Polska” mignęło jedno znajome imię.'],
      ['Najkrótszy dzień', 'Nad Laponią tańczy zorza, a elfy zapalają w oknach wszystkie lampiony.'],
      ['Ostatnie sprawdzanie', 'Mikołaj liczy gwiazdki w Wielkiej Księdze i uśmiecha się w brodę.'],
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
