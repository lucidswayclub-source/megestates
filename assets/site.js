// MegEstates public site behaviour. Plain ES2017, no modules or libraries, so it
// runs on older iPhones and Android phones too. Every feature is optional: the
// site works without this file.
(function () {
  'use strict';
  var $ = function (s, el) { return (el || document).querySelector(s); };
  var $$ = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); };
  var T = window.MEG_TRACK || {};

  function track(event, params) {
    try {
      if (T.pixel && window.fbq) window.fbq('track', event, params || {});
      if (T.gtag && window.gtag) window.gtag('event', event === 'Contact' ? 'contact' : event, params || {});
    } catch (e) { /* tracking must never break the page */ }
  }

  // ---------- Menu ----------
  var toggle = $('.menu-toggle');
  if (toggle) {
    toggle.addEventListener('click', function () {
      var open = document.body.classList.toggle('nav-open');
      toggle.setAttribute('aria-expanded', String(open));
    });
  }

  // ---------- Ad attribution: remember where the visitor came from ----------
  // First touch is kept for 30 days so a lead that comes back later is still credited
  var KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'];
  var params = new URLSearchParams(window.location.search);
  var stored = {};
  try { stored = JSON.parse(localStorage.getItem('meg_attr') || '{}'); } catch (e) { stored = {}; }
  var fresh = KEYS.some(function (k) { return params.get(k); });
  if (fresh || !stored.t || Date.now() - stored.t > 30 * 864e5) {
    stored = { t: Date.now(), referrer: document.referrer && document.referrer.indexOf(location.host) === -1 ? document.referrer : '' };
    KEYS.forEach(function (k) { if (params.get(k)) stored[k] = params.get(k).slice(0, 200); });
    try { localStorage.setItem('meg_attr', JSON.stringify(stored)); } catch (e) { /* private mode */ }
  }
  $$('form[data-leadform]').forEach(function (form) {
    KEYS.concat(['referrer']).forEach(function (k) {
      var input = form.elements[k];
      if (input && !input.value && stored[k]) input.value = stored[k];
    });
    form.addEventListener('submit', function () {
      form.classList.add('is-sending');
      var btn = $('button[type="submit"]', form);
      if (btn) btn.textContent = 'Sending…';
    });
    // Picking a country other than India ticks "I live outside India"
    var cc = $('[data-cc]', form);
    var nri = form.elements.is_nri;
    if (cc && nri) cc.addEventListener('change', function () { if (cc.value !== '+91') nri.checked = true; });
  });

  // ---------- Enquire buttons scroll to the form, or go to the contact page ----------
  document.addEventListener('click', function (e) {
    var link = e.target.closest ? e.target.closest('[data-enquire], [data-interest]') : null;
    if (link) {
      var target = $('#enquire');
      if (!target) { window.location.href = (window.MEG_BASE || '') + '/contact'; e.preventDefault(); return; }
      e.preventDefault();
      if (link.getAttribute('data-interest')) {
        var radio = $('input[name="interest"][value="' + link.getAttribute('data-interest') + '"]', target);
        if (radio) radio.checked = true;
      }
      document.body.classList.remove('nav-open');
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      var name = $('input[name="name"]', target);
      if (name) setTimeout(function () { name.focus({ preventScroll: true }); }, 450);
      return;
    }
    var contact = e.target.closest ? e.target.closest('[data-track]') : null;
    if (contact) track('Contact', { method: contact.getAttribute('data-track') });
  });

  // ---------- Gallery lightbox ----------
  var box = $('[data-lightbox]');
  if (box) {
    var photos = [];
    try { photos = JSON.parse($('script', box).textContent); } catch (e) { photos = []; }
    var img = $('img', box);
    var cap = $('figcaption', box);
    var index = 0;
    var show = function (i) {
      index = (i + photos.length) % photos.length;
      img.src = photos[index].src;
      img.alt = photos[index].caption || '';
      cap.textContent = (photos[index].caption ? photos[index].caption + ' · ' : '') + (index + 1) + ' / ' + photos.length;
    };
    var open = function (i) {
      show(i);
      if (box.showModal) box.showModal(); else box.setAttribute('open', '');
      document.body.style.overflow = 'hidden';
    };
    var close = function () {
      if (box.close) box.close(); else box.removeAttribute('open');
      document.body.style.overflow = '';
    };
    $$('.g-open, .g-all').forEach(function (b) { b.addEventListener('click', function () { open(+b.getAttribute('data-index') || 0); }); });
    $('.lb-close', box).addEventListener('click', close);
    $('.lb-prev', box).addEventListener('click', function () { show(index - 1); });
    $('.lb-next', box).addEventListener('click', function () { show(index + 1); });
    box.addEventListener('close', function () { document.body.style.overflow = ''; });
    box.addEventListener('click', function (e) { if (e.target === box) close(); });
    document.addEventListener('keydown', function (e) {
      if (!box.hasAttribute('open')) return;
      if (e.key === 'ArrowRight') show(index + 1);
      if (e.key === 'ArrowLeft') show(index - 1);
      if (e.key === 'Escape') close();
    });
    // Swipe between photos
    var x0 = null;
    box.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    box.addEventListener('touchend', function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 40) show(index + (dx < 0 ? 1 : -1));
      x0 = null;
    });
  }

  // ---------- Maps load only when asked, to save data on phones ----------
  $$('[data-map]').forEach(function (el) {
    $('button', el).addEventListener('click', function () {
      el.innerHTML = '<iframe title="Map" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="' + el.getAttribute('data-map') + '"></iframe>';
    });
  });

  // ---------- Reveal on scroll ----------
  var reveals = $$('[data-reveal]');
  if ('IntersectionObserver' in window) {
    var seen = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        en.target.classList.add('is-in');
        seen.unobserve(en.target);
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    reveals.forEach(function (el) {
      // Cards in the same row arrive one after another
      var siblings = Array.prototype.filter.call(el.parentNode.children, function (c) { return c.hasAttribute('data-reveal'); });
      el.style.setProperty('--d', (Math.min(siblings.indexOf(el), 5) * 0.08) + 's');
      seen.observe(el);
    });
  } else {
    reveals.forEach(function (el) { el.classList.add('is-in'); });
  }

  // ---------- Conversion on the thank-you page ----------
  var conv = window.MEG_CONVERSION;
  if (conv) {
    try {
      if (T.pixel && window.fbq) window.fbq('track', 'Lead', { content_name: conv.property || 'General enquiry' }, { eventID: 'lead-' + conv.id });
      if (T.gtag && window.gtag) {
        window.gtag('event', 'generate_lead', { property: conv.property || 'General', interest: conv.interest });
        if (T.adsConversion) window.gtag('event', 'conversion', { send_to: T.adsConversion, transaction_id: 'lead-' + conv.id });
      }
    } catch (e) { /* ignore */ }
  }
})();
