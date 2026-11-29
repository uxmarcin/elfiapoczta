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
