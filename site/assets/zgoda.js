// Zgoda na pliki cookie + piksel Meta, Google Analytics i Microsoft Clarity (ładowane wyłącznie po zgodzie)
(function () {
  'use strict';
  var KLUCZ = 'elfia-zgoda';
  var kolejka = [];
  var GA_ID = 'G-VGWSCZ7VMZ'; // identyfikator pomiaru Google Analytics (nie jest sekretem)
  var gaGotowe = false;
  var CLARITY_ID = 'zlvwaxbs2y'; // identyfikator projektu Microsoft Clarity (nie jest sekretem)
  var clarityGotowe = false;

  // Microsoft Clarity (nagrania wizyt i mapy kliknięć): ładuje się dopiero po zgodzie
  function clarityStart() {
    if (clarityGotowe || !CLARITY_ID) { return; }
    clarityGotowe = true;
    window.clarity = window.clarity || function () { (window.clarity.q = window.clarity.q || []).push(arguments); };
    var t = document.createElement('script');
    t.async = true; t.src = 'https://www.clarity.ms/tag/' + CLARITY_ID;
    document.head.appendChild(t);
    window.clarity('consent');
  }

  // Google Analytics: tag ładuje się dopiero po zgodzie, zdarzenia czekają w dataLayer
  function gtagStart() {
    if (gaGotowe || !GA_ID) { return; }
    gaGotowe = true;
    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };
    window.gtag('consent', 'default', { ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted', analytics_storage: 'granted' });
    window.gtag('js', new Date());
    window.gtag('config', GA_ID);
    var s = document.createElement('script');
    s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + GA_ID;
    document.head.appendChild(s);
  }

  // Zdarzenia Meta przekładamy na nazwy Google Analytics
  function gaZdarzenie(nazwa, dane, eventId) {
    var d = dane || {};
    var p = { currency: d.currency || 'PLN' };
    if (typeof d.value === 'number') { p.value = d.value; }
    var pozycja = { item_name: d.content_name || (d.content_category === 'placowka' ? 'Pakiet dla placówki' : 'Listy od elfa Psotka'), quantity: d.num_items || 1 };
    if (nazwa === 'Purchase') {
      p.transaction_id = eventId || '';
      pozycja.price = typeof d.value === 'number' ? d.value : undefined; pozycja.quantity = 1;
      p.items = [pozycja];
      window.gtag('event', 'purchase', p);
    } else if (nazwa === 'InitiateCheckout') {
      p.items = [pozycja];
      window.gtag('event', 'begin_checkout', p);
    } else if (nazwa === 'ViewContent') {
      window.gtag('event', 'view_item', { items: [pozycja] });
    }
  }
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
    gtagStart();
    if (window.gtag) { gaZdarzenie(nazwa, dane, eventId); }
    if (window.fbq) { window.fbq.apply(null, arg); } else { kolejka.push(arg); }
  };

  function start() {
    if (zgoda() === 'tak') { gtagStart(); clarityStart(); wczytajId(zaladujPiksel); return; }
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
    b.innerHTML = '<p><b>Ciasteczka, ale nie te z Fabryki Pierników.</b> Używamy plików cookie, żeby mierzyć ruch na stronie i skuteczność naszych reklam<span class="zgoda-kto"> (piksel Meta, Google Analytics i Microsoft Clarity)</span>. Szczegóły w <a href="/polityka-prywatnosci.html">polityce prywatności</a>.</p>'
      + '<div class="zgoda-przyciski"><button type="button" data-z="nie">Tylko niezbędne</button><button type="button" data-z="tak" class="tak">Akceptuję</button></div>';
    b.addEventListener('click', function (e) {
      var v = e.target.getAttribute && e.target.getAttribute('data-z');
      if (!v) { return; }
      zapisz(v);
      document.cookie = 'elfia_zgoda=' + v + ';path=/;max-age=31536000;SameSite=Lax;Secure';
      b.remove();
      if (v === 'tak') { gtagStart(); clarityStart(); wczytajId(zaladujPiksel); }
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
