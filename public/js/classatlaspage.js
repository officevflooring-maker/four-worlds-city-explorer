// The Class Atlas Kit on screen (build/classatlas.php): the product page /class-atlas/, where a teacher sees the pages with the
// class from their own class map, and the buyer's page (/class-atlas/maker/, shown at /dl/TOKEN/), where make.js adds the PDFs.
// The class is the one of the class map (atlas.class in this browser). Nothing here is ever sent anywhere.
(function () {
  'use strict';
  var root = document.querySelector('[data-atlas]');
  if (!root || root.matches('.kit-maker:not(.is-open)')) return;   // the buyer's page opened without a buyer's link
  var $ = function (s, el) { return (el || document).querySelector(s); }, all = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); };
  var making = root.dataset.atlas === 'make', say = $('[data-say]', root);
  if (!window.ClassAtlas || !window.FoundersKit || !window.fetch || !window.FontFace || !window.Proxy || !root.replaceWith) {
    if (making) say.textContent = 'This browser is too old for the kit. Please open this page on a computer or tablet with a newer one.';
    return;
  }
  var store = {
    get: function (k, d) { try { var v = JSON.parse(localStorage.getItem(k)); return v === null ? d : v; } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };
  var make = function (tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; };
  var later = function () { return new Promise(function (ok) { setTimeout(ok, 0); }); };
  var count = function (n, one, many) { return n + ' ' + (n === 1 ? one : many || one + 's'); };
  var sample = JSON.parse($('#ca-sample').textContent), prefs = store.get('atlas.classkit', {}) || {};
  if (typeof prefs !== 'object') prefs = {};

  // ---------- The kit and the class ----------
  // cls: the class in use, one of the class map's; null: the example. items: its cities, {c: code, n: name, w: who built it}.
  var kit = null, atlas = null, klass = null, pack = null, book = null, cls = null, items = [], cache = {}, set = null, turn = 0, loading = null;
  var load = function () {
    var json = function (u) { return fetch(u).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }); };
    loading = loading || Promise.all([json(root.dataset.src), json(root.dataset.more)]).then(function (d) {
      kit = window.FoundersKit(d[0]); atlas = window.ClassAtlas(kit, d[1]); klass = window.ClassBook(kit.art); pack = window.CityPack && window.CityPack(d[1].ids);
      book = klass.read();
      take(book.list.filter(function (c) { return c.id === book.on; })[0] || (making ? book.list[0] : null) || null);
    });
    loading.catch(function () { loading = null; });
    return loading;
  };
  var take = function (c) {
    cls = c;
    items = c ? c.cities.map(function (x) { return klass.city(x[0], x[1], x[2]); }).filter(Boolean) : [];
  };
  var save = function () {
    if (!cls) return;
    cls.cities = items.map(function (x) { return [x.c, x.n, x.w]; });
    book.on = cls.id;
    klass.write(book);
  };
  var built = function (x) { return x.st.cells.some(function (c) { return c.b || c.p; }); };
  var own = function () { return !!cls && items.some(built); };
  var picked = function (name) { var i = $('[name=' + name + ']:checked', root); return i ? i.value : ''; };
  var about = function () {
    return { name: own() ? cls.name : sample.name, teacher: making ? $('[name=teacher]', root).value.trim() : own() ? '' : sample.teacher, paper: picked('paper') || 'Letter', style: picked('style') || 'color', fold: picked('fold') === '1' };
  };
  var cities = function () { return own() ? items.map(function (x) { return { code: x.c, name: x.n, who: x.w }; }) : sample.cities.map(function (x) { return { code: x[0], name: x[1], who: x[2] }; }); };

  // ---------- The pages ----------
  // data-page="book:city": the first page of a student. "map:whole": the wall map in one piece. "awards:one": one award.
  var pagesOf = function (id) { var p = set.part(id).pages; return p.whole ? [p.whole].concat(p) : p; };
  var pageOf = function (id, q) { var p = set.part(id).pages, x = isNaN(q) ? p[q] : p[+q]; return (typeof x === 'number' ? p[x] : x) || p[0]; };
  var paint = function (t) {
    return all('[data-page]').reduce(function (chain, at) {
      return chain.then(later).then(function () {
        if (t !== turn) return null;
        var q = at.dataset.page.split(':'), page = pageOf(q[0], q[1]);
        return page.before().then(function () {
          if (t !== turn) return;
          var w = at.clientWidth || 260, tall = at.clientHeight || w, shown = Math.min(w, tall * page.w / page.h), cv = kit.preview(page, Math.round(Math.min(900, shown * Math.min(2, window.devicePixelRatio || 1)))), was = $('img,canvas', at);
          page.after();
          cv.setAttribute('role', 'img'); cv.setAttribute('aria-label', (at.dataset.alt || 'A page') + ', ' + set.klass.name);
          if (was) was.replaceWith(cv); else at.append(cv);
        });
      });
    }, Promise.resolve());
  };
  var tell = function () {
    var n = set.klass.list.length;
    if (own()) say.textContent = making ? '' : 'These pages are ' + cls.name + ', ' + count(n, 'city', 'cities') + ' from your class map in this browser.';
    else say.textContent = making ? 'These pages show our example class. They change as soon as you paste your links.' : root.dataset.say;
  };
  var refresh = function () {
    var t = ++turn;
    root.classList.add('is-busy');
    return load().then(function () { return kit.ready(); }).then(function () {
      if (t !== turn) return null;
      set = atlas.open(cities(), Object.assign(about(), { cache: cache }));
      tell();
      if (making) { people(); counts(); }
      document.dispatchEvent(new CustomEvent('atlas:class'));
      return paint(t);
    }).then(function () { if (t === turn) root.classList.remove('is-busy'); }).catch(function (e) {
      if (t !== turn) return;
      if (window.console) console.error(e);
      root.classList.remove('is-busy');
      say.textContent = 'The pages could not be painted. Please check your connection and try again.';
    });
  };

  // ---------- A closer look: one part, page by page ----------
  var dlg = $('.kit-view'), look = { id: '', n: 0 }, seen = 0;
  var showPage = function () {
    var box = $('.kit-view-page', dlg), list = pagesOf(look.id), page = list[look.n], t = ++seen, card = $('[data-part="' + look.id + '"]');
    if (!page) return null;
    $('.kit-view-name', dlg).textContent = card.dataset.name;
    $('.kit-view-n', dlg).textContent = list.length > 1 ? (look.id === 'map' ? (look.n ? 'Sheet ' + look.n + ' of ' + (list.length - 1) : 'All sheets together') : 'Page ' + (look.n + 1) + ' of ' + list.length) : '';
    all('[data-step]', dlg).forEach(function (b) { b.hidden = list.length < 2; b.disabled = look.n + +b.dataset.step < 0 || look.n + +b.dataset.step >= list.length; });
    if (!$('canvas', box)) box.textContent = 'Painting the page…';
    return page.before().then(function () {
      if (t !== seen) return;
      var room = Math.min(1100, box.clientWidth), cv = kit.preview(page, Math.round(Math.min(1500, room * Math.min(2, window.devicePixelRatio || 1))));
      page.after();
      // Before buying, a page seen this large says that it is a preview.
      if (!making) { var c = cv.getContext('2d'), w = cv.width, h = cv.height; c.setTransform(1, 0, 0, 1, 0, 0); c.translate(w / 2, h / 2); c.rotate(-.5); c.font = '700 ' + Math.round(w / 13) + 'px "Kit montserrat"'; c.textAlign = 'center'; c.fillStyle = 'rgba(29,36,51,.13)'; [-.42, 0, .42].forEach(function (d) { c.fillText('Preview', 0, d * h); }); }
      cv.style.aspectRatio = page.w + ' / ' + page.h;
      box.textContent = ''; box.append(cv); box.scrollTop = 0;
    });
  };
  if (dlg && dlg.showModal) {
    all('.kit-look').forEach(function (b) {
      b.disabled = false;
      b.addEventListener('click', function () {
        look = { id: b.closest('[data-part]').dataset.part, n: 0 };
        dlg.showModal();
        $('.kit-view-page', dlg).textContent = 'Painting the page…';
        (set ? Promise.resolve() : load().then(function () { return kit.ready(); }).then(function () { set = set || atlas.open(cities(), Object.assign(about(), { cache: cache })); })).then(showPage).catch(function (e) {
          if (window.console) console.error(e);
          $('.kit-view-page', dlg).textContent = 'The page could not be painted. Please check your connection and try again.';
        });
      });
    });
    all('[data-step]', dlg).forEach(function (b) { b.addEventListener('click', function () { look.n += +b.dataset.step; showPage(); }); });
    $('.kit-view-x', dlg).addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    dlg.addEventListener('close', function () { seen++; $('.kit-view-page', dlg).textContent = ''; });
    dlg.addEventListener('keydown', function (e) { var b = e.key === 'ArrowRight' ? $('[data-step="1"]', dlg) : e.key === 'ArrowLeft' ? $('[data-step="-1"]', dlg) : null; if (b && !b.hidden && !b.disabled) b.click(); });
  }

  // ---------- The buyer's page: the class, its cities and names ----------
  var people = function () {}, counts = function () {
    root.classList.toggle('is-fold', about().fold);
    all('[data-part]', root).forEach(function (li) {
      var p = set.part(li.dataset.part), n = (p.sheets || p.pages).length;
      $('.ca-count', li).textContent = p.sheets ? count(n / 2, 'sheet') + ' of paper, both sides' : count(n, li.dataset.part === 'map' ? 'sheet' : 'page');
    });
  };
  if (making) {
    var nameEl = $('[name=klass]', root), teacherEl = $('[name=teacher]', root), which = $('.ca-which', root), rows = $('.ca-rows', root), listBox = $('.ca-list', root), form = $('.ca-paste', root), area = $('textarea', form), said = $('.ca-said', root), undo = $('.ca-undo', root), was = null, wait = 0;
    var tellWhat = function (words, back) { $('p', said).textContent = words; undo.hidden = !back; said.hidden = !words; };
    // The names for "only one student", in the book and the awards
    people = function () {
      all('.ca-only', root).forEach(function (sel) {
        var had = sel.value;
        while (sel.options.length > 1) sel.remove(1);
        set.klass.list.forEach(function (c) { sel.add(new Option((c.who ? c.who + ': ' : '') + c.name, c.id)); });
        sel.value = had; if (sel.selectedIndex < 0) sel.selectedIndex = 0;
      });
      set.klass.list.forEach(function (c) {
        var li = own() && rows.children[c.src], pic = li && $('canvas', li);
        if (pic && pic.dataset.c !== c.code) set.little(c).then(function (cv) {
          var x = pic.getContext('2d'), k = Math.min(pic.width / cv.width, pic.height / cv.height);
          pic.dataset.c = c.code; x.clearRect(0, 0, pic.width, pic.height); x.imageSmoothingQuality = 'high';
          x.drawImage(cv, (pic.width - cv.width * k) / 2, (pic.height - cv.height * k) / 2, cv.width * k, cv.height * k);
        });
      });
    };
    var soon = function () { clearTimeout(wait); wait = setTimeout(refresh, 500); };
    var drawRows = function () {
      rows.textContent = '';
      items.forEach(function (x, n) {
        var li = make('li'), pic = make('canvas'), city = make('input'), who = make('input'), off = make('button', 'ca-off');
        pic.width = 168; pic.height = 104; pic.setAttribute('aria-hidden', 'true');
        var called = function () { return x.n || (x.w ? x.w + (/s$/i.test(x.w) ? '\u2019' : '\u2019s') + ' City' : 'City ' + (n + 1)); };   // its name on the pages
        var hint = function () { if (!x.n) city.placeholder = called(); };
        city.value = x.n; who.value = x.w; city.maxLength = who.maxLength = 32; who.placeholder = 'Student'; hint();
        city.setAttribute('aria-label', 'Name of city ' + (n + 1)); who.setAttribute('aria-label', 'Student who built city ' + (n + 1));
        city.autocomplete = who.autocomplete = 'off';
        city.addEventListener('input', function () { x.n = klass.clean(city.value); hint(); save(); soon(); });
        who.addEventListener('input', function () { x.w = klass.clean(who.value); hint(); save(); soon(); });
        off.type = 'button'; off.setAttribute('aria-label', 'Take out ' + called()); off.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';
        off.addEventListener('click', function () { was = items.slice(); items.splice(items.indexOf(x), 1); changed(called() + ' is out.', true); });
        li.append(pic, who, city, off);
        if (!built(x)) { li.className = 'is-empty'; li.append(make('small', '', 'Nothing is built here yet, so it gets no page.')); }
        rows.append(li);
      });
      listBox.hidden = !items.length;
      $('.ca-n', root).textContent = count(items.length, 'city', 'cities');
    };
    var drawClasses = function () {
      which.textContent = '';
      book.list.forEach(function (c) { which.add(new Option(c.name || 'Class ' + c.id, c.id)); });
      which.closest('label').hidden = book.list.length < 2;
      if (cls) which.value = cls.id;
      nameEl.value = cls ? cls.name : '';
    };
    var changed = function (words, back) { save(); drawClasses(); drawRows(); tellWhat(words || '', back); return refresh(); };
    // Links, from a paste or the box. A link of the whole class (class map, "Copy class link") brings all its cities at once.
    var add = function (found, text) {
      var link = /#class=([A-Za-z0-9_-]+)/.exec(text || ''), whole = link && pack && pack.unpack(link[1]), bad = 0, fresh = [], did, words = [];
      if (whole) found = whole.codes.map(function (c) { return { code: c, who: '' }; });
      found.forEach(function (f) { var c = f.code && klass.city(f.code, '', f.who); if (c) fresh.push(c); else bad++; });
      if (!fresh.length) return tellWhat(found.length ? 'There is no city in ' + (found.length === 1 ? 'that link' : 'those links') + '. Students press Copy link in City Builder and send what they get.' : 'There is no city link in this text. Copy the whole page or chat with the links and paste it here.');
      was = items.slice();
      if (!cls) take(klass.add(book, nameEl.value.trim() || whole && klass.clean(whole.name) || ''));
      if (whole && whole.name && cls.name === 'Class ' + cls.id) cls.name = klass.clean(whole.name) || cls.name;
      did = klass.merge(items, fresh);
      if (did.fresh) words.push(count(did.fresh, 'city', 'cities') + ' added.');
      if (did.changed) words.push(count(did.changed, 'city', 'cities') + ' changed.');
      if (!did.fresh && !did.changed && did.same) words.push('You have ' + (did.same === 1 ? 'this city' : 'these cities') + ' already.');
      if (did.more) words.push('A class holds up to ' + klass.MOST + ', so ' + did.more + ' did not fit.');
      if (bad) words.push(count(bad, 'link has', 'links have') + ' no city in ' + (bad === 1 ? 'it.' : 'them.'));
      area.value = '';
      return changed(words.join(' '), !!(did.fresh || did.changed));
    };
    area.addEventListener('paste', function (e) {
      if (!klass || /#class=/.test(e.clipboardData && e.clipboardData.getData('text/plain') || '')) return;
      var found = klass.pasted(e);
      if (found) { e.preventDefault(); add(found); }
    });
    form.addEventListener('submit', function (e) { e.preventDefault(); load().then(function () { add(klass.links(area.value), area.value); }); });
    undo.addEventListener('click', function () { if (was) { items = was; was = null; changed('It is back as it was.'); } });
    which.addEventListener('change', function () { take(book.list.filter(function (c) { return c.id === +which.value; })[0] || null); changed(); });
    $('.ca-new', root).addEventListener('click', function () { take(klass.add(book, '')); changed('A new class. Type its name and paste the links.'); nameEl.value = ''; nameEl.focus(); });
    nameEl.addEventListener('input', function () { if (!cls) take(klass.add(book, '')); cls.name = klass.clean(nameEl.value) || 'Class ' + cls.id; save(); soon(); });
    teacherEl.value = typeof prefs.teacher === 'string' ? prefs.teacher : '';
    teacherEl.addEventListener('input', function () { prefs.teacher = teacherEl.value.trim(); store.set('atlas.classkit', prefs); soon(); });
    ['paper', 'style', 'fold'].forEach(function (k) {
      all('[name=' + k + ']', root).forEach(function (r) {
        if (prefs[k]) r.checked = r.value === prefs[k]; else if (k === 'paper' && !/^en-(US|CA)|^es-(MX|US)|^fr-CA/i.test(navigator.language || 'en-US')) r.checked = r.value === 'A4';
        r.addEventListener('change', function () { prefs[k] = r.value; store.set('atlas.classkit', prefs); refresh(); });
      });
    });
  }

  // ---------- Start ----------
  var start = function () { if (making) load().then(function () { drawClasses(); drawRows(); }).catch(function () {}).then(refresh); else refresh(); };
  // With a class of their own, a teacher sees it at once; without one, the example's pictures are already on the page.
  if (making || (store.get('atlas.class', {}) || {}).on > 0) { if (document.readyState === 'complete') start(); else window.addEventListener('load', start); }
  window.AtlasClass = { refresh: refresh, now: function () { return { cities: cities(), about: about(), set: set }; }, kit: function () { return kit; }, atlas: function () { return atlas; }, look: function () { return look; } };
  document.dispatchEvent(new CustomEvent('atlas:ready'));
})();
