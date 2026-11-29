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

  // Suma
  function przelicz() {
    var wybrany = document.querySelector('input[name="pakiet"]:checked');
    if (!wybrany || !lista) { return; }
    var suma = parseInt(wybrany.getAttribute('data-cena'), 10) + 9 * (lista.querySelectorAll('.dziecko').length - 1);
    document.getElementById('suma').textContent = suma + ' zł';
  }
  document.querySelectorAll('input[name="pakiet"]').forEach(function (r) { r.addEventListener('change', przelicz); });
  document.querySelectorAll('[data-wybierz]').forEach(function (b) {
    b.addEventListener('click', function () {
      var r = document.querySelector('input[name="pakiet"][value="' + b.getAttribute('data-wybierz') + '"]');
      if (r) { r.checked = true; przelicz(); }
    });
  });

  // Podgląd listu w hero
  var podgladImie = document.getElementById('podglad-imie');
  var recznie = false;
  function pierwszeDziecko() { return lista ? lista.querySelector('.dziecko') : null; }
  if (podgladImie) {
    podgladImie.addEventListener('input', function () {
      var v = podgladImie.value.trim() || 'Zosia';
      document.querySelectorAll('[data-imie]').forEach(function (el) { el.textContent = v; });
      var k = pierwszeDziecko();
      if (k && !recznie) { k.querySelector('[data-name="imie"]').value = podgladImie.value.trim(); }
    });
  }
  if (lista) {
    lista.addEventListener('input', function (e) {
      if (e.target.getAttribute('data-name') === 'imie') { recznie = true; }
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
      ['Pierwszy list od Psotka za:', Date.parse('2026-12-01T00:00:00+01:00')],
      ['Do Mikołajek zostało:', Date.parse('2026-12-06T00:00:00+01:00')],
      ['Do Wigilii zostało:', Date.parse('2026-12-24T00:00:00+01:00')]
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
      ['Psotek się przedstawia', 'Pierwszy list, mapa warsztatu i legitymacja Pomocnika Mikołaja z imieniem dziecka.'],
      ['Wycieczka po warsztacie', 'Hala Zabawek, Fabryka Pierników i Wieża Listów. Misja: sprzątanie zabawek na czas.'],
      ['Kometka ma katar', 'Reniferka kicha tak, że spadają bombki. Misja: zatroszcz się dziś o kogoś w domu.'],
      ['Fabryka Pierników', 'Psotek zjadł „tylko siedem” pierników. Misja: pomoc w kuchni.'],
      ['Jutro Mikołajki!', 'Mikołaj pakuje sanie na próbną trasę. Misja: wyczyść buty i postaw je przy drzwiach.'],
      ['Mikołajki', 'Buty lśniły jak gwiazdy! A Psotek został sam w warsztacie i coś poszło nie tak…'],
      ['Wielkie sprzątanie', 'Góra papieru w kropki po sam sufit. O tym, że przyznanie się do błędu nie boli.'],
      ['Szkoła latania', 'Młode renifery uczą się startować. Misja: trening renifera, czyli skoki i przysiady.'],
      ['Wieża Listów', 'Mikołaj czyta listy przy kominku i wspomina Twoje dziecko po imieniu.'],
      ['Elfi szyfr', 'Tajna wiadomość od Mikołaja zapisana liczbami. Do rozszyfrowania razem.'],
      ['Wielka Księga', 'Złota gwiazdka za coś, z czego dziecko jest dumne. Misja: laurka dla babci lub dziadka.'],
      ['Zawody bałwanów', 'Bombka pomalował bałwana na różowo. Misja: ulep bałwana, choćby ze skarpetki.'],
      ['Zaginął Złoty Dzwoneczek!', 'ALARM w warsztacie! Bez dzwoneczka sanie nie wystartują. Początek śledztwa.'],
      ['Podejrzani', 'Reniferka Kometka, elf Bombka i kot Mruczek. Kto zabrał dzwoneczek?'],
      ['Zagadka dla detektywa', 'Wierszyk-wskazówka znaleziony na miejscu zdarzenia. Dziecko rozwiązuje zagadkę.'],
      ['Zagadka rozwiązana!', 'Dzwoneczek odnaleziony, a dziecko dostaje złotą lupę detektywa w Wielkiej Księdze.'],
      ['Choinka w warsztacie', 'Każdy elf wiesza ozdobę, którą zrobił sam. Misja: własna ozdoba na choinkę.'],
      ['Trema', 'Psotek ma trzymać mapę w saniach i się boi. O odwadze, prosto i ciepło.'],
      ['Kolędy w warsztacie', 'Mikołaj gra na akordeonie, Kometka buczy basem. Misja: wspólne kolędowanie.'],
      ['Pakowanie prezentów', 'Na półce „Polska” mignęło znajome imię… Misja: mały prezent dla kogoś z rodziny.'],
      ['Najkrótszy dzień', 'Zorza polarna nad Laponią. Misja: kolacja przy lampkach i rozmowa o całym roku.'],
      ['Ostatnie sprawdzanie', 'Mikołaj liczy gwiazdki w Wielkiej Księdze i uśmiecha się bardzo szeroko.'],
      ['Wolne miejsce przy stole', 'O polskim zwyczaju dodatkowego nakrycia dla niespodziewanego gościa.'],
      ['Pierwsza gwiazdka', 'Pożegnanie Psotka, opłatek i certyfikat z Listy Grzecznych Dzieci z podpisem Mikołaja.']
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
  var cele2 = document.querySelectorAll('.naglowek, .karta, .mini, .pakiet, .kalendarz-box, .cechy, .ups, .formularz, .faq details, .final');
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
