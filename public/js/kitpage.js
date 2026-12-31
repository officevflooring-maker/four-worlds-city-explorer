// The City Founder's Kit on screen (build/founderskit.php): the product page /founders-kit/, where a visitor sees the pages
// with a city of their own, and the buyer's page (/founders-kit/maker/, shown at /dl/TOKEN/), where maker.js adds the PDF.
// The cities, the names and the pages stay in this browser: nothing here is ever sent anywhere.
(function () {
  'use strict';
  var root = document.querySelector('[data-kit]');
  if (!root || root.matches('.kit-maker:not(.is-open)')) return;   // the buyer's page opened without a buyer's link
  if (!window.FoundersKit || !window.fetch || !window.FontFace || !window.Proxy || !root.replaceWith) {
    if (root.dataset.kit === 'make') root.querySelector('[data-say]').textContent = 'This browser is too old for the kit. Please open this page on a computer or tablet with a newer one.';
    return;
  }
  var $ = function (s, el) { return (el || document).querySelector(s); }, all = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); };
  var store = {
    get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };
  var make = function (tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; };
  var making = root.dataset.kit === 'make', nameEl = $('[name=city]', root), founderEl = $('[name=founder]', root), dateEl = $('[name=date]', root), say = $('[data-say]', root), chips = $('.kit-cities', root);
  var table = $('.kit-table'), turnEl = $('.kit-turn input'), saved = store.get('atlas.kit', {}) || {};
  var now = { code: '', set: null }, turn = 0, kit = null, kitIn = null;

  var load = function () {
    kitIn = kitIn || fetch(root.dataset.src).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }).then(function (d) { return (kit = window.FoundersKit(d)); });
    kitIn.catch(function () { kitIn = null; });
    return kitIn;
  };

  // ---------- The visitor's own cities ----------
  // City Builder keeps them in this browser: 'atlas.cities' is the list, the last one changed first. A code with a building,
  // a tree, a person or a vehicle in it is worth showing (ground alone is written with a ~).
  var full = function (code) { return typeof code === 'string' && /[;.+][grkmefh][a-z]/.test(code); };
  var mine = function () {
    var list = store.get('atlas.cities', []), one = store.get('atlas.city', '');
    list = (Array.isArray(list) ? list : []).map(function (x) { return x && x.code; }).filter(full);
    return list.length || !full(one) ? list : [one];
  };
  var calledIn = function (code) { var m = /&name=([^&]*)/.exec(code); try { return m ? decodeURIComponent(m[1]) : ''; } catch (e) { return ''; } };
  var own = mine();

  var press = function (b) { all('.kit-city', root).forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); }); };
  var chip = function (code, first) {
    var b = make('button', 'kit-city'), li = make('li'), name = calledIn(code), pic = make('canvas');
    b.type = 'button'; b.dataset.code = code; b.dataset.own = 1; b.setAttribute('aria-pressed', 'false');
    pic.width = 240; pic.height = 140;
    b.append(pic, make('span', '', name || 'My City'), make('small', '', 'Your city'));
    li.append(b);
    if (first) chips.prepend(li); else chips.insertBefore(li, $('.kit-sample', chips));
    load().then(function () {
      var got = kit.read(code);
      return got && kit.art.paint(got.state, 480, 0, false, true);
    }).then(function (cv) { if (!cv) return; var c = pic.getContext('2d'), k = Math.min(240 / cv.width, 140 / cv.height); c.imageSmoothingQuality = 'high'; c.drawImage(cv, (240 - cv.width * k) / 2, (140 - cv.height * k) / 2, cv.width * k, cv.height * k); }).catch(function () {});
    return b;
  };

  // ---------- The pages ----------
  var day = function () { var m = dateEl && /^(\d{4})-(\d\d)-(\d\d)$/.exec(dateEl.value); return m ? new Date(+m[1], m[2] - 1, +m[3]) : new Date(); };
  var paper = function () { var p = $('[name=paper]:checked', root); return p ? p.value : 'Letter'; };
  var about = function () { return { name: nameEl.value.trim(), founder: founderEl.value.trim(), date: day(), paper: paper() }; };
  var later = function () { return new Promise(function (ok) { setTimeout(ok, 0); }); };
  // (news:0 is the first page of the newspaper, model:s the first page of stand-ups, after the ground.)
  var pageOf = function (set, id, n) { var p = set.parts.filter(function (x) { return x.id === id; })[0]; return p && p.pages[n === 's' ? Math.min(set.model.sheets, p.pages.length - 1) : +n]; };

  // Every place for a page (data-page="news:0") gets that page of this city; a part this city doesn't have goes away.
  var paint = function (set, t) {
    var chain = Promise.resolve();
    all('[data-page]').forEach(function (at) {
      var q = at.dataset.page.split(':'), page = pageOf(set, q[0], q[1]), card = at.closest('[data-part]');
      if (card) card.hidden = !page;
      if (!page) return;
      chain = chain.then(later).then(function () {
        if (t !== turn) return;
        var w = at.clientWidth || 260, box = at.clientHeight || w, shown = Math.min(w, box * page.w / page.h), cv = kit.preview(page, Math.round(Math.min(900, shown * Math.min(2, window.devicePixelRatio || 1)))), was = $('img,canvas', at);
        cv.setAttribute('role', 'img'); cv.setAttribute('aria-label', (at.dataset.alt || 'A page') + ' of ' + set.city.name);
        if (was) was.replaceWith(cv); else at.append(cv);
      });
    });
    return chain;
  };

  var tell = function (set) {
    var c = set.city, few = c.buildings < 8;
    say.textContent = '';
    if (now.own) {
      if (!making) say.append('These pages are ' + c.name + ', a city saved in this browser. Type a founder’s name and they change with it.');
      if (few) say.append((making ? c.name : ' It') + ' has ' + (c.buildings === 1 ? 'one building' : c.buildings ? c.buildings + ' buildings' : 'no buildings yet') + '. The pages get richer as the city grows.');
    } else say.append(root.dataset.sampleSay.replace('{name}', c.name));
  };

  var refresh = function () {
    var t = ++turn;
    root.classList.add('is-busy');
    return load().then(function () { return kit.open(now.code, about()); }).then(function (set) {
      if (t !== turn) return null;
      var fresh = !now.set || now.shown !== now.code;
      now.set = set; now.shown = now.code;
      tell(set);
      founderEl.parentNode.hidden = !!set.city.heaven;   // its architect and builder is God (Hebrews 11:10)
      if (fresh) stand(set);
      document.dispatchEvent(new CustomEvent('kit:city', { detail: set }));
      return paint(set, t);
    }).then(function () { if (t === turn) root.classList.remove('is-busy'); }).catch(function (e) {
      if (t !== turn) return;
      root.classList.remove('is-busy');
      say.textContent = e && e.message === 'empty' ? 'There is nothing in this city yet. Add a few buildings in City Builder, then come back.' : 'The pages could not be painted. Please check your connection and try again.';
    });
  };
  var use = function (b, quiet) {
    press(b);
    now.code = b.dataset.code; now.own = !!b.dataset.own;
    nameEl.value = b.dataset.name || calledIn(now.code);
    if (!now.own && !founderEl.value) founderEl.value = root.dataset.founder || '';
    if (now.own && (making ? !founderEl.value : founderEl.value === root.dataset.founder)) founderEl.value = saved.founder || '';
    if (!quiet) $('.kit-set', root).scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    return refresh();
  };

  // ---------- The city on a table: the kit's own ground sheets with every stand-up in its place ----------
  var stand = function (set) {
    if (!table) return;
    var n = set.city.n, box = make('div', 'kt-mat'), S = 1100, cv = make('canvas'), ctx = cv.getContext('2d'), cell = S / n, k = cell / set.cell, spot = function (t) {
      var x = t.k % n + .5, y = Math.floor(t.k / n) + .5, shared = t.small && set.stand.some(function (o) { return o.k === t.k && !o.small; });
      return shared ? [x + .3, y + .3] : [x, y];
    };
    cv.width = cv.height = S;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(set.mat, 0, 0, S, S);
    ctx.fillStyle = 'rgba(255,255,255,.16)'; ctx.fillRect(0, 0, S, S);
    ctx.strokeStyle = 'rgba(255,255,255,.55)'; ctx.lineWidth = 1.4; ctx.setLineDash([6, 6]); ctx.beginPath();
    for (var q = 1; q < n; q++) { ctx.moveTo(q * cell, 0); ctx.lineTo(q * cell, S); ctx.moveTo(0, q * cell); ctx.lineTo(S, q * cell); }
    ctx.stroke(); ctx.setLineDash([]);
    // The shadow each one throws, back and to the right.
    set.stand.forEach(function (t) {
      var p = spot(t), w = t.w * k, h = t.h * k, g;
      ctx.save(); ctx.translate(p[0] * cell, p[1] * cell); ctx.rotate(-Math.PI / 4);
      ctx.fillStyle = 'rgba(16,26,48,.3)'; ctx.fillRect(-w / 2 - 2, -h * .12, w + 4, h * .26);
      ctx.transform(1, 0, -1.05, 1, 0, 0);
      g = ctx.createLinearGradient(0, 0, 0, -h * .95); g.addColorStop(0, 'rgba(16,26,48,.55)'); g.addColorStop(1, 'rgba(16,26,48,.04)');
      ctx.fillStyle = g; ctx.fillRect(-w / 2, -h * .95, w, h * .95); ctx.restore();
    });
    box.append(cv);
    set.stand.forEach(function (t) {
      var p = spot(t), u = make('span', 'kt-u'), back = make('i'), f = kit.standee(set.im(t.code), t, Math.max(60, Math.min(420, t.w * k / S * table.clientWidth * Math.min(2, window.devicePixelRatio || 1) * 1.1)));
      u.style.left = p[0] / n * 100 + '%'; u.style.top = p[1] / n * 100 + '%';
      u.style.setProperty('--w', (t.w * k / S).toFixed(4)); u.style.setProperty('--h', (t.h * k / S).toFixed(4));
      u.append(back, f); box.append(u);
    });
    var old = $('.kt-view', table), view = make('div', 'kt-view');
    if (old) old.remove();
    table.classList.add('is-live');
    table.setAttribute('aria-label', set.city.name + ' as a paper model: the ground sheets taped together, with ' + set.stand.length + ' stand-ups in their places.');
    view.append(box); table.append(view);
    if (turnEl) turnEl.closest('.kit-turn').hidden = false;
  };
  if (table && turnEl) {
    var spin = function (a) { a = Math.max(-40, Math.min(40, a)); turnEl.value = a; table.style.setProperty('--a', a + 'deg'); }, from = null;
    turnEl.addEventListener('input', function () { spin(+turnEl.value); });
    table.addEventListener('pointerdown', function (e) { if (!table.classList.contains('is-live')) return; from = [e.clientX, +turnEl.value]; table.setPointerCapture(e.pointerId); });
    table.addEventListener('pointermove', function (e) { if (from) spin(from[1] - (e.clientX - from[0]) * .22); });
    ['pointerup', 'pointercancel'].forEach(function (x) { table.addEventListener(x, function () { from = null; }); });
  }

  // ---------- A closer look: one part, page by page ----------
  var dlg = $('.kit-view'), look = { id: '', n: 0 };
  var showPage = function () {
    var part = now.set && now.set.parts.filter(function (p) { return p.id === look.id; })[0], box = $('.kit-view-page', dlg), page = part && part.pages[look.n];
    if (!page) return;
    var room = Math.min(1100, box.clientWidth), cv = kit.preview(page, Math.round(Math.min(1500, room * Math.min(2, window.devicePixelRatio || 1))));
    // Before buying, a page seen this large says that it is a preview.
    if (!making) { var c = cv.getContext('2d'), w = cv.width, h = cv.height; c.setTransform(1, 0, 0, 1, 0, 0); c.translate(w / 2, h / 2); c.rotate(-.5); c.font = '700 ' + Math.round(w / 13) + 'px "Kit montserrat"'; c.textAlign = 'center'; c.fillStyle = 'rgba(29,36,51,.13)'; [-.42, 0, .42].forEach(function (d) { c.fillText('Preview', 0, d * h); }); }
    cv.style.aspectRatio = page.w + ' / ' + page.h;
    box.textContent = ''; box.append(cv); box.scrollTop = 0;
    $('.kit-view-name', dlg).textContent = part.name;
    $('.kit-view-n', dlg).textContent = part.pages.length > 1 ? 'Page ' + (look.n + 1) + ' of ' + part.pages.length : '';
    all('[data-step]', dlg).forEach(function (b) { b.hidden = part.pages.length < 2; b.disabled = look.n + +b.dataset.step < 0 || look.n + +b.dataset.step >= part.pages.length; });
  };
  if (dlg && dlg.showModal) {
    all('.kit-look').forEach(function (b) {
      b.disabled = false;
      b.addEventListener('click', function () {
        look = { id: b.closest('[data-part]').dataset.part, n: 0 };
        dlg.showModal();
        $('.kit-view-page', dlg).textContent = 'Painting the page…';
        (now.set ? Promise.resolve() : use($('.kit-city[aria-pressed=true]', root), true)).then(showPage);
      });
    });
    all('[data-step]', dlg).forEach(function (b) { b.addEventListener('click', function () { look.n += +b.dataset.step; showPage(); }); });
    $('.kit-view-x', dlg).addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    dlg.addEventListener('keydown', function (e) { var b = e.key === 'ArrowRight' ? $('[data-step="1"]', dlg) : e.key === 'ArrowLeft' ? $('[data-step="-1"]', dlg) : null; if (b && !b.hidden && !b.disabled) b.click(); });
  }

  // ---------- Start ----------
  $('.kit-set', root).hidden = false;
  chips.addEventListener('click', function (e) { var b = e.target.closest('.kit-city'); if (b) use(b); });
  var wait = 0, typed = function () {
    clearTimeout(wait);
    wait = setTimeout(function () {
      if (founderEl.value !== root.dataset.founder) { saved.founder = founderEl.value.trim(); store.set('atlas.kit', saved); }
      now.code = now.code || $('.kit-city[aria-pressed=true]', root).dataset.code;
      refresh();
    }, 450);
  };
  [nameEl, founderEl].forEach(function (i) { i.addEventListener('input', typed); });
  if (dateEl) { var d = new Date(); dateEl.value = d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); dateEl.addEventListener('change', refresh); }
  all('[name=paper]', root).forEach(function (r) { if (saved.paper) r.checked = r.value === saved.paper; else if (!/^en-(US|CA)|^es-(MX|US)|^fr-CA/i.test(navigator.language || 'en-US')) r.checked = r.value === 'A4'; r.addEventListener('change', function () { saved.paper = paper(); store.set('atlas.kit', saved); refresh(); }); });
  var link = $('.kit-link', root);
  if (link) link.addEventListener('submit', function (e) {
    e.preventDefault();
    var box = $('input', link), text = box.value.trim(), m = /#city=(\S+)/.exec(text), code = m ? m[1] : text, bad = $('.kit-link-bad', link);
    load().then(function () {
      var got = kit.read(code), ok = got && got.state.cells.some(function (x) { return x.b || x.p; });
      bad.hidden = !!ok;
      if (!ok) return;
      box.value = '';
      var b = chip(kit.art.encode(got.state, got.name), true);
      use(b);
    }).catch(function () { bad.hidden = false; });
  });
  own.slice(0, 12).forEach(function (code) { chip(code); });
  var first = $('.kit-city', chips);
  if (own.length) root.classList.add('has-own');
  // With a city of their own, a visitor sees it at once; without one, the sample's pictures are already on the page.
  var start = function () { use(first, true); };
  if (own.length || making) { if (document.readyState === 'complete') start(); else window.addEventListener('load', start); }
  window.AtlasKit = { load: load, now: function () { return { code: now.code, about: about(), set: now.set }; }, kit: function () { return kit; }, look: function () { return look; }, refresh: refresh };
  document.dispatchEvent(new CustomEvent('kit:ready'));
})();
