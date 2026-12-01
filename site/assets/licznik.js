/* Licznik bez ciasteczek: wysyła tylko nazwę zdarzenia i źródło ruchu (meta/google/…).
   Nic nie zapisuje w przeglądarce. Każde zdarzenie liczy się raz na wczytanie strony. */
(function () {
  var q = new URLSearchParams(location.search), r = document.referrer || '';
  var u = (q.get('utm_source') || '').toLowerCase();
  var z = q.get('fbclid') || /^(fb|facebook|ig|instagram|meta)/.test(u) ? 'meta'
    : q.get('gclid') || /google/.test(u) ? 'google'
    : /^(wp|wpads|wp_ads)/.test(u) || /(^|\.)(wp\.pl|o2\.pl)$/.test(r ? new URL(r).hostname : '') ? 'wp'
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
  // Sygnał „jestem na stronie” co 30 s, tylko gdy karta jest widoczna; losowy numer żyje tylko do zamknięcia karty
  var nr = ''; try { var a = new Uint32Array(2); crypto.getRandomValues(a); nr = a[0].toString(36) + a[1].toString(36); } catch (er) { nr = Math.random().toString(36).slice(2) + Date.now().toString(36); }
  var str = placowki ? 'placowki' : (/^\/(index\.html)?$/.test(location.pathname) ? 'glowna' : 'inne');
  function ping() {
    if (document.visibilityState !== 'visible') { return; }
    var d = new FormData(); d.append('e', 'ping'); d.append('i', nr.slice(0, 24)); d.append('p', str); d.append('z', z);
    try { if (!(navigator.sendBeacon && navigator.sendBeacon('/api/licznik.php', d))) { fetch('/api/licznik.php', { method: 'POST', body: d, keepalive: true }); } } catch (er) {}
  }
  ping(); setInterval(ping, 30000);
  document.addEventListener('visibilitychange', ping);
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
