// The three pages of City Mail (build/citymail.php): the free first letter (/play/city-mail/, data-mail="play"), the product page
// (/city-mail/, "try") and the buyer's page (/city-mail/maker/, shown at /dl/TOKEN/, "make"), where maker.js adds letters 2 to 6
// and the PDF. The letters are citymail.js. What a family types is kept in this browser under "atlas.mail" and goes nowhere else:
//   {paper, boxes: [{child, code, name, cast, answers, codes: {letter: city}, made: {letter: day}, ps: {letter: words}, from}]}
(function () {
  'use strict';
  var root = document.querySelector('[data-mail]');
  if (!root || root.matches('.kit-maker:not(.is-open)')) return;   // the buyer's page opened without a buyer's link
  var $ = function (s, el) { return (el || root).querySelector(s); }, all = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); }, mode = root.dataset.mail, making = mode === 'make', say = $('[data-say]');
  if (!window.CityMail || !window.FoundersKit || !window.fetch || !window.FontFace || !window.Proxy) { if (making) say.textContent = 'This browser is too old for the kit. Please open this page on a computer or tablet with a newer one.'; return; }
  var C = window.CityMail, el = function (tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; };
  var saved = (function () { try { return JSON.parse(localStorage.getItem('atlas.mail')) || {}; } catch (e) { return {}; } })(), save = function () { try { localStorage.setItem('atlas.mail', JSON.stringify(saved)); } catch (e) {} };
  saved.boxes = Array.isArray(saved.boxes) ? saved.boxes : [];
  var chips = $('.kit-cities'), childEl = $('[name=child]'), nameEl = $('[name=city]'), kit = null, M = null, got = null, turn = 0;
  // The box on the table: one child and their city. The product page and a child without a name don't keep it.
  var bx = { child: '', code: '', name: '', answers: {}, codes: {}, made: {}, ps: {} }, n = 1, set = null, bad = '';
  var count = function (name) { if (location.protocol === 'https:') fetch('/c/e', { method: 'POST', body: JSON.stringify({ n: name }), keepalive: true }).catch(function () {}); };
  var later = function (ms) { return new Promise(function (ok) { setTimeout(ok, ms || 0); }); };
  var today = function () { var d = new Date(); return new Date(d - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };   // the day here, not in Greenwich
  var tidy = function (s) { return String(s || '').replace(/\s+/g, ' ').trim(); };

  var load = function () {
    got = got || fetch(root.dataset.src).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }).then(function (x) { kit = window.FoundersKit(x); M = C(kit); if (window.CityMailLetters) window.CityMailLetters(M); });
    got.catch(function () { got = null; });
    return got;
  };
  var why = function (e) {
    var m = e && e.message;
    if (!/^(few|empty|heaven)$/.test(m) && window.console) console.error(e);
    return m === 'few' ? 'There is almost nobody in this city yet. Add a few more buildings in City Builder, or choose another city.' : m === 'empty' ? 'Nothing stands in this city yet. Add some buildings in City Builder, or choose another city.'
      : m === 'heaven' ? 'No letters come from the Heavenly City. Nobody there is missing anything. Choose another city.' : 'The pages could not be painted. Please check your connection and try again.';
  };

  // ---------- The cities ----------
  var press = function (b) { all('.kit-city').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); }); };
  var chip = function (code, first) {
    var li = el('li'), b = el('button', 'kit-city'), pic = el('canvas');
    b.type = 'button'; b.dataset.code = code; b.dataset.own = 1; b.setAttribute('aria-pressed', 'false'); pic.width = 240; pic.height = 140;
    b.append(pic, el('span', '', C.calledIn(code) || 'My City'), el('small', '', 'Your city')); li.append(b);
    if (first) chips.prepend(li); else chips.insertBefore(li, $('.kit-sample', chips) || null);
    load().then(function () { var x = kit.read(code); return x && kit.art.paint(x.state, 480, 0, false, true); }).then(function (cv) { if (!cv) return; var c = pic.getContext('2d'), k = Math.min(240 / cv.width, 140 / cv.height); c.imageSmoothingQuality = 'high'; c.drawImage(cv, (240 - cv.width * k) / 2, (140 - cv.height * k) / 2, cv.width * k, cv.height * k); }).catch(function () {});
    return b;
  };
  var bare = function (code) { return String(code || '').replace(/&name=.*$/, ''); };
  var pick = function (b) { press(b); bx.code = b.dataset.code; bx.name = b.dataset.name || C.calledIn(bx.code); if (nameEl) nameEl.value = bx.name; };
  // The chip of a saved box: the child's own city, or the city with its name, which the child has changed since; then a sample. Otherwise
  // it gets a chip. Their own first: a sample that a child went on building looks just like the sample at letter 1.
  var chipOf = function (box) {
    var list = all('.kit-city'), own = list.filter(function (b) { return b.dataset.own; }), was = function (b) { return bare(b.dataset.code) === bare(box.code); };
    return own.filter(was)[0] || own.filter(function (b) { return box.name && C.calledIn(b.dataset.code) === box.name; })[0] || list.filter(was)[0] || (box.code ? chip(box.code, true) : list[0]);
  };
  var boxOf = function (child) { var k = tidy(child).toLowerCase(); return saved.boxes.filter(function (b) { return b.child.toLowerCase() === k; })[0]; };
  var keep = function () { if (mode === 'try' || !bx.child) return; if (saved.boxes.indexOf(bx) < 0) saved.boxes.push(bx); save(); };
  // Before the first letter the people follow the city. After that the same six go on writing.
  var ready = function () {
    var tn = M.town(bx.code, bx.name), old = bx.cast, k;
    if (!old || !Object.keys(bx.made).length || Object.keys(old).some(function (r) { return !C.PEOPLE[old[r]]; })) { bx.cast = M.cast(tn); for (k in bx.codes) delete bx.codes[k]; }
    return tn;
  };
  var open = function (o) { return load().then(function () { ready(); return M.open(Object.assign({}, bx, { ps: tidy((bx.ps || {})[n]), from: tidy(bx.from) }), n, o); }); };

  // ---------- Pages as pictures ----------
  var label = function (part) { return part.name + (set.letter.n ? ', letter ' + set.letter.n : ''); };
  var paint = function (t) {
    return set.parts.reduce(function (chain, part) {
      var box = $('[data-page="' + part.id + '"]'), page = part.pages[0];
      return !box ? chain : chain.then(later).then(function () {
        if (t !== turn) return;
        var w = Math.min(box.clientWidth || 260, (box.clientHeight || 300) * page.w / page.h), cv = kit.preview(page, Math.round(Math.min(900, w * Math.min(2, window.devicePixelRatio || 1)))), was = $('img,canvas', box);
        cv.setAttribute('role', 'img'); cv.setAttribute('aria-label', label(part));
        if (was) was.replaceWith(cv); else box.append(cv);
      });
    }, Promise.resolve());
  };
  var refresh = function () {
    var t = ++turn;
    root.classList.add('is-busy');
    return open({ paper: saved.paper || 'Letter' }).then(function (x) {
      if (t !== turn) return null;
      set = x; bad = '';
      if (say) say.textContent = mode === 'try' ? set.letter.who.name + ' lives in ' + set.town.called + (set.letter.home ? ', on square ' + set.letter.home.sq : '') + ', and writes to ' + (bx.child || 'the builder') + '.' : '';
      document.dispatchEvent(new CustomEvent('mail:set', { detail: set }));
      return paint(t);
    }).then(function () { if (t === turn) root.classList.remove('is-busy'); }).catch(function (e) {
      if (t !== turn) return;
      root.classList.remove('is-busy'); set = null; bad = why(e); if (say) say.textContent = bad;
      document.dispatchEvent(new CustomEvent('mail:set', { detail: null }));
    });
  };

  // ---------- A closer look ----------
  var dlg = document.querySelector('.kit-view'), at = '', showPage = function () {
    var part = set && set.parts.filter(function (p) { return p.id === at; })[0], box = $('.kit-view-page', dlg), page = part && part.pages[0], k;
    if (!page) { box.textContent = bad || 'The page could not be painted.'; return; }
    var cv = kit.preview(page, Math.round(Math.min(1500, Math.min(1100, box.clientWidth) * Math.min(2, window.devicePixelRatio || 1))));
    cv.style.aspectRatio = page.w + ' / ' + page.h; cv.setAttribute('role', 'img'); cv.setAttribute('aria-label', label(part));
    box.textContent = ''; box.append(cv); box.scrollTop = 0;
    $('.kit-view-name', dlg).textContent = part.name; k = set.parts.indexOf(part); $('.kit-view-n', dlg).textContent = 'Page ' + (k + 1) + ' of ' + set.parts.length;
    all('[data-step]', dlg).forEach(function (b) { b.disabled = !set.parts[k + +b.dataset.step]; });
  };
  if (dlg && dlg.showModal) {
    root.addEventListener('click', function (e) {
      var b = e.target.closest('.kit-look');
      if (!b) return;
      at = b.closest('[data-part]').dataset.part; dlg.showModal(); $('.kit-view-page', dlg).textContent = 'Painting the page…';
      (set || bad ? Promise.resolve() : (pick($('.kit-city[aria-pressed=true]')), refresh())).then(showPage);
    });
    all('.kit-look').forEach(function (b) { b.disabled = false; });
    all('[data-step]', dlg).forEach(function (b) { b.addEventListener('click', function () { var k = set.parts.findIndex(function (x) { return x.id === at; }); at = set.parts[k + +b.dataset.step].id; showPage(); }); });
    $('.kit-view-x', dlg).addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    dlg.addEventListener('keydown', function (e) { var b = e.key === 'ArrowRight' ? $('[data-step="1"]', dlg) : e.key === 'ArrowLeft' ? $('[data-step="-1"]', dlg) : null; if (b && !b.disabled) b.click(); });
  }

  // ---------- One question of a card, as a field ----------
  var field = function (q, change) {
    var id = q[0], f;
    if (q[2]) {
      f = el('fieldset', 'lt-pick'); f.append(el('legend', '', q[1]));
      Object.keys(q[2]).forEach(function (k) { var l = el('label'), i = el('input'); i.type = 'radio'; i.name = 'a-' + id; i.value = k; i.checked = bx.answers[id] === k; i.addEventListener('change', function () { bx.answers[id] = k; change(0); }); l.append(i, ' ' + q[2][k]); f.append(l); });
      return f;
    }
    f = el('label', 'lt-line', q[1]); var i = el('input'); i.maxLength = 80; i.autocomplete = 'off'; i.name = 'a-' + id; i.value = bx.answers[id] || ''; if (q[3]) i.placeholder = 'For example: ' + q[3];
    i.addEventListener('input', function () { bx.answers[id] = tidy(i.value); change(400); }); f.append(i);
    return f;
  };

  // ---------- A city from another device ----------
  var link = $('.kit-link');
  if (link) link.addEventListener('submit', function (e) {
    e.preventDefault();
    var box = $('input', link), text = box.value.trim(), m = /#city=(\S+)/.exec(text), code = m ? m[1] : text, note = $('.kit-link-bad', link);
    load().then(function () {
      var x = kit.read(code), ok = x && x.state.cells.some(function (c) { return c.b || c.p; });
      note.hidden = !!ok;
      if (ok) { box.value = ''; pick(chip(kit.art.encode(x.state, x.name), true)); changed(0); }
    }).catch(function () { note.hidden = false; });
  });

  var wait = 0, changed = function (ms) { clearTimeout(wait); wait = setTimeout(function () { if (!bx.code) pick($('.kit-city[aria-pressed=true]')); keep(); if (mode !== 'play') refresh(); }, ms); };
  var setUp = $('.kit-set');
  if (setUp) setUp.hidden = false;
  chips.addEventListener('click', function (e) { var b = e.target.closest('.kit-city'); if (b) { pick(b); changed(0); } });
  if (!saved.paper && !/^en-(US|CA)|^es-(MX|US)|^fr-CA/i.test(navigator.language || 'en-US')) saved.paper = 'A4';
  all('[name=paper]').forEach(function (r) { r.checked = r.value === (saved.paper || 'Letter'); r.addEventListener('change', function () { saved.paper = r.value; save(); changed(0); }); });
  if (nameEl) nameEl.addEventListener('input', function () { bx.name = tidy(nameEl.value); changed(400); });
  var own = C.mine(); own.slice(0, 12).forEach(function (code) { chip(code); });

  // ---------- The product page: letter 1 with the names of this family ----------
  if (mode === 'try') {
    childEl.addEventListener('input', function () { bx.child = tidy(childEl.value); changed(400); });
    bx.child = tidy(childEl.value);
    var last = saved.boxes[saved.boxes.length - 1], go = function () { if (last) { bx.child = childEl.value = last.child; pick(chipOf(last)); } else pick($('.kit-city', chips)); refresh(); };
    // Without a city or a letter of their own the sample's pictures, already on the page, are enough.
    if (own.length || last) { if (document.readyState === 'complete') go(); else window.addEventListener('load', go); }
    return;
  }

  // ---------- The free first letter ----------
  if (mode === 'play') {
    all('[data-js]').forEach(function (e) { e.hidden = false; });
    var asked = /#city=(\S+)/.exec(location.hash), start = $('.lt-start'), desk = $('.lt-desk'), stage = $('.lt-stage'), note = $('.lt-say');
    var face = function (src, alt) { var i = el('img', 'lt-who'); i.src = src; i.alt = alt; i.width = 512; i.height = 512; i.decoding = 'async'; return i; };
    // The letter as real text, so that it can be read on a phone and read aloud by a screen reader.
    var paper = function (L, home) {
      var a = el('article', 'lt-paper lt-' + L.who.world), photo, c, strip, k = 2;
      a.tabIndex = -1; a.style.setProperty('--ink', L.who.look.deep);
      strip = el('canvas', 'lt-strip'); strip.width = 1200; strip.height = 24; c = strip.getContext('2d'); c.scale(k, k); M.pens.strip(c, 6, 1, 588, L.who.world); strip.setAttribute('aria-hidden', 'true'); a.append(strip);
      if (home && L.home) {
        photo = el('canvas', 'lt-photo'); photo.width = 520; photo.height = 400; c = photo.getContext('2d'); c.scale(k, k); c.imageSmoothingQuality = 'high';
        M.pens.photo(c, set.A, L.town, L.home.k, 24, 26, 210, 138, .03, L.photo); photo.setAttribute('role', 'img'); photo.setAttribute('aria-label', 'A photo of ' + kit.tools.the(L.home.name) + ' on square ' + L.home.sq + '. Under it: ' + L.photo + '.'); a.append(photo);
        a.append(el('p', 'lt-place', 'Square ' + L.home.sq + ', ' + L.town.called));
      }
      a.append(el('h2', 'lt-dear', L.greet));
      L.say.forEach(function (s) { a.append(el('p', '', s)); });
      var end = el('div', 'lt-end'), sign = el('div');
      if (home) sign.append(el('p', '', L.bye + ','));
      sign.append(el('p', 'lt-sign', L.who.name), el('p', 'lt-job', L.who.job)); if (L.ps) sign.append(el('p', '', 'P.S. ' + L.ps));
      end.append(sign, face(kit.tools.P[L.who.id].src.replace('-256.webp', '-512.webp'), L.who.name + ', ' + L.who.job)); a.append(end);
      return a;
    };
    var show = function (e, top) { stage.append(e); later(30).then(function () { e.classList.add('is-in'); (top || e).scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); (top || e).focus({ preventScroll: true }); }); };
    var printed = function () {
      // The three pages as pictures, alone on the paper.
      var old = document.querySelector('.lt-print'), box = el('div', 'lt-print'), btn = this, words = btn.textContent;
      if (old) old.remove();
      btn.disabled = true; btn.textContent = 'Getting the pages ready…';
      later(30).then(function () { return open({ paper: saved.paper || 'Letter', free: true, print: .6 }); }).then(function (x) {
        x.parts.forEach(function (p) { box.append(kit.preview(p.pages[0], 1530)); });
        document.body.append(box); document.body.classList.add('is-lt-print');
        count('free-mail-print');
        window.print();
      }).catch(function (e) { note.textContent = why(e); note.hidden = false; }).then(function () { document.body.classList.remove('is-lt-print'); btn.disabled = false; btn.textContent = words; });
    };
    var end = function () {
      var b = M.back(bx), p = paper({ who: b.who, town: b.town, greet: b.greet, say: b.say }, false), row = $('.lt-after');
      bx.made[1] = bx.made[1] || today(); bx.codes[1] = bx.code; keep();
      count('mail-answered');
      all('.lt-paper.is-back').forEach(function (x) { x.remove(); });
      p.classList.add('is-back'); show(p); row.hidden = false; stage.after(row);
    };
    var letter = function () {
      var L = set.letter, form = el('form', 'lt-card'), go = el('button', 'btn btn-big', 'Send my answers'), p = paper(L, true);
      form.append(el('h2', '', 'Your answers for ' + L.who.name));
      M.ask1(L.town).forEach(function (q) { form.append(field(q, function () { keep(); })); });
      go.type = 'submit'; form.append(go); form.addEventListener('submit', function (e) { e.preventDefault(); end(); });
      stage.textContent = ''; show(p); stage.append(form); later(30).then(function () { form.classList.add('is-in'); });
      count('mail-opened');
    };
    // The front of the envelope, cut from its page.
    var envelope = function () {
      var page = set.parts.filter(function (x) { return x.id === 'envelope'; })[0].pages[0], b = el('button', 'lt-envelope'), cv = el('canvas'), c, k = 2.2, x = (page.w - 438) / 2;
      cv.width = 438 * k; cv.height = 322 * k; c = cv.getContext('2d'); c.scale(k, k); c.translate(-x, -110); c.imageSmoothingQuality = 'high'; page.draw(c);
      b.type = 'button'; cv.setAttribute('aria-hidden', 'true'); b.append(cv, el('span', 'btn btn-big', 'Open the letter')); b.setAttribute('aria-label', 'A letter for ' + (bx.child || 'the builder') + ' from ' + set.letter.who.name + '. Open it');
      b.addEventListener('click', letter); stage.textContent = ''; show(b, desk);
    };
    start.addEventListener('click', function () {
      bx.child = tidy(childEl.value); note.hidden = true; if (!bx.code) pick($('.kit-city[aria-pressed=true]'));
      var old = boxOf(bx.child);
      // The same child and city again: the answers are still there.
      if (bx.child && old && old !== bx && bare(old.code) === bare(bx.code)) bx = old; else if (old && old !== bx) saved.boxes.splice(saved.boxes.indexOf(old), 1, bx);
      start.disabled = true; start.classList.add('is-busy');
      open({ paper: saved.paper || 'Letter', free: true }).then(function (x) { set = x; keep(); desk.hidden = false; $('.lt-after').hidden = true; envelope(); }).catch(function (e) { note.textContent = why(e); note.hidden = false; }).then(function () { start.disabled = false; start.classList.remove('is-busy'); });
    });
    $('.lt-print-go').addEventListener('click', printed);
    load().then(function () {
      var x = asked && kit.read(asked[1]);
      pick(x ? chip(kit.art.encode(x.state, x.name), true) : $('.kit-city', chips));
    }).catch(function () { pick($('.kit-city', chips)); });
    return;
  }

  // ---------- The buyer's page: six letters, one after the other ----------
  var TITLES = JSON.parse(root.dataset.letters), kids = $('.lt-kids'), nav = $('.lt-six'), ask = $('.lt-ask'), psEl = $('[name=ps]'), fromEl = $('[name=from]'), list = $('.kit-parts'), hint = $('.lt-hint');
  var nextOf = function (box) { var k = 1; while (k < 6 && box.made[k]) k++; return k; };
  var day = function (s) { var d = new Date(s + 'T12:00:00'); return isNaN(d) ? '' : d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }); };
  var drawKids = function () {
    kids.textContent = ''; kids.hidden = !saved.boxes.length;
    saved.boxes.forEach(function (b) { var x = el('button', 'btn btn-quiet btn-sm', b.child + ', letter ' + nextOf(b)); x.type = 'button'; x.setAttribute('aria-pressed', String(b === bx)); x.addEventListener('click', function () { take(b); }); kids.append(x); });
    if (saved.boxes.length) { var more = el('button', 'btn btn-quiet btn-sm', '+ Another child'); more.type = 'button'; more.addEventListener('click', function () { take({ child: '', code: '', name: '', answers: {}, codes: {}, made: {}, ps: {}, from: bx.from || '' }); childEl.focus(); }); kids.append(more); }
  };
  var drawNav = function () {
    nav.textContent = '';
    TITLES.forEach(function (x, i) {
      var k = i + 1, li = el('li'), b = el('button', 'lt-no'); b.type = 'button'; b.setAttribute('aria-pressed', String(k === n)); b.classList.toggle('is-made', !!bx.made[k]);
      b.append(el('b', '', k), el('span', '', x), el('small', '', bx.made[k] ? 'Made ' + day(bx.made[k]) : k === nextOf(bx) ? 'Next' : '')); b.addEventListener('click', function () { turnTo(k); }); li.append(b); nav.append(li);
    });
  };
  // What the last card said, and the pages of this letter.
  var turnTo = function (k) {
    n = k; set = null;
    drawNav(); drawKids();
    ask.textContent = ''; $('.lt-ask-box').hidden = true;
    load().then(function () {
      var qs = [];
      try { ready(); qs = k > 1 && M.asks ? M.asks[k - 1](bx) : []; } catch (e) { qs = []; }
      $('.lt-ask-box').hidden = !qs.length; $('.lt-ask-h').textContent = 'What did ' + (bx.child || 'your child') + ' write on the card of letter ' + (k - 1) + '?';
      qs.forEach(function (q) { ask.append(field(q, changed)); });
      if (k === 3 || k === 5) $('.lt-ask-h').textContent = 'What did ' + (bx.child || 'your child') + (k === 5 ? ' decide?' : ' write on the permit?');
      hint.hidden = k !== 3 && k !== 2;
      hint.textContent = k === 3 ? 'Letter 3 notices what was built after letter 2. Let your child change the city in City Builder first, save it, and then reload this page.' : 'Letter 2 asks your child to build something.';
      psEl.value = bx.ps[k] || ''; fromEl.value = bx.from || '';
      list.textContent = '';
      return refresh();
    });
  };
  var parts = function () {
    if (!set || list.children.length) return;
    set.parts.forEach(function (p) {
      var li = el('li'), b = el('button', 'kit-look'), pg = el('span', 'kit-page'), on = el('label', 'kit-on'), i = el('input'), z = root.querySelector('.lt-zoom').content.cloneNode(true);
      li.dataset.part = p.id; b.type = 'button'; b.setAttribute('aria-label', 'Look closer: ' + p.name); pg.dataset.page = p.id; b.append(pg, z);
      i.type = 'checkbox'; i.value = p.id; i.checked = true; on.append(i, el('span', '', p.name)); li.append(b, on); list.append(li);
    });
  };
  document.addEventListener('mail:set', function () { parts(); });
  var take = function (box) {
    bx = box; ['answers', 'codes', 'made', 'ps'].forEach(function (k) { bx[k] = bx[k] || {}; });
    childEl.value = bx.child; pick(chipOf(bx)); n = nextOf(bx); turnTo(n);
  };
  childEl.addEventListener('input', function () {
    var v = tidy(childEl.value), old = v && boxOf(v);
    if (old && old !== bx) return;          // somebody with this name has letters already: see "change"
    bx.child = v; if (v) keep(); else if (saved.boxes.indexOf(bx) >= 0 && !Object.keys(bx.made).length) { saved.boxes.splice(saved.boxes.indexOf(bx), 1); save(); }
    drawKids(); changed(400);
  });
  childEl.addEventListener('change', function () { var old = boxOf(childEl.value); if (old && old !== bx) take(old); });
  psEl.addEventListener('input', function () { bx.ps[n] = tidy(psEl.value); changed(400); });
  fromEl.addEventListener('input', function () { bx.from = tidy(fromEl.value); changed(400); });
  window.AtlasMail = {
    now: function () { return { n: n, box: bx, set: set, bad: bad, title: TITLES[n - 1] }; }, kit: function () { return kit; }, look: function () { return at; }, open: open,
    // maker.js calls these: letters 2 to 6 are in, a PDF was made, and "Next letter".
    start: function () { take(saved.boxes[saved.boxes.length - 1] || bx); },
    done: function () { bx.made[n] = today(); bx.codes[n] = bx.code; keep(); drawNav(); drawKids(); },
    next: function () { if (n < 6) { turnTo(n + 1); setUp.scrollIntoView({ block: 'start' }); } },
  };
  document.dispatchEvent(new CustomEvent('mail:ready'));
})();
