// City Detective's product page (/city-detective/), where a visitor sees a case in a city of their own, and the buyer's page
// (/city-detective/maker/, shown at /dl/TOKEN/), where maker.js adds the PDF (build/citydetective.php). The cases are made by
// citydetective.js. The cities, the names and the pages stay in this browser. The answer is never shown before it is printed,
// so the person who prints can play, too.
(function () {
  'use strict';
  var root = document.querySelector('[data-detective="try"],[data-detective="make"]');
  if (!root || root.matches('.kit-maker:not(.is-open)')) return;   // the buyer's page opened without a buyer's link
  var $ = function (s, el) { return (el || document).querySelector(s); }, all = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); }, making = root.dataset.detective === 'make', say = $('[data-say]', root);
  if (!window.CityDetective || !window.FoundersKit || !window.fetch || !window.FontFace || !window.Proxy) { if (making) say.textContent = 'This browser is too old for the kit. Please open this page on a computer or tablet with a newer one.'; return; }
  var D = window.CityDetective, make = function (tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; };
  var saved = (function () { try { return JSON.parse(localStorage.getItem('atlas.detective')) || {}; } catch (e) { return {}; } })(), save = function () { try { localStorage.setItem('atlas.detective', JSON.stringify(saved)); } catch (e) {} };
  var chips = $('.kit-cities', root), nameEl = $('[name=city]', root), peopleEl = $('[name=people]', root), numberEl = $('[name=number]', root), now = { code: '', set: null }, turn = 0, kit = null, det = null, got = null, at = { id: '', n: 0 };

  var load = function () {
    got = got || Promise.all([root.dataset.src, root.dataset.cases].map(function (u) { return fetch(u).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }); })).then(function (x) { kit = window.FoundersKit(x[0]); det = D(kit, x[1]); });
    got.catch(function () { got = null; });
    return got;
  };
  var radio = function (n, d) { var r = $('[name=' + n + ']:checked', root); return r ? r.value : d; };
  var number = function () { return numberEl ? Math.max(1, Math.min(999, Math.round(+numberEl.value) || 1)) : 1; };
  var about = function () { return { name: nameEl.value.trim(), people: peopleEl.value, level: radio('level', 'easy'), number: number(), paper: radio('paper', 'Letter') }; };
  var later = function () { return new Promise(function (ok) { setTimeout(ok, 0); }); };

  // ---------- The visitor's own cities, before the samples ----------
  var press = function (b) { all('.kit-city', root).forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); }); };
  var chip = function (code, first) {
    var li = make('li'), b = make('button', 'kit-city'), pic = make('canvas');
    b.type = 'button'; b.dataset.code = code; b.dataset.own = 1; b.setAttribute('aria-pressed', 'false'); pic.width = 240; pic.height = 140;
    b.append(pic, make('span', '', D.calledIn(code) || 'My City'), make('small', '', 'Your city')); li.append(b);
    if (first) chips.prepend(li); else chips.insertBefore(li, $('.kit-sample', chips));
    load().then(function () { var x = kit.read(code); return x && kit.art.paint(x.state, 480, 0, false, true); }).then(function (cv) { if (!cv) return; var c = pic.getContext('2d'), k = Math.min(240 / cv.width, 140 / cv.height); c.imageSmoothingQuality = 'high'; c.drawImage(cv, (240 - cv.width * k) / 2, (140 - cv.height * k) / 2, cv.width * k, cv.height * k); }).catch(function () {});
    return b;
  };

  // ---------- The pages ----------
  var paint = function (set, t) {
    return set.parts.reduce(function (chain, part) {
      var box = $('[data-page="' + part.id + '"]', root), page = part.pages[0];
      return !box ? chain : chain.then(later).then(function () {
        if (t !== turn) return;
        var w = Math.min(box.clientWidth || 260, (box.clientHeight || 300) * page.w / page.h), cv = kit.preview(page, Math.round(Math.min(900, w * Math.min(2, window.devicePixelRatio || 1)))), was = $('img,canvas', box);
        cv.setAttribute('role', 'img'); cv.setAttribute('aria-label', part.name + ' of ' + set.title);
        if (was) was.replaceWith(cv); else box.append(cv);
      });
    }, Promise.resolve());
  };
  // Which cases of this city were made before.
  var keyOf = function () { return D.hash(now.code.replace(/&name=.*$/, '')).toString(36) + '-' + radio('level', 'easy'); };
  var made = function () {
    var box = $('.dt-made', root), list = (saved.made || {})[keyOf()] || [];
    if (box) box.textContent = list.length ? 'Made before in this city, at this level: ' + (list.length > 1 ? 'cases ' : 'case ') + kit.tools.list(list.slice().sort(function (a, b) { return a - b; })) + '.' : '';
  };
  var refresh = function () {
    var t = ++turn;
    root.classList.add('is-busy');
    return load().then(function () { return det.open(now.code, Object.assign({ sealed: true }, about())); }).then(function (set) {
      if (t !== turn) return null;
      now.set = set; now.bad = '';
      say.textContent = set.title + ' in ' + set.city.name + (making ? '. ' : ', at ' + { easy: 'Level 1', middle: 'Level 2', hard: 'Level 3' }[set.puzzle.level] + '. ') + 'The answer stays hidden here, so you can play, too.';
      made();
      document.dispatchEvent(new CustomEvent('case:set', { detail: set }));
      return paint(set, t);
    }).then(function () { if (t === turn) root.classList.remove('is-busy'); }).catch(function (e) {
      if (t !== turn) return;
      var m = e && e.message;
      root.classList.remove('is-busy'); now.set = null;
      now.bad = m === 'few' ? 'A case needs at least six places with different names. This city has ' + (e.have || 'none') + '. Add a few buildings in City Builder, or choose another city.'
        : m === 'none' ? 'This city has too few places for that level. Choose another level, or add a few buildings in City Builder.'
        : m === 'empty' ? 'Nothing stands in this city yet. Add some buildings in City Builder, or choose another city.'
        : m === 'heaven' ? 'Nothing gets lost in the Heavenly City, so it has no cases. Choose another city.'
        : 'The pages could not be painted. Please check your connection and try again.';
      say.textContent = now.bad;
      if (!/^(few|none|empty|heaven)$/.test(m) && window.console) console.error(e);
      document.dispatchEvent(new CustomEvent('case:set', { detail: null }));
    });
  };
  var use = function (b) { press(b); now.code = b.dataset.code; now.own = !!b.dataset.own; nameEl.value = b.dataset.name || D.calledIn(now.code); return refresh(); };

  // ---------- A closer look ----------
  var dlg = $('.kit-view'), showPage = function () {
    var part = now.set && now.set.parts.filter(function (p) { return p.id === at.id; })[0], box = $('.kit-view-page', dlg), page = part && part.pages[0], k;
    if (!page) { box.textContent = now.bad || 'The page could not be painted.'; return; }
    var room = Math.min(1100, box.clientWidth), cv = kit.preview(page, Math.round(Math.min(1500, room * Math.min(2, window.devicePixelRatio || 1))));
    if (!making) { var c = cv.getContext('2d'), w = cv.width, h = cv.height; c.setTransform(1, 0, 0, 1, 0, 0); c.translate(w / 2, h / 2); c.rotate(-.5); c.font = '700 ' + Math.round(w / 13) + 'px "Kit montserrat"'; c.textAlign = 'center'; c.fillStyle = 'rgba(29,36,51,.13)'; [-.42, 0, .42].forEach(function (d) { c.fillText('Preview', 0, d * h); }); }
    cv.style.aspectRatio = page.w + ' / ' + page.h; cv.setAttribute('role', 'img'); cv.setAttribute('aria-label', part.name + ' of ' + now.set.title);
    box.textContent = ''; box.append(cv); box.scrollTop = 0;
    $('.kit-view-name', dlg).textContent = part.name;
    k = now.set.parts.indexOf(part);
    $('.kit-view-n', dlg).textContent = 'Page ' + (k + 1) + ' of ' + now.set.parts.length;
    all('[data-step]', dlg).forEach(function (b) { b.disabled = !now.set.parts[k + +b.dataset.step]; });
  };
  if (dlg && dlg.showModal) {
    all('.kit-look', root).forEach(function (b) {
      b.disabled = false;
      b.addEventListener('click', function () {
        at = { id: b.closest('[data-part]').dataset.part, n: 0 };
        dlg.showModal(); $('.kit-view-page', dlg).textContent = 'Painting the page…';
        (now.set || now.bad ? Promise.resolve() : use($('.kit-city[aria-pressed=true]', root))).then(showPage);
      });
    });
    all('[data-step]', dlg).forEach(function (b) { b.addEventListener('click', function () { var p = now.set.parts, k = p.findIndex(function (x) { return x.id === at.id; }); at = { id: p[k + +b.dataset.step].id, n: 0 }; showPage(); }); });
    $('.kit-view-x', dlg).addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    dlg.addEventListener('keydown', function (e) { var b = e.key === 'ArrowRight' ? $('[data-step="1"]', dlg) : e.key === 'ArrowLeft' ? $('[data-step="-1"]', dlg) : null; if (b && !b.disabled) b.click(); });
  }

  // ---------- Start ----------
  $('.kit-set', root).hidden = false;
  if (saved.people) peopleEl.value = saved.people; else if (making) peopleEl.value = '';
  ['level', 'paper'].forEach(function (n) { all('[name=' + n + ']', root).forEach(function (r) { var v = saved[n] || (n === 'paper' && !/^en-(US|CA)|^es-(MX|US)|^fr-CA/i.test(navigator.language || 'en-US') ? 'A4' : ''); if (v && (making || n === 'paper')) r.checked = r.value === v; }); });
  var wait = 0, changed = function (ms) { clearTimeout(wait); wait = setTimeout(function () { now.code = now.code || $('.kit-city[aria-pressed=true]', root).dataset.code; refresh(); }, ms); };
  nameEl.addEventListener('input', function () { changed(400); });
  peopleEl.addEventListener('input', function () { saved.people = peopleEl.value.trim(); save(); changed(400); });
  root.addEventListener('change', function (e) { if (e.target.matches('.kit-set input[type=radio]')) { if (making) { saved[e.target.name] = e.target.value; save(); } changed(0); } });
  if (numberEl) {
    numberEl.addEventListener('input', function () { changed(400); });
    numberEl.addEventListener('change', function () { numberEl.value = number(); });
    all('[data-by]', root).forEach(function (b) { b.addEventListener('click', function () { numberEl.value = Math.max(1, Math.min(999, number() + +b.dataset.by)); changed(0); }); });
  }
  chips.addEventListener('click', function (e) { var b = e.target.closest('.kit-city'); if (b) use(b); });
  var link = $('.kit-link', root);
  if (link) link.addEventListener('submit', function (e) {
    e.preventDefault();
    var box = $('input', link), text = box.value.trim(), m = /#city=(\S+)/.exec(text), code = m ? m[1] : text, bad = $('.kit-link-bad', link);
    load().then(function () {
      var x = kit.read(code), ok = x && x.state.cells.some(function (c) { return c.b || c.p; });
      bad.hidden = !!ok;
      if (ok) { box.value = ''; use(chip(kit.art.encode(x.state, x.name), true)); }
    }).catch(function () { bad.hidden = false; });
  });
  var own = D.mine(), first = function () { use($('.kit-city', chips)); };
  own.slice(0, 12).forEach(function (code) { chip(code); });
  // With a city or names of their own, a visitor sees them at once; without, the sample's pictures are already on the page.
  if (own.length || saved.people || making) { if (document.readyState === 'complete') first(); else window.addEventListener('load', first); }
  window.AtlasCase = {
    now: function () { return { code: now.code, about: about(), set: now.set, bad: now.bad }; }, kit: function () { return kit; }, detective: function () { return det; }, look: function () { return at; }, refresh: refresh,
    // maker.js calls these after a PDF is made, and for "Next case".
    done: function (n) { var all = saved.made = saved.made || {}, k = keyOf(), list = all[k] = all[k] || []; if (list.indexOf(n) < 0) list.push(n); save(); made(); },
    next: function () { numberEl.value = number() % 999 + 1; return refresh(); },
  };
  document.dispatchEvent(new CustomEvent('case:ready'));
})();
