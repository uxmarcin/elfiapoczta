(function(){
  var filmy=[].slice.call(document.querySelectorAll('.film video'));
  var btn=document.querySelector('.film-dzwiek'), rzad=document.querySelector('.filmy');
  if(!filmy.length)return;
  var dzwiek=false, aktywny=null, widoczne=new Set();
  var spokojnie=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
  function graj(v){if(spokojnie&&!dzwiek)return;var p=v.play();if(p&&p.catch)p.catch(function(){});}
  // aktywny = widoczny film najbliżej środka ekranu; tylko on ma dźwięk
  function wybierz(){
    var srodek=innerWidth/2,best=null,d=1e9;
    widoczne.forEach(function(v){var r=v.getBoundingClientRect(),x=Math.abs(r.left+r.width/2-srodek);if(x<d){d=x;best=v;}});
    ustaw(best);
  }
  function ustaw(v){
    aktywny=v;
    filmy.forEach(function(x){x.muted=!(dzwiek&&x===v);});
  }
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(wpisy){wpisy.forEach(function(w){
      var v=w.target;
      if(w.isIntersecting&&w.intersectionRatio>=.6){widoczne.add(v);if(v.preload==='none')v.preload='auto';graj(v);}
      else{widoczne.delete(v);v.pause();}
    });wybierz();},{threshold:[0,.6]});
    filmy.forEach(function(v){io.observe(v);});
  } else filmy.forEach(function(v){widoczne.add(v);});
  if(rzad){var t;rzad.addEventListener('scroll',function(){clearTimeout(t);t=setTimeout(wybierz,120);},{passive:true});}
  if(btn)btn.addEventListener('click',function(){
    dzwiek=!dzwiek;
    btn.setAttribute('aria-pressed',dzwiek?'true':'false');
    btn.querySelector('span').textContent=dzwiek?'Wycisz':'Włącz dźwięk';
    if(!aktywny)wybierz();
    ustaw(aktywny||filmy[0]);
    if(dzwiek&&aktywny){graj(aktywny);}
  });
  filmy.forEach(function(v){v.addEventListener('click',function(){
    if(v!==aktywny){ustaw(v);graj(v);} else if(v.paused)graj(v); else v.pause();
  });});
})();
