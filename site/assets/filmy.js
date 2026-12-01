// Karty z filmem poza hero: ładuj i odtwarzaj dopiero, gdy są widoczne.
(function(){
  var filmy=[].slice.call(document.querySelectorAll('video[data-film-auto]'));
  if(!filmy.length)return;
  var spokojnie=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
  function graj(v){if(spokojnie)return;var p=v.play();if(p&&p.catch)p.catch(function(){});}
  if(!('IntersectionObserver' in window)){filmy.forEach(function(v){v.preload='auto';graj(v);});return;}
  var io=new IntersectionObserver(function(w){w.forEach(function(e){
    var v=e.target;
    if(e.isIntersecting){if(v.preload==='none')v.preload='auto';graj(v);}else v.pause();
  });},{threshold:.35});
  // dopiero po wczytaniu strony: film nie konkuruje z obrazkiem i tekstem pierwszego ekranu
  function start(){setTimeout(function(){filmy.forEach(function(v){io.observe(v);});},800);}
  if(document.readyState==='complete')start();else window.addEventListener('load',start);
})();
