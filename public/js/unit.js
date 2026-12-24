// A unit study's page (build/unitpages.php): "Print the whole unit" prints this page's own sheets and the week's printables with
// their answer keys, one page each, in one go. A printable is fetched from its own page on this site the first time it is
// needed. Without this script the ticks are hidden (unit.css) and the browser's own print prints this page's three sheets.
// The ticks of the days: homeschool.js.
(function () {
  'use strict';
  var pack = document.querySelector('.up-pack');
  if (!pack) return;
  var list = function (s, r) { return Array.prototype.slice.call(r.querySelectorAll(s)); };
  var go = pack.querySelector('.pk-go'), keyBox = pack.querySelector('.pk-key'), keys = keyBox.querySelector('input'), tip = pack.querySelector('.pk-tip');
  var picks = list('.pk input', pack), tipText = tip.textContent;
  var shelf = document.createElement('div');   // the fetched printables: seen on paper only (unit.css)
  shelf.className = 'pk-shelf';
  document.querySelector('.up-page').appendChild(shelf);

  // ---------- How many pages ----------
  var count = function () {
    var n = 0;
    picks.forEach(function (p) { if (p.checked) n += p.hasAttribute('data-key') && keys.checked ? 2 : 1; });
    go.disabled = !n;
    go.textContent = n ? 'Print ' + n + (n === 1 ? ' page' : ' pages') : 'Pick a page';
    keyBox.hidden = !picks.some(function (p) { return p.checked && p.hasAttribute('data-key'); });
  };
  pack.addEventListener('change', count);
  go.hidden = false;
  count();

  // ---------- A printable: its sheet and its answer key, from its own page ----------
  var got = {};
  var loaded = function (el, on) {   // a style sheet or a picture that is there, or that never will be
    return new Promise(function (ok) { el.addEventListener(on, ok); el.addEventListener('error', ok); });
  };
  var get = function (p) {
    var slug = p.getAttribute('data-sheet');
    if (got[slug]) return got[slug];
    var style = Promise.all((p.getAttribute('data-css') || '').split(' ').filter(function (css) { return css && !document.querySelector('link[href^="' + css + '"]'); }).map(function (css) {
      var link = document.createElement('link');
      link.rel = 'stylesheet';
      link.href = css;
      var ready = loaded(link, 'load');
      document.head.appendChild(link);
      return ready;
    }));
    got[slug] = fetch('/teachers/worksheets/' + slug + '/').then(function (r) {
      if (!r.ok) throw new Error(r.status);
      return r.text();
    }).then(function (html) {
      var page = new DOMParser().parseFromString(html, 'text/html');
      var sheets = list('.sheet-wrap > .sheet, .sheet-key', page).map(function (s) { return document.importNode(s, true); });
      if (!sheets.length) throw new Error('no sheet');
      return style.then(function () { return sheets; });
    });
    got[slug].catch(function () { delete got[slug]; });   // the next press tries again
    return got[slug];
  };
  var wanted = function () { return picks.filter(function (p) { return p.checked && p.hasAttribute('data-sheet'); }); };
  // they are on their way as soon as somebody comes near the button
  ['pointerenter', 'focusin', 'touchstart'].forEach(function (on) {
    pack.addEventListener(on, function () { wanted().forEach(function (p) { get(p).catch(function () {}); }); }, { once: true, passive: true });
  });

  // ---------- Print ----------
  var body = document.body, own = ['plan', 'try', 'mine'];
  var done = function () {
    body.classList.remove('worksheet', 'print-pack', 'no-plan', 'no-try', 'no-mine');
    shelf.textContent = '';
  };
  window.addEventListener('afterprint', done);
  go.addEventListener('click', function () {
    if (go.getAttribute('aria-busy')) return;
    go.setAttribute('aria-busy', 'true');
    tip.textContent = 'Getting your pages ready\u2026';
    Promise.all(wanted().map(get)).then(function (all) {
      shelf.textContent = '';
      all.forEach(function (sheets) {
        sheets.forEach(function (s) { if (keys.checked || !s.classList.contains('sheet-key')) shelf.appendChild(s.cloneNode(true)); });
      });
      // every picture first, or it is missing on paper
      var wait = list('.up-week img, .up-try img, .pk-shelf img', document).filter(function (i) { return !i.complete; }).map(function (i) {
        var p = loaded(i, 'load');
        i.loading = 'eager';
        return p;
      });
      return Promise.race([Promise.all(wait), new Promise(function (ok) { setTimeout(ok, 6000); })]);
    }).then(function () {
      own.forEach(function (o) { body.classList.toggle('no-' + o, !pack.querySelector('[data-own="' + o + '"]').checked); });
      body.classList.add('worksheet', 'print-pack');
      tip.textContent = tipText;
      window.print();
    }).catch(function () {
      tip.textContent = 'A page did not load. Check the connection and press the button again.';
    }).then(function () { setTimeout(function () { go.removeAttribute('aria-busy'); }, 600); });   // a double click prints once
  });
})();
