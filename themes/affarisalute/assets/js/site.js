/* Affari e Salute — small progressive enhancements. Everything works without JS. */
(function () {
  'use strict';
  var d = document;

  /* Menu (phones) and search toggles. */
  d.querySelectorAll('[data-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = d.getElementById(btn.getAttribute('aria-controls'));
      var open = btn.getAttribute('aria-expanded') !== 'true';
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (btn.getAttribute('data-toggle') === 'menu') {
        var h = d.querySelector('.site-header');
        if (h) { d.documentElement.style.setProperty('--hh', Math.round(h.getBoundingClientRect().bottom) + 'px'); }
        d.body.classList.toggle('menu-open', open);
      } else if (target) {
        target.hidden = !open;
        if (open) { var i = target.querySelector('input[type=search]'); if (i) { i.focus(); } }
      }
    });
  });
  // Sub-menus on touch / small screens: a button next to each parent item.
  d.querySelectorAll('.mainnav .menu-item-has-children').forEach(function (li) {
    var b = d.createElement('button');
    b.type = 'button'; b.className = 'subtoggle'; b.setAttribute('aria-expanded', 'false');
    b.setAttribute('aria-label', 'Apri ' + (li.firstElementChild ? li.firstElementChild.textContent : 'sottomenu'));
    b.innerHTML = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    b.addEventListener('click', function () {
      var o = b.getAttribute('aria-expanded') !== 'true';
      b.setAttribute('aria-expanded', o ? 'true' : 'false');
      li.classList.toggle('open', o);
    });
    li.insertBefore(b, li.querySelector('.sub-menu'));
  });
  d.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && d.body.classList.contains('menu-open')) {
      var b = d.querySelector('[data-toggle=menu]'); if (b) { b.click(); b.focus(); }
    }
  });

  /* Relative times: "2 ore fa", "Ieri" (cached pages keep the absolute date in the HTML). */
  var now = Date.now();
  d.querySelectorAll('time[data-rel]').forEach(function (t) {
    var ts = Date.parse(t.getAttribute('datetime'));
    if (isNaN(ts)) { return; }
    var m = Math.round((now - ts) / 60000);
    var out = '';
    if (m < 0) { return; }
    if (m < 60) { out = m <= 1 ? 'Adesso' : m + ' min fa'; }
    else if (m < 60 * 24) { var h = Math.round(m / 60); out = h === 1 ? '1 ora fa' : h + ' ore fa'; }
    else if (m < 60 * 48) { out = 'Ieri'; }
    if (out) { t.title = t.textContent; t.textContent = out; }
  });

  /* Home tabs. */
  d.querySelectorAll('.tabs[role=tablist]').forEach(function (list) {
    var tabs = list.querySelectorAll('[role=tab]');
    function select(tab) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
        var p = d.getElementById(t.getAttribute('aria-controls'));
        if (p) { p.hidden = !on; }
      });
    }
    tabs.forEach(function (t, i) {
      t.tabIndex = t.getAttribute('aria-selected') === 'true' ? 0 : -1;
      t.addEventListener('click', function () { select(t); });
      t.addEventListener('keydown', function (e) {
        var k = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (k) { var n = tabs[(i + k + tabs.length) % tabs.length]; select(n); n.focus(); }
      });
    });
  });

  /* Carousels ("Più letti"): native scroller + arrows. */
  d.querySelectorAll('[data-carousel]').forEach(function (c) {
    var track = c.querySelector('.track');
    var prev = c.querySelector('.prev'), next = c.querySelector('.next');
    function step() { var s = track.querySelector('.slide'); return s ? s.getBoundingClientRect().width + 14 : track.clientWidth; }
    function sync() {
      prev.hidden = track.scrollLeft < 8;
      next.hidden = track.scrollLeft + track.clientWidth >= track.scrollWidth - 8;
    }
    prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: 'smooth' }); });
    next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: 'smooth' }); });
    track.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { e.preventDefault(); next.click(); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); prev.click(); }
    });
    track.addEventListener('scroll', sync, { passive: true });
    sync();
  });

  /* Newsletter result (?iscrizione=ok|gia|errore|limite after the redirect). */
  var st = new URLSearchParams(location.search).get('iscrizione');
  if (st) {
    var msg = {
      ok: 'Grazie! Ti abbiamo iscritto alla lettera della direttrice.',
      gia: 'Questo indirizzo è già iscritto.',
      limite: 'Troppi tentativi. Riprova tra un’ora.',
      errore: 'Controlla l’indirizzo email e il consenso, poi riprova.'
    }[st];
    var form = d.querySelector('#iscrizione form[data-nl]') || d.querySelector('form[data-nl]');
    if (msg && form) {
      var p = form.querySelector('.nlmsg');
      p.textContent = msg; p.hidden = false; p.className = 'nlmsg ' + (st === 'ok' ? 'good' : 'bad');
    }
  }

  /* "Più letti" counter: one anonymous hit per article view (no cookie, no personal data). */
  if (window.AST && AST.letto && !navigator.webdriver) {
    try {
      if (navigator.sendBeacon) { navigator.sendBeacon(AST.letto); }
      else { fetch(AST.letto, { method: 'POST', keepalive: true }); }
    } catch (e) { /* ignore */ }
  }
})();
