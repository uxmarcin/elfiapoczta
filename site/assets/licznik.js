/* Licznik bez ciasteczek: wysyła tylko nazwę zdarzenia i źródło ruchu (meta/google/…).
   Nic nie zapisuje w przeglądarce. Każde zdarzenie liczy się raz na wczytanie strony. */
(function () {
  var q = new URLSearchParams(location.search), r = document.referrer || '';
  var u = (q.get('utm_source') || '').toLowerCase();
  var z = q.get('fbclid') || /^(fb|facebook|ig|instagram|meta)/.test(u) ? 'meta'
    : q.get('gclid') || /google/.test(u) ? 'google'
    : /facebook\.com/.test(r) ? 'fb' : /instagram\.com/.test(r) ? 'ig' : /google\./.test(r) ? 'google'
    : r && r.indexOf(location.host) < 0 ? 'inne' : 'bezposrednio';
  var byly = {};
  function licz(e) {
    if (byly[e]) { return; }
    byly[e] = 1;
    var d = new FormData(); d.append('e', e); d.append('z', z);
    try { if (!(navigator.sendBeacon && navigator.sendBeacon('/api/licznik.php', d))) { fetch('/api/licznik.php', { method: 'POST', body: d, keepalive: true }); } } catch (er) {}
  }
  window.elfLicz = licz;
  var placowki = /dla-placowek/.test(location.pathname);
  licz(placowki ? 'placowki_wejscie' : 'wejscie');
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a,button,[data-wybierz]');
    if (!a) { return; }
    if (a.id === 'cta-imie') { licz('cta_imie'); }
    else if (a.getAttribute('href') === '#zamow') { licz('cta_zamow'); }
    else if (a.hasAttribute('data-wybierz')) { licz('pakiet'); }
  }, true);
  document.addEventListener('input', function (e) {
    var t = e.target;
    if (t.id === 'podglad-imie') { licz('podglad_imie'); }
    else if (t.getAttribute && t.getAttribute('data-name') === 'imie') { licz('formularz_imie'); }
  }, true);
  document.addEventListener('submit', function (e) {
    if (e.target.id === 'formularz') { licz('zamowienie_start'); }
    else if (e.target.id === 'pl-formularz') { licz('placowki_zamowienie'); }
  }, true);
})();
