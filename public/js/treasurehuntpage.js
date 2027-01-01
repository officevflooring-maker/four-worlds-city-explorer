// The treasure hunt on screen (build/treasurehunt.php): the product page /treasure-hunt/, where every clue changes while a visitor types
// a hiding place, and the buyer's page (/treasure-hunt/maker/, shown at /dl/TOKEN/), where maker.js adds the PDF.
// The names, the places and the pages stay in this browser: nothing here is ever sent anywhere.
(function () {
  'use strict';
  var root = document.querySelector('[data-treasure]');
  if (!root || root.matches('.kit-maker:not(.is-open)')) return;   // the buyer's page opened without a buyer's link
  var making = root.dataset.treasure === 'make';
  if (!window.TreasureHunt || !window.FoundersKit || !window.fetch || !window.FontFace || !window.Proxy || !root.replaceWith) {
    if (making) root.querySelector('[data-say]').textContent = 'This browser is too old for the kit. Please open this page on a computer or tablet with a newer one.';
    return;
  }
  var $ = function (s, el) { return (el || document).querySelector(s); }, all = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); };
  var store = {
    get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };
  var DATA = JSON.parse($('#th-data').textContent), SAMPLE = DATA.sample, KEY = 'atlas.treasure', say = $('[data-say]', root), stops = all('.th-stops > li', root), saved = store.get(KEY, null);
  var kit = null, hunt = null, kitIn = null, turn = 0, now = { set: null, good: false }, sayFirst = say.textContent;
  var field = function (li) { return $('.th-place input', li); }, one = function (n) { return $('[name=' + n + ']', root); }, pick = function (n) { var r = $('[name=' + n + ']:checked', root); return r ? r.value : ''; };

  var load = function () {
    var json = function (src) { return fetch(src).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }); };
    kitIn = kitIn || Promise.all([json(root.dataset.src), json(root.dataset.more)]).then(function (d) { kit = window.FoundersKit(d[0]); hunt = window.TreasureHunt(kit, d[1]); return hunt; });
    kitIn.catch(function () { kitIn = null; });
    return kitIn;
  };

  // ---------- What is typed ----------
  var american = function () { return /^en-(US|CA)|^es-(MX|US)|^fr-CA/i.test(navigator.language || 'en-US'); };
  var about = function () {
    return { name: one('name').value.trim(), age: +one('age').value || 0, short: pick('short') === '1', help: pick('help') === '1', paper: pick('paper') || (american() ? 'Letter' : 'A4'), guests: one('guests') ? one('guests').value.split(/[,;\n]+/) : (one('name').value.trim() === SAMPLE.name ? SAMPLE.guests : [one('name').value.trim()]) };
  };
  var keep = function () {
    var a = about(), p = {};
    stops.forEach(function (li) { p[li.dataset.world] = field(li).value.trim(); });
    store.set(KEY, { name: a.name, age: one('age').value, short: a.short, help: a.help, paper: pick('paper'), guests: one('guests') ? one('guests').value : (saved || {}).guests, places: p });
  };
  // Looks at every place: the words that go into the codes, or what is wrong with them. An empty or wrong one shows the example's place.
  var look = function () {
    var short = pick('short') === '1', used = {}, places = [], good = true, n = 0;
    $('.th-stops', root).classList.toggle('is-short', short);
    stops.forEach(function (li) {
      var w = li.dataset.world, out = short && (w === 'roman' || w === 'future'), input = field(li), c, bad;
      li.hidden = out;
      if (out) return;
      n++;
      $('.th-n', li).textContent = n;
      c = hunt.check(input.value); bad = c.bad;
      if (!bad && c.n && used[c.text]) bad = 'This place is taken by clue ' + used[c.text] + '.';
      if (c.n && !bad) used[c.text] = n;
      $('.th-bad', li).textContent = bad; li.classList.toggle('is-bad', !!bad);
      input.setAttribute('aria-invalid', String(!!bad));
      if (bad || !c.n) good = false;
      places.push(bad || !c.n ? SAMPLE.places[w] : input.value.trim());
    });
    return { places: places, good: good, empty: !stops.some(function (li) { return field(li).value.trim(); }) };
  };

  // ---------- The pages ----------
  var later = function () { return new Promise(function (ok) { setTimeout(ok, 0); }); };
  var part = function (id) { return now.set && now.set.parts.filter(function (p) { return p.id === id; })[0]; };
  var paint = function (t) {
    var chain = Promise.resolve();
    all('[data-page]', root).forEach(function (at) {
      var p = part(at.dataset.page), page = p && p.pages[0];
      if (!page) return;
      chain = chain.then(later).then(function () {
        if (t !== turn) return;
        var s = getComputedStyle(at), w = at.clientWidth - parseFloat(s.paddingLeft) * 2, h = at.clientHeight - parseFloat(s.paddingTop) * 2, shown = Math.max(120, Math.min(w, h * page.w / page.h)), cv = kit.preview(page, Math.round(Math.min(900, shown * Math.min(2, window.devicePixelRatio || 1)))), was = $('img,canvas', at);
        cv.setAttribute('role', 'img'); cv.setAttribute('aria-label', at.dataset.alt || 'A page');
        if (was) was.replaceWith(cv); else at.append(cv);
      });
    });
    return chain;
  };
  var refresh = function () {
    var t = ++turn;
    root.classList.add('is-busy');
    return load().then(function () {
      var l = look(), a = about();
      if (t !== turn) return null;
      now.good = l.good; now.about = Object.assign({}, a, { places: l.places });
      say.textContent = making ? (l.empty ? 'Type the hiding places under the clues, or let the kit pick them. The pages below are an example.' : l.good ? '' : 'Every clue needs a place of its own.') : sayFirst;
      return hunt.open(now.about);
    }).then(function (set) {
      if (!set || t !== turn) return null;
      now.set = set;
      document.dispatchEvent(new CustomEvent('hunt:set', { detail: set }));
      return paint(t);
    }).then(function () { if (t === turn) root.classList.remove('is-busy'); }).catch(function (e) {
      if (t !== turn) return;
      if (window.console) console.error(e);
      root.classList.remove('is-busy');
      say.textContent = 'The pages could not be painted. Please check your connection and try again.';
    });
  };

  // ---------- A closer look: one part, page by page ----------
  var dlg = $('.kit-view'), at = { id: '', n: 0 };
  var showPage = function () {
    var p = part(at.id), box = $('.kit-view-page', dlg), page = p && p.pages[at.n];
    if (!page) return;
    var cv = kit.preview(page, Math.round(Math.min(1500, Math.min(1100, box.clientWidth) * Math.min(2, window.devicePixelRatio || 1))));
    // Before buying, a page seen this large says that it is a preview. The first clue is free, so it doesn't.
    if (!making && at.id !== 'egypt') { var c = cv.getContext('2d'), w = cv.width, h = cv.height; c.setTransform(1, 0, 0, 1, 0, 0); c.translate(w / 2, h / 2); c.rotate(-.5); c.font = '700 ' + Math.round(w / 13) + 'px "Kit montserrat"'; c.textAlign = 'center'; c.fillStyle = 'rgba(29,36,51,.13)'; [-.42, 0, .42].forEach(function (d) { c.fillText('Preview', 0, d * h); }); }
    cv.style.aspectRatio = page.w + ' / ' + page.h;
    box.textContent = ''; box.append(cv); box.scrollTop = 0;
    $('.kit-view-name', dlg).textContent = p.name;
    $('.kit-view-n', dlg).textContent = p.pages.length > 1 ? 'Page ' + (at.n + 1) + ' of ' + p.pages.length : '';
    all('[data-step]', dlg).forEach(function (b) { b.hidden = p.pages.length < 2; b.disabled = at.n + +b.dataset.step < 0 || at.n + +b.dataset.step >= p.pages.length; });
  };
  if (dlg && dlg.showModal) {
    all('.kit-look', root).forEach(function (b) {
      b.disabled = false;
      b.addEventListener('click', function () {
        at = { id: b.closest('[data-part]').dataset.part, n: 0 };
        dlg.showModal();
        $('.kit-view-page', dlg).textContent = 'Painting the page…';
        (now.set ? Promise.resolve() : refresh()).then(showPage);
      });
    });
    all('[data-step]', dlg).forEach(function (b) { b.addEventListener('click', function () { at.n += +b.dataset.step; showPage(); }); });
    $('.kit-view-x', dlg).addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    dlg.addEventListener('keydown', function (e) { var b = e.key === 'ArrowRight' ? $('[data-step="1"]', dlg) : e.key === 'ArrowLeft' ? $('[data-step="-1"]', dlg) : null; if (b && !b.hidden && !b.disabled) b.click(); });
  }

  // ---------- The first clue, free ----------
  var free = $('.th-free', root);
  if (free) {
    free.hidden = false;
    free.addEventListener('click', function () {
      var words = free.innerHTML;
      free.disabled = true; free.textContent = 'Painting…';
      (now.set ? Promise.resolve() : refresh()).then(function () {
        var page = part('egypt').pages[0], cv = kit.preview(page, 1800), box = $('.th-print'), img = new Image();
        if (!box) { box = document.createElement('div'); box.className = 'th-print'; document.body.append(box); }
        box.textContent = ''; box.append(img);
        return new Promise(function (ok) { img.onload = ok; img.onerror = ok; img.alt = ''; img.src = cv.toDataURL('image/jpeg', .92); });
      }).then(function () {
        document.body.classList.add('th-printing');
        window.addEventListener('afterprint', function () { document.body.classList.remove('th-printing'); }, { once: true });
        window.print();
      }).catch(function (e) { if (window.console) console.error(e); }).then(function () { free.disabled = false; free.innerHTML = words; });
    });
  }

  // ---------- Start ----------
  var mix = function (a) { a = a.slice(); for (var k = a.length - 1; k > 0; k--) { var j = Math.floor(Math.random() * (k + 1)), x = a[k]; a[k] = a[j]; a[j] = x; } return a; };
  $('.th-set', root).hidden = false;
  all('.th-place', root).forEach(function (x) { x.hidden = false; });
  if (saved && saved.places) {
    one('name').value = saved.name || ''; one('age').value = saved.age || '';
    stops.forEach(function (li) { if (saved.places[li.dataset.world] || making) field(li).value = saved.places[li.dataset.world] || ''; });
    ['short', 'help'].forEach(function (n) { all('[name=' + n + ']', root).forEach(function (r) { r.checked = r.value === (saved[n] ? '1' : '0'); }); });
    if (one('guests')) one('guests').value = saved.guests || '';
  }
  all('[name=paper]', root).forEach(function (r) { r.checked = r.value === ((saved || {}).paper || (american() ? 'Letter' : 'A4')); });
  var wait = 0, changed = function (ms) { clearTimeout(wait); wait = setTimeout(function () { keep(); refresh(); }, ms); };
  root.addEventListener('input', function (e) { if (e.target.matches('.th-set input:not([type=radio]), .th-place input')) changed(350); });
  root.addEventListener('change', function (e) { if (e.target.matches('.th-set input[type=radio]')) changed(0); });
  all('[data-pick]', root).forEach(function (b) {
    b.addEventListener('click', function () {
      var list = mix(DATA.places[b.dataset.pick]);
      stops.forEach(function (li, n) { field(li).value = list[n]; });
      changed(0);
    });
  });
  // The example's pictures are on the product page already; the pages are painted as soon as there is something else to show.
  var start = function () { if (making || (saved && saved.places)) refresh(); else if (window.requestIdleCallback) requestIdleCallback(function () { load().catch(function () {}); }); };
  if (document.readyState === 'complete') start(); else window.addEventListener('load', start);
  window.AtlasHunt = { load: load, now: function () { return now; }, kit: function () { return kit; }, hunt: function () { return hunt; }, look: function () { return at; }, refresh: refresh };
  document.dispatchEvent(new CustomEvent('hunt:ready'));
})();
