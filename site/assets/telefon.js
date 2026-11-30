// Pola „z czego dumne”: rosną razem z tekstem, żeby nic się nie ucinało
(function () {
  function dopasuj(t) {
    if (!t || t.tagName !== 'TEXTAREA' || !t.closest('.zdanie')) { return; }
    t.style.height = 'auto';
    t.style.height = t.scrollHeight + 'px';
  }
  document.addEventListener('input', function (e) { dopasuj(e.target); });
  document.addEventListener('toggle', function (e) {
    if (e.target && e.target.querySelectorAll) { e.target.querySelectorAll('.zdanie textarea').forEach(dopasuj); }
  }, true);
})();
