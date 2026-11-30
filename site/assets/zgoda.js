// Zgoda na pliki cookie + piksel Meta (ładowany wyłącznie po zgodzie)
(function () {
  'use strict';
  var KLUCZ = 'elfia-zgoda';
  var kolejka = [];
  function zgoda() { try { return localStorage.getItem(KLUCZ); } catch (e) { return null; } }
  function zapisz(v) { try { localStorage.setItem(KLUCZ, v); } catch (e) {} }

  function zaladujPiksel() {
    if (window.fbq || !window.ELF_PIKSEL) { return; }
    /* eslint-disable */
    !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
    /* eslint-enable */
    window.fbq('init', window.ELF_PIKSEL);
    window.fbq('track', 'PageView');
    kolejka.forEach(function (z) { window.fbq.apply(null, z); });
    kolejka = [];
  }

  // Wywołanie zdarzenia: elfTrack('Purchase', {value: 64.99, currency: 'PLN'}, 'id-zdarzenia')
  window.elfTrack = function (nazwa, dane, eventId) {
    var arg = ['track', nazwa, dane || {}];
    if (eventId) { arg.push({ eventID: eventId }); }
    if (zgoda() !== 'tak') { return; }
    if (window.fbq) { window.fbq.apply(null, arg); } else { kolejka.push(arg); }
  };

  function start() {
    if (zgoda() === 'tak') { wczytajId(zaladujPiksel); return; }
    if (zgoda() === 'nie') { return; }
    pokazBaner();
  }

  function wczytajId(cb) {
    if (window.ELF_PIKSEL !== undefined) { cb(); return; }
    var s = document.createElement('script');
    s.src = '/api/piksel.php'; s.async = true; s.onload = cb;
    document.head.appendChild(s);
  }

  function pokazBaner() {
    var b = document.createElement('div');
    b.className = 'zgoda-baner';
    b.setAttribute('role', 'dialog');
    b.setAttribute('aria-label', 'Pliki cookie');
    b.innerHTML = '<p><b>Ciasteczka, ale nie te z Fabryki Pierników.</b> Używamy plików cookie, żeby mierzyć skuteczność naszych reklam (piksel Meta). Szczegóły w <a href="/polityka-prywatnosci.html">polityce prywatności</a>.</p>'
      + '<div class="zgoda-przyciski"><button type="button" data-z="nie">Tylko niezbędne</button><button type="button" data-z="tak" class="tak">Akceptuję</button></div>';
    b.addEventListener('click', function (e) {
      var v = e.target.getAttribute && e.target.getAttribute('data-z');
      if (!v) { return; }
      zapisz(v);
      document.cookie = 'elfia_zgoda=' + v + ';path=/;max-age=31536000;SameSite=Lax;Secure';
      b.remove();
      if (v === 'tak') { wczytajId(zaladujPiksel); }
    });
    document.body.appendChild(b);
  }

  // Link „Ustawienia cookie” w stopce
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('[data-cookie-ustawienia]');
    if (!a) { return; }
    e.preventDefault();
    try { localStorage.removeItem(KLUCZ); } catch (x) {}
    document.cookie = 'elfia_zgoda=;path=/;max-age=0';
    if (!document.querySelector('.zgoda-baner')) { pokazBaner(); }
  });

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
