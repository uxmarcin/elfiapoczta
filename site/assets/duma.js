// „Z czego dziecko jest dumne?”: zamiast zwiniętego pola „opcjonalnie” pytanie z wyborem.
// Bez odpowiedzi nic nie blokuje płatności: Psotek pisze sam.
(function () {
  var lista = document.getElementById('dzieci');
  if (!lista) { return; }

  var css = document.createElement('style');
  css.textContent =
    '.duma-pytanie{border-top:1px dashed var(--linia,#E4D3AE);padding-top:16px;margin-top:6px;display:flex;flex-direction:column;gap:4px}' +
    '.duma-pytanie[hidden],.duma-pominiete[hidden],details.duma[hidden]{display:none!important}' +
    '.duma-q{margin:0;font-weight:800;font-size:17px;line-height:1.35;color:var(--tusz,#1D2433)}' +
    '.duma-sub{margin:0;font-size:15px;color:#6B5A44}' +
    '.duma-btns{display:flex;flex-wrap:wrap;gap:10px;margin-top:10px}' +
    '.duma-btns .btn{min-height:46px;flex:1 1 150px;padding-left:12px;padding-right:12px;font-size:16px;white-space:normal}' +
    '.duma-pominiete{display:block!important;text-align:left;margin:6px 0 0;font-size:14px;color:#6B5A44;border-top:1px dashed var(--linia,#E4D3AE);padding-top:10px}' +
    '.duma-pominiete button{display:inline;border:0;background:none;padding:10px 2px;color:var(--ziel,#2F5E3B);font:800 14px/1.3 Nunito,sans-serif;text-decoration:underline;cursor:pointer}' +
    'details.duma.duma-wybrana>summary{display:none}' +
    'details.duma.duma-wybrana{border-top:0;padding-top:4px}';
  document.head.appendChild(css);

  function plec(k) { return (k.querySelector('[data-name="plec"]:checked') || {}).value || 'c'; }
  function imie(k) { var i = k.querySelector('[data-name="imie"]'); return i ? i.value.trim() : ''; }

  function stan(k) {
    var d = k.querySelector('details.duma'), pyt = k.querySelector('.duma-pytanie'), pom = k.querySelector('.duma-pominiete');
    if (!d || !pyt) { return; }
    var p = plec(k), im = imie(k), q = pyt.querySelector('.duma-q');
    q.textContent = 'Z czego ' + (im || (p === 'c' ? 'Twoja córka' : 'Twój syn')) + ' jest ostatnio ' + (p === 'c' ? 'dumna' : 'dumny') + '?';
    var decyzja = k.getAttribute('data-duma');
    d.hidden = decyzja !== 'tak';
    pyt.hidden = !!decyzja;
    pom.hidden = decyzja !== 'nie';
  }

  function przygotuj(k) {
    if (k.querySelector('.duma-pytanie')) { return; }
    var d = k.querySelector('details.duma');
    if (!d) { return; }
    var rada = d.querySelector('.duma-rada');
    if (rada) { rada.textContent = 'Dokończ zdania tak, jakbyś mówił(a) wprost do dziecka. Wystarczy jedno zdanie, a puste pola Psotek uzupełni sam.'; }
    var pyt = document.createElement('div');
    pyt.className = 'pole pelne duma-pytanie';
    pyt.innerHTML = '<p class="duma-q"></p><p class="duma-sub">Psotek wplecie to w listy ☺️</p>' +
      '<div class="duma-btns"><button type="button" class="btn btn-line btn-maly" data-duma="tak">Opowiem Psotkowi</button>' +
      '<button type="button" class="btn btn-line btn-maly" data-duma="nie">Pomiń, Psotek wymyśli sam</button></div>';
    var pom = document.createElement('p');
    pom.className = 'pole pelne duma-pominiete';
    pom.innerHTML = 'Psotek wymyśli sam. <button type="button" data-duma="tak">Jednak chcę coś dopisać</button>';
    d.parentNode.insertBefore(pyt, d);
    d.parentNode.insertBefore(pom, d);
    k.addEventListener('click', function (e) {
      var b = e.target.closest('[data-duma]');
      if (!b || !k.contains(b)) { return; }
      var v = b.getAttribute('data-duma');
      k.setAttribute('data-duma', v);
      if (v === 'tak') { d.classList.add('duma-wybrana'); d.open = true; }
      stan(k);
      if (v === 'tak') { var t = d.querySelector('textarea'); if (t) { t.focus({ preventScroll: true }); d.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); } }
    });
    k.addEventListener('input', function () { stan(k); });
    k.addEventListener('change', function () { stan(k); });
    stan(k);
  }

  function wszystkie() { lista.querySelectorAll('.dziecko').forEach(przygotuj); }
  new MutationObserver(wszystkie).observe(lista, { childList: true });
  wszystkie();
})();
