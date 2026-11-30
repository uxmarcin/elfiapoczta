(function(){
  var filmy=[].slice.call(document.querySelectorAll('.film video'));
  if(!filmy.length)return;
  var spokojnie=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
  function graj(v){if(spokojnie&&v.muted)return;var p=v.play();if(p&&p.catch)p.catch(function(){});}
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(wpisy){wpisy.forEach(function(w){
      var v=w.target;
      if(w.isIntersecting&&w.intersectionRatio>=.6){if(v.preload==='none')v.preload='auto';graj(v);}
      else v.pause();
    });},{threshold:[0,.6]});
    filmy.forEach(function(v){io.observe(v);});
  }
  document.querySelectorAll('.film-dzwiek').forEach(function(b){
    b.addEventListener('click',function(){
      var v=b.parentNode.querySelector('video'),wlacz=v.muted;
      filmy.forEach(function(x){x.muted=true;});
      document.querySelectorAll('.film-dzwiek').forEach(function(x){x.setAttribute('aria-pressed','false');x.setAttribute('aria-label','Włącz dźwięk');});
      if(wlacz){v.muted=false;if(v.ended||v.paused){v.currentTime=0;}graj(v);b.setAttribute('aria-pressed','true');b.setAttribute('aria-label','Wycisz');}
    });
  });
  filmy.forEach(function(v){v.addEventListener('click',function(){v.paused?graj(v):v.pause();});});
})();
