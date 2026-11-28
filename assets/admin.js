// Admin conveniences: phone menu, delete confirmations, copy ad links.
(function () {
  'use strict';
  var menu = document.querySelector('.a-menu');
  var nav = document.getElementById('a-nav');
  if (menu && nav) {
    menu.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      menu.setAttribute('aria-expanded', String(open));
    });
  }
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
    });
  });
  document.querySelectorAll('.a-copy').forEach(function (input) {
    input.addEventListener('focus', function () { input.select(); });
    input.addEventListener('click', function () {
      if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(function () {
        input.classList.add('is-copied');
        var old = input.value;
        input.value = 'Copied';
        setTimeout(function () { input.value = old; input.classList.remove('is-copied'); }, 900);
      });
    });
  });
})();
