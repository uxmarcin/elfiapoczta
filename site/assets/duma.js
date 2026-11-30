// „Z czego dziecko jest dumne?”: zamiast zwiniętego pola pytanie z decyzją (Chcę / Innym razem),
// które pojawia się po wybraniu pakietu albo wpisaniu imienia
(function () {
  var lista = document.getElementById('dzieci');
  if (!lista) { return; }
  var pakietWybrany = false;

  var css = document.createElement('style');
  css.textContent =
    '.duma-pytanie{border-top:1px dashed var(--linia,#E4D3AE);padding-top:16px;margin-top:6px;display:flex;flex-direction:column;gap:6px}' +
    '.duma-pytanie[hidden]{display:none}' +
    '.duma-q{margin:0;font-weight:800;font-size:17px;line-height:1.35;color:var(--tusz,#1D2433)}' +
    '.duma-sub{margin:0;font-size:15px;color:#6B5A44}' +
    '.duma-btns{display:flex;flex-wrap:wrap;gap:10px;margin-top:8px}' +
    '.duma-btns .btn{min-height:46px;flex:1 1 140px}' +
    '.duma-pominiete{margin:6px 0 0;font-size:14px;color:#6B5A44}' +
    '.duma-pominiete button{border:0;background:none;padding:10px 2px;color:var(--ziel,#2F5E3B);font:800 14px/1.3 Nunito,sans-serif;text-decoration:underline;cursor:pointer}' +
    'details.duma.duma-wybrana>summary{display:none}' +
    'details.duma.duma-wybrana{border-top:0;padding-top:4px}';
  document.head.appendChild(css);

  function plec(k) { return (k.querySelector('[data-name="plec"]:checked') || {}).value || 'c'; }
  function imie(k) { var i = k.querySelector('[data-name="imie"]'); return i ? i.value.trim() : ''; }

  function tekst(k) {
    var p = plec(k), im = imie(k);
    var kto = im ? '<b></b>' : (p === 'c' ? 'Twoja córka' : 'Twój syn');
    var q = k.querySelector('.duma-q');
    q.innerHTML = 'Czy chcesz opowiedzieć, z czego ' + kto + ' jest ' + (p === 'c' ? 'dumna' : 'dumny') + '?';
    if (im) { q.querySelector('b').textContent = im; }
  }

  function stan(k) {
    var d = k.querySelector('details.duma'), pyt = k.querySelector('.duma-pytanie'), pom = k.querySelector('.duma-pominiete');
    if (!d || !pyt) { return; }
    var decyzja = k.getAttribute('data-duma');
    tekst(k);
    d.hidden = decyzja !== 'tak';
    pyt.hidden = !!decyzja || !(pakietWybrany || imie(k));
    pom.hidden = decyzja !== 'nie';
  }

  function przygotuj(k) {
    if (k.querySelector('.duma-pytanie')) { return; }
    var d = k.querySelector('details.duma');
    if (!d) { return; }
    var pyt = document.createElement('div');
    pyt.className = 'pole pelne duma-pytanie';
    pyt.innerHTML = '<p class="duma-q"></p><p class="duma-sub">Elf Psotek weźmie to pod uwagę ☺️</p>' +
      '<div class="duma-btns"><button type="button" class="btn btn-gold btn-maly" data-duma="tak">Chcę</button>' +
      '<button type="button" class="btn btn-line btn-maly" data-duma="nie">Innym razem</button></div>';
    var pom = document.createElement('p');
    pom.className = 'pole pelne duma-pominiete';
    pom.innerHTML = 'Psotek napisze bez tego. <button type="button" data-duma="tak">Jednak chcę opowiedzieć</button>';
    d.parentNode.insertBefore(pyt, d);
    d.parentNode.insertBefore(pom, d);
    k.addEventListener('click', function (e) {
      var b = e.target.closest('[data-duma]');
      if (!b || !k.contains(b)) { return; }
      var v = b.getAttribute('data-duma');
      k.setAttribute('data-duma', v);
      if (v === 'tak') {
        d.classList.add('duma-wybrana'); d.open = true;
        stan(k);
        var t = d.querySelector('textarea'); if (t) { t.focus({ preventScroll: true }); d.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
      } else { stan(k); }
    });
    k.addEventListener('input', function () { stan(k); });
    k.addEventListener('change', function () { stan(k); });
    stan(k);
  }

  function wszystkie() { lista.querySelectorAll('.dziecko').forEach(function (k) { przygotuj(k); stan(k); }); }

  // Pakiet wybrany: kafle, „Inna liczba poranków”, suwak albo przyciski cennika
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-wybierz],[data-liczba],#inna-liczba,#na-adwent')) { pakietWybrany = true; setTimeout(wszystkie, 0); }
  });
  document.addEventListener('input', function (e) {
    if (e.target && e.target.id === 'suwak') { pakietWybrany = true; wszystkie(); }
  });

  new MutationObserver(wszystkie).observe(lista, { childList: true });
  wszystkie();
})();
