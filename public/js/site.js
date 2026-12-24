// Small progressive enhancements. Every page works without this file.
(function () {
  'use strict';

  // Kept in this browser only (passport stamps): never sent anywhere.
  var store = {
    get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };
  var NAMES = { egypt: 'Ancient Egypt', roman: 'Ancient Rome', medieval: 'the Medieval Kingdom', modern: 'the Modern Town', green: 'the Green World', future: 'the Robotic Future', heaven: 'the Heavenly City' };
  var norm = function (s) { return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim(); };
  var make = function (tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; };

  // Phone menu: on small screens the navigation folds behind a Menu button.
  var header = document.querySelector('.site-header');
  var menuBtn = header && header.querySelector('.menu-btn');
  if (menuBtn) {
    menuBtn.hidden = false;
    header.classList.add('has-menu');
    var setMenu = function (open) { header.classList.toggle('menu-open', open); menuBtn.setAttribute('aria-expanded', String(open)); };
    menuBtn.addEventListener('click', function () { setMenu(!header.classList.contains('menu-open')); });
    header.addEventListener('keydown', function (e) { if (e.key === 'Escape' && header.classList.contains('menu-open')) { setMenu(false); menuBtn.focus(); } });
  }

  // ---------- Search: a box over the page (header button or the / key), using /data/search.json ----------
  var index = null;
  var loadIndex = function () {
    if (!index) index = fetch('/data/search.json').then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
    index.catch(function () { index = null; });
    return index;
  };
  // Every word typed must start a word somewhere; matches in the name count most.
  var findAll = function (data, q) {
    var words = norm(q).split(' ').filter(Boolean);
    var out = [];
    if (!words.length) return out;
    data.items.forEach(function (it) {
      if (it._n === undefined) { it._n = ' ' + norm(it.n); it._k = ' ' + norm(it.y + ' ' + (it.w ? data.worlds[it.w] : '') + ' ' + it.k); it._d = ' ' + norm(it.d); }
      var score = 0;
      for (var i = 0; i < words.length; i++) {
        var t = ' ' + words[i];
        if (it._n.indexOf(t) === 0) score += 12;
        else if (it._n.indexOf(t) > -1) score += 8;
        else if (it._k.indexOf(t) > -1) score += 3;
        else if (it._d.indexOf(t) > -1) score += 1;
        else return;
      }
      if (it.y === 'Place' || it.y === 'Vehicle' || it.y === 'World') score += 1;
      out.push([score, it]);
    });
    out.sort(function (a, b) { return b[0] - a[0] || a[1].n.localeCompare(b[1].n); });
    return out.map(function (x) { return x[1]; });
  };
  var surprise = function () {
    loadIndex().then(function (data) {
      var pool = data.items.filter(function (it) { return it.y === 'Place' || it.y === 'Vehicle'; });
      location.href = pool[Math.floor(Math.random() * pool.length)].u;
    }).catch(function () { location.href = '/search/'; });
  };
  document.querySelectorAll('[data-surprise]').forEach(function (b) { b.hidden = false; b.addEventListener('click', surprise); });

  // When a search finds nothing: a few words that always find something, as buttons that search for them.
  var TRY_WORDS = ['pyramid', 'aqueduct', 'castle', 'library', 'Mars', 'garden', 'chariot', 'market'];
  var tryWords = function (tag, go) {
    var box = make(tag, 'try-words', 'Popular: ');
    TRY_WORDS.forEach(function (w) {
      var b = make('button', 'chip', w); b.type = 'button';
      b.addEventListener('click', function () { go(w); });
      box.append(b, ' ');
    });
    return box;
  };

  var dlg = null;
  var buildSearch = function () {
    var d = make('dialog', 'search-dlg');
    d.setAttribute('aria-label', 'Search the site');
    d.innerHTML = '<div class="sd-box"><div class="sd-top"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="2.4"/><path d="m15.5 15.5 5 5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>'
      + '<label class="sr-only" for="sd-q">Search the site</label><input id="sd-q" type="search" placeholder="Search buildings, people, tours\u2026" autocomplete="off" spellcheck="false">'
      + '<button type="button" class="sd-close">Close</button></div><p class="sr-only sd-status" aria-live="polite"></p><ul class="sd-results"></ul>'
      + '<div class="sd-foot"><button type="button" class="linkish sd-surprise">Surprise me</button><a href="/search/">Everything from A to Z</a></div></div>';
    document.body.appendChild(d);
    var input = d.querySelector('input'), list = d.querySelector('.sd-results'), status = d.querySelector('.sd-status');
    var draw = function () {
      loadIndex().then(function (data) {
        var q = input.value;
        var found = q.trim() ? findAll(data, q) : data.items.filter(function (it) { return it.y === 'World' || it.y === 'Activity'; });
        list.innerHTML = '';
        if (!q.trim()) list.appendChild(make('li', 'sd-label', 'Start with a world or an activity'));
        found.slice(0, 12).forEach(function (it) {
          var a = make('a'); a.href = it.u;
          if (it.w) a.className = 'world-' + it.w;
          var art = make('span', 'sd-art');
          if (it.t) { var im = make('img'); im.src = it.t; im.alt = ''; art.appendChild(im); } else { art.classList.add('sd-icon'); art.textContent = it.y.charAt(0); }
          var tx = make('span', 'sd-text');
          tx.append(make('span', 'sd-name', it.n), make('span', 'sd-meta', it.y + (it.w ? ' \u00b7 ' + data.worlds[it.w] : '')), make('span', 'sd-desc', it.d));
          a.append(art, tx);
          var li = make('li'); li.appendChild(a); list.appendChild(li);
        });
        if (q.trim() && !found.length) {
          var none = make('li', 'sd-none', 'Nothing found for \u201c' + q.trim() + '\u201d. Try another word, or ');
          var all = make('a', '', 'see everything from A to Z'); all.href = '/search/?q=' + encodeURIComponent(q.trim());
          none.append(all, '.'); list.appendChild(none);
          list.appendChild(tryWords('li', function (w) { input.value = w; draw(); input.focus(); }));
        }
        status.textContent = q.trim() ? (found.length ? found.length + ' found' : 'Nothing found') : '';
      }).catch(function () {
        list.innerHTML = '';
        var li = make('li', 'sd-none', 'Search could not load. ');
        var all = make('a', '', 'See every page from A to Z'); all.href = '/search/';
        li.appendChild(all); list.appendChild(li);
      });
    };
    input.addEventListener('input', draw);
    var links = function () { return Array.prototype.slice.call(list.querySelectorAll('a')); };
    d.addEventListener('keydown', function (e) {
      var ls = links(), at = ls.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); if (ls.length) ls[Math.min(ls.length - 1, at + 1)].focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); if (at <= 0) input.focus(); else ls[at - 1].focus(); }
      else if (e.key === 'Enter' && document.activeElement === input && ls.length) { e.preventDefault(); ls[0].click(); }
    });
    list.addEventListener('click', function (e) { if (e.target.closest('a')) d.close(); });
    d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
    d.querySelector('.sd-close').addEventListener('click', function () { d.close(); });
    d.querySelector('.sd-surprise').addEventListener('click', surprise);
    d._draw = draw;
    return d;
  };
  var openSearch = function () {
    var box = document.getElementById('sp-q');
    if (box) { box.focus(); box.select(); return; }
    if (!dlg) dlg = buildSearch();
    if (!dlg.open) dlg.showModal();
    var input = dlg.querySelector('input');
    input.focus(); input.select();
    dlg._draw();
  };
  if (typeof HTMLDialogElement === 'function') {
    document.querySelectorAll('.hdr-search').forEach(function (a) {
      a.addEventListener('click', function (e) { if (e.ctrlKey || e.metaKey || e.shiftKey) return; e.preventDefault(); openSearch(); });
    });
    document.addEventListener('keydown', function (e) {
      var t = document.activeElement;
      if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey || (t && (/^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName) || t.isContentEditable))) return;
      if (document.querySelector('dialog[open]')) return;
      e.preventDefault(); openSearch();
    });
  }

  // Search page and glossary: filter the A to Z list as you type (?q= fills the box).
  var spq = document.getElementById('sp-q') || document.querySelector('.az-filter');
  if (spq) {
    spq.disabled = false;
    var rows = Array.prototype.slice.call(document.querySelectorAll('.az-all [data-s]'));
    rows.forEach(function (li) { li._s = ' ' + li.getAttribute('data-s'); });
    var secs = Array.prototype.slice.call(document.querySelectorAll('.az-sec'));
    var jumps = Array.prototype.slice.call(document.querySelectorAll('.az-jump a'));
    var spCount = document.querySelector('.sp-count'), noun = spq.getAttribute('data-noun') || 'page';
    var filter = function () {
      var words = norm(spq.value).split(' ').filter(Boolean);
      var n = 0;
      rows.forEach(function (li) {
        var on = words.every(function (w) { return li._s.indexOf(' ' + w) > -1; });
        li.hidden = !on;
        if (on) n++;
      });
      secs.forEach(function (s) { s.hidden = !s.querySelector('[data-s]:not([hidden])'); });
      // a letter with nothing left is greyed, not removed, so the letter grid keeps its shape
      jumps.forEach(function (a) { var off = document.getElementById(a.getAttribute('href').slice(1)).hidden; a.classList.toggle('az-dim', off); if (off) a.setAttribute('aria-disabled', 'true'); else a.removeAttribute('aria-disabled'); });
      spCount.textContent = words.length ? (n ? n + ' ' + noun + (n === 1 ? '' : 's') + ' found' : 'Nothing found. Try another word.') : '';
      if (words.length && !n) spCount.appendChild(tryWords('span', function (w) { spq.value = w; filter(); spq.focus(); }));
      try { history.replaceState(null, '', words.length ? '?q=' + encodeURIComponent(spq.value.trim()) : location.pathname); } catch (e) {}
    };
    spq.addEventListener('input', filter);
    var q0 = new URLSearchParams(location.search).get('q');
    if (q0) { spq.value = q0; filter(); }
  }

  // ---------- Passport: a stamp for every place page opened ----------
  var PP = 'atlas.passport';
  var stamps = store.get(PP, {});
  if (!stamps || typeof stamps !== 'object') stamps = {};
  // The Elven Green World became the Green World: carry old stamps, badges and scores over to the new names.
  if (Object.keys(stamps).some(function (k) { return k.indexOf('elven/') === 0; })) {
    var renamed = { 'crystal-tower': 'firefly-tower', 'crystal-waterfall': 'waterfall-tower', 'crystal-fountain': 'wetland-fountain', 'elven-palace': 'forest-palace' };
    Object.keys(stamps).forEach(function (k) {
      if (k.indexOf('elven/') !== 0) return;
      var s = k.slice(6);
      if (s !== 'beetle-rider') stamps['green/' + (renamed[s] || s)] = stamps[k];
      delete stamps[k];
    });
    store.set(PP, stamps);
    ['atlas.badges', 'atlas.hunt'].forEach(function (k) {
      var o = store.get(k, null);
      if (o && o.elven !== undefined) { o.green = o.elven; delete o.elven; store.set(k, o); }
    });
  }
  var totals = {};
  (document.documentElement.getAttribute('data-pp-totals') || '').split(' ').forEach(function (p) { var kv = p.split(':'); if (kv[1]) totals[kv[0]] = Number(kv[1]); });
  var visited = function (w) { var n = 0; for (var k in stamps) if (k.indexOf(w + '/') === 0) n++; return Math.min(n, totals[w] || n); };
  var bar = function (n, t) { var b = make('span', 'pp-mini'), f = make('span'); f.style.width = Math.round(n / t * 100) + '%'; b.appendChild(f); return b; };
  var ppNote = null, ppNew = false;   // the stamp note on a place page, for the passport pet below
  var here = location.pathname.match(/^\/worlds\/(egypt|roman|medieval|modern|green|future|heaven)\/([a-z0-9-]+)\/$/);
  if (here && document.body.classList.contains('building')) {
    var hw = here[1], key = hw + '/' + here[2], isNew = !stamps[key];
    stamps[key] = Date.now();
    store.set(PP, stamps);
    var got = visited(hw), all = totals[hw];
    var note = make('p', 'pp-note');
    var check = make('span', 'pp-check', '\u2713'); check.setAttribute('aria-hidden', 'true');
    var msg = got >= all ? [(isNew ? ' New stamp! You have seen all of ' : ' You have seen all of ') + NAMES[hw] + '. ']
      : [(isNew ? ' New stamp: ' : ' Stamp: ') + got + ' of ' + all, make('span', 'b-long', ' in ' + NAMES[hw]), '. '];   // phones leave out the world's name
    var ppLink = make('a', '', 'Your passport'); ppLink.href = '/play/passport/';
    note.append(check); note.append.apply(note, msg); note.append(ppLink);
    var facts = document.querySelector('.b-intro .facts');
    if (facts) facts.after(note);
    ppNote = note; ppNew = isNew;
  }
  // Mark visited places on cards, then show progress where it helps.
  document.querySelectorAll('[data-pp]').forEach(function (el) {
    if (!stamps[el.getAttribute('data-pp')]) return;
    el.classList.add('got');
    var a = el.querySelector('a');
    if (a) a.appendChild(make('span', 'sr-only', ' (visited)'));
  });
  var worldHere = location.pathname.match(/^\/worlds\/(egypt|roman|medieval|modern|green|future|heaven)\/$/);
  var dirH = document.getElementById('dir-h');
  if (worldHere && dirH && visited(worldHere[1])) {
    var ww = worldHere[1], p = make('p', 'pp-progress');
    var pl = make('a', '', 'See your passport'); pl.href = '/play/passport/';
    p.append(bar(visited(ww), totals[ww]), 'You have visited ' + visited(ww) + ' of ' + totals[ww] + ' places and vehicles. ', pl);
    dirH.after(p);
  }
  document.querySelectorAll('.wcard[data-world]').forEach(function (card) {
    var w = card.getAttribute('data-world'), n = visited(w);
    if (!n) return;
    var p = make('p', 'wcard-pp');
    p.append(bar(n, totals[w]), n + ' of ' + totals[w] + ' visited');
    card.querySelector('.wcard-go').before(p);
  });

  // ---------- Passport pet: one of the Life RPG game's pets, picked on the passport page ----------
  // It's a baby until 20 stamps, young until 60, then grown. Kept in this browser only.
  var PETS = { dog: 'puppy', cat: 'kitten', lamb: 'lamb', horse: 'pony', robodog: 'robo pup', fox: 'desert fox' };
  var GROW = [['baby', 'Baby', 0], ['young', 'Young', 20], ['grown', 'Grown', 60]];
  var pet = store.get('atlas.pet', null);
  if (pet && !PETS[pet.kind]) pet = null;
  var petAge = function (n) { var a = 0; GROW.forEach(function (g, i) { if (n >= g[2]) a = i; }); return a; };
  var petSrc = function (kind, a, size) { return '/assets/pets/' + kind + '-' + GROW[a][0] + '-' + size + '.webp'; };
  var stampCount = function () { var n = 0; Object.keys(NAMES).forEach(function (w) { n += visited(w); }); return n; };   // as the passport counts them
  if (pet && ppNote) {
    var n = stampCount(), a = petAge(n), pi = make('img', 'pp-pet-pic');
    pi.src = petSrc(pet.kind, a, 256); pi.alt = '';
    ppNote.prepend(pi);
    ppNote.classList.add('has-pet');
    if (ppNew && a && n === GROW[a][2]) ppNote.insertBefore(document.createTextNode('Your ' + PETS[pet.kind] + ' grew up! It is ' + GROW[a][1].toLowerCase() + ' now. '), ppNote.lastChild);
  }

  // ---------- Badges: earned by exploring and playing (passport page), with a note when one is new ----------
  // Change THUMBS_V when a badge's thumbnail is redrawn, so browsers drop their 30-day copy.
  var THUMBS_V = '20261207';
  var BADGES = [
    ['first', 'First stamp', 'Open any place page.', 'modern/people-3'],
    ['traveler', 'World traveler', 'Visit a place in all seven worlds.', 'roman/chariot'],
    ['egypt', 'Nile explorer', 'Visit every place in Ancient Egypt.', 'egypt/pyramid'],
    ['roman', 'Rome explorer', 'Visit every place in Ancient Rome.', 'roman/amphitheater'],
    ['medieval', 'Castle explorer', 'Visit every place in the Medieval Kingdom.', 'medieval/royal-castle'],
    ['modern', 'Town explorer', 'Visit every place in the Modern Town.', 'modern/mixed-use-building'],
    ['green', 'Forest explorer', 'Visit every place in the Green World.', 'green/treetop-village'],
    ['future', 'Space explorer', 'Visit every place in the Robotic Future.', 'future/greenhouse-dome'],
    ['heaven', 'Cloud explorer', 'Visit every place in the Heavenly City.', 'heaven/pearl-gate'],
    ['planner', 'City planner', 'Build a city that meets all ten needs.', 'modern/tower-crane'],
    ['challenge', 'Challenge champion', 'Finish a city builder challenge.', 'roman/triumphal-arch'],
    ['quiz', 'Quiz whiz', 'Score 10 out of 10 in any quiz.', 'roman/library'],
    ['hunt', 'Map hunter', 'Finish a map hunt.', 'green/canopy-walkway'],
    ['memory', 'Memory master', 'Find all the pairs in memory match.', 'green/tree-library'],
    ['words', 'Word finder', 'Find every word in a word search.', 'modern/public-library'],
    ['sort', 'Speedy sorter', 'Sort 15 pictures in one game of World sort.', 'future/hover-car'],
    ['shadows', 'Shadow spotter', 'Score 8 or more in Shadow match.', 'egypt/sphinx'],
    ['zoom', 'Sharp eyes', 'Score 20 points or more in Zoom detective.', 'green/domed-observatory'],
    ['odd', 'Odd one finder', 'Get all ten right in Odd one out.', 'green/mushroom-cottage'],
    ['puzzle', 'Puzzle master', 'Finish a picture puzzle.', 'roman/pantheon']
  ];
  var earned = function () {
    var done = store.get('atlas.done', {}) || {}, got = {}, worldsSeen = 0;
    Object.keys(NAMES).forEach(function (w) {
      var n = visited(w);
      if (n) worldsSeen++;
      if (totals[w] && n >= totals[w]) got[w] = 1;
    });
    if (Object.keys(stamps).length) got.first = 1;
    if (worldsSeen === Object.keys(NAMES).length) got.traveler = 1;
    ['planner', 'challenge', 'quiz', 'hunt', 'memory', 'words', 'sort', 'shadows', 'zoom', 'odd', 'puzzle'].forEach(function (k) { if (done[k]) got[k] = 1; });
    return got;
  };
  var toastList = [], toastTimer = 0;
  var showToast = function (list) {
    var old = document.querySelector('.toast');
    if (old) old.remove(); else toastList = [];
    clearTimeout(toastTimer);
    list = toastList = toastList.concat(list);
    var names = list.map(function (b) { return b[1]; });
    var t = make('div', 'toast');
    t.setAttribute('role', 'status');
    var im = make('img');
    im.src = '/assets/thumbs/' + list[0][3] + '.webp?v=' + THUMBS_V; im.alt = '';
    var tx = make('p', '', list.length === 1 ? 'New badge: ' + names[0] + '!' : 'New badges: ' + names.slice(0, -1).join(', ') + ' and ' + names[names.length - 1] + '!');
    var a = make('a', '', 'See your badges');
    a.href = '/play/passport/#badges-h';
    tx.append(' ', a);
    var x = make('button', 'toast-x', '\u00d7');
    x.type = 'button';
    x.setAttribute('aria-label', 'Close');
    x.addEventListener('click', function () { t.remove(); });
    t.append(im, tx, x);
    document.body.appendChild(t);
    toastTimer = setTimeout(function () { t.classList.add('toast-out'); setTimeout(function () { t.remove(); }, 400); }, matchMedia('(max-width: 640px)').matches ? 5000 : 8000);
  };
  window.atlasBadges = function (onLoad) {
    stamps = store.get(PP, {}) || {};
    var got = earned(), seen = store.get('atlas.badges', {}) || {};
    var fresh = BADGES.filter(function (b) { return got[b[0]] && !seen[b[0]]; });
    if (fresh.length) {
      fresh.forEach(function (b) { seen[b[0]] = 1; });
      store.set('atlas.badges', seen);
      // a badge earned by opening the page waits a moment, so it doesn't cover the page as it opens
      if (onLoad) setTimeout(function () { showToast(fresh); }, 3500); else showToast(fresh);
    }
  };
  window.atlasBadges(true);
  // The passport page's own script (public/js/passport.js) shows all of this.
  window.atlasPassport = {
    store: store, make: make, names: NAMES, totals: totals, visited: visited, stamps: function () { stamps = store.get(PP, {}) || {}; return stamps; },
    badges: BADGES, earned: earned, thumbsV: THUMBS_V, pets: PETS, grow: GROW, petAge: petAge, petSrc: petSrc, stampCount: stampCount
  };

  // Question bank: a question of the day (the same for everyone on a given day), and another on request.
  var qotd = document.querySelector('.qotd');
  if (qotd) {
    var qs = Array.prototype.slice.call(document.querySelectorAll('.qb-list li'));
    var showQ = function (li) {
      var a = li.querySelector('a');
      qotd.querySelector('.qotd-q').textContent = li.querySelector('.qb-q').textContent;
      var from = qotd.querySelector('.qotd-from a');
      from.href = a.getAttribute('href');
      from.textContent = a.textContent;
    };
    if (qs.length) {
      showQ(qs[Math.floor(Date.now() / 864e5) % qs.length]);
      var more = qotd.querySelector('.qotd-next');
      more.hidden = false;
      more.addEventListener('click', function () { showQ(qs[Math.floor(Math.random() * qs.length)]); });
    }
  }

  // Prints once these pictures are here (after 4 seconds at the latest), so none is missing on paper.
  function printWith(pics) {
    var wait = Array.prototype.filter.call(pics, function (i) { return !i.complete && !i.closest('.shop-promo, .b-more, [hidden]'); });
    var left = wait.length, go = function () { if (left < 0) return; left = -1; window.print(); };
    if (!left) return go();
    wait.forEach(function (i) {
      i.onload = i.onerror = function () { if (--left === 0) go(); };
      i.loading = 'eager';
    });
    setTimeout(go, 4000);
  }

  // Worksheets: print the sheet alone, or with its answer key on a new page.
  document.querySelectorAll('.js-print-sheet').forEach(function (b) {
    b.hidden = false;
    b.addEventListener('click', function () {
      var withKey = b.getAttribute('data-key') === '1', box = document.querySelector('.sheet-key-box');
      document.body.classList.toggle('print-key', withKey);
      if (withKey && box) box.open = true;
      printWith(document.querySelectorAll(withKey ? '.sheet img' : '.sheet:not(.sheet-key) img'));
    });
  });
  window.addEventListener('afterprint', function () { document.body.classList.remove('print-key'); });

  // Print buttons.
  document.querySelectorAll('.js-print').forEach(function (b) {
    b.addEventListener('click', function () { printWith(document.querySelectorAll('main img[loading="lazy"]')); });
  });

  // City map: zoom, drag to pan, full screen, names, a group to light up, and a card that says what you point at.
  document.querySelectorAll('[data-map]').forEach(function (shell) {
    var view = shell.querySelector('.map-view');
    var map = shell.querySelector('.city');
    var info = shell.querySelector('.map-info');
    var empty = info.innerHTML;
    var tiles = Array.prototype.slice.call(map.querySelectorAll('.tile[data-name]'));
    var levels = view.clientWidth < 640 ? [1, 2, 3] : [1, 1.5, 2, 2.75];
    var z = 0;
    shell.querySelector('.map-tools').hidden = false;

    // The page loads small pictures. Drawn bigger, a picture may need its next size (never the biggest file).
    var sharpen = function () {
      var dpr = window.devicePixelRatio || 1;
      map.querySelectorAll('.tile:not(.paces) img[sizes]').forEach(function (i) {
        var box = i.clientWidth || i.closest('.tile').clientWidth;                          // a vehicle hides one of its two sides
        var w = Math.ceil(Math.min(box * .85, i.getAttribute('width') / dpr));              // a little soft beats a second download
        if (w > (i.drawn || 0)) { i.drawn = w; i.sizes = w + 'px'; }
      });
      if (map.clientWidth * dpr > 2400) ['--tex', '--roadtex'].forEach(function (p) { map.style.setProperty(p, map.style.getPropertyValue(p).replace(/-256\.webp[^)"']*/, '.webp')); });
    };
    var setZoom = function (n) {
      var cx = (view.scrollLeft + view.clientWidth / 2) / view.scrollWidth;
      var cy = (view.scrollTop + view.clientHeight / 2) / view.scrollHeight;
      z = Math.max(0, Math.min(levels.length - 1, n));
      view.style.setProperty('--zoom', levels[z]);
      view.classList.toggle('zoomed', z > 0);
      view.parentNode.classList.toggle('zoomed-in', z > 0);
      if (z) sharpen();
      view.scrollLeft = cx * view.scrollWidth - view.clientWidth / 2;
      view.scrollTop = cy * view.scrollHeight - view.clientHeight / 2;
    };
    shell.querySelector('.zoom').addEventListener('click', function (e) {
      var b = e.target.closest('[data-zoom]');
      if (!b) return;
      var d = Number(b.dataset.zoom);
      setZoom(d === 0 ? 0 : z + d);
    });
    // The map opens showing the whole city on every screen; the + button zooms in.

    // Drag to pan with a mouse (touch screens scroll natively).
    var drag = null;
    var moved = false;
    view.addEventListener('pointerdown', function (e) {
      if (e.pointerType !== 'mouse' || z === 0 || e.button !== 0) return;
      drag = { x: e.clientX, y: e.clientY, l: view.scrollLeft, t: view.scrollTop };
      moved = false;
    });
    window.addEventListener('pointermove', function (e) {
      if (!drag) return;
      var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
      if (!moved && Math.abs(dx) + Math.abs(dy) < 6) return;
      moved = true;
      view.classList.add('dragging');
      view.scrollLeft = drag.l - dx;
      view.scrollTop = drag.t - dy;
    });
    window.addEventListener('pointerup', function () { drag = null; view.classList.remove('dragging'); });
    view.addEventListener('click', function (e) { if (moved) { e.preventDefault(); moved = false; } }, true);

    // Full screen.
    var fs = shell.querySelector('.map-full');
    if (shell.requestFullscreen) {
      fs.hidden = false;
      fs.addEventListener('click', function () {
        if (document.fullscreenElement) document.exitFullscreen();
        else shell.requestFullscreen().catch(function () {});
      });
      document.addEventListener('fullscreenchange', function () {
        fs.textContent = document.fullscreenElement === shell ? 'Exit full screen' : 'Full screen';
        sharpen();
      });
    }

    // Names stand above the whole city, so no building in front covers them. A small map zooms in to make room for them.
    var names = make('div', 'city-names'), zoomedForNames = false;
    names.setAttribute('aria-hidden', 'true');
    tiles.forEach(function (t) {
      if (t.classList.contains('decor')) return;
      var s = make('span', '', t.dataset.name);
      ['--i', '--j'].forEach(function (p) { s.style.setProperty(p, t.style.getPropertyValue(p)); });
      s.dataset.cat = t.dataset.cat;
      names.append(s);
    });
    map.append(names);
    var toggle = document.getElementById('show-labels');
    toggle.checked = false;
    toggle.addEventListener('change', function () {
      map.classList.toggle('show-labels', toggle.checked);
      if (toggle.checked && map.clientWidth < 700) { zoomedForNames = true; setZoom(1); }
      else if (!toggle.checked && zoomedForNames) { zoomedForNames = false; setZoom(0); }
    });

    // The card: what the pointer or the keyboard is on.
    var shows = null, pic = function (tile) { var i = tile.querySelector('img'); return i.currentSrc || i.src; };
    var describe = function (tile) {
      if (map.classList.contains('hunting') || shows === tile) return;
      var card = make('div', 'mi'), box = make('div'), img = make('img'), go = make('p', 'mi-go'), link = make('a', '', 'Open page');
      shows = tile;
      img.src = pic(tile); img.alt = '';
      link.href = tile.querySelector('a').href;
      go.append(link);
      box.append(make('p', 'mi-cat', tile.dataset.catname), make('p', 'mi-name', tile.dataset.name), make('p', '', tile.dataset.sum), go);
      card.append(img, box);
      info.replaceChildren(card);
    };
    tiles.forEach(function (t) {
      // People and vehicles move: only a pointer that moves too points at them, not one they pass by.
      t.addEventListener(t.classList.contains('decor') ? 'mousemove' : 'mouseenter', function () { describe(t); });
      t.addEventListener('focusin', function () { describe(t); });
    });
    // On a touch screen the places are small: the first tap lights one up and says what it is, a second one opens it.
    var touch = false;
    map.addEventListener('pointerdown', function (e) { touch = e.pointerType === 'touch'; });
    map.addEventListener('click', function (e) {
      if (!touch || map.classList.contains('hunting')) return;
      var t = e.target.closest('.tile[data-name]');
      if (!t || t.classList.contains('found')) return;
      e.preventDefault();
      tiles.forEach(function (o) { o.classList.toggle('found', o === t); });
      describe(t);
    });

    // Light up one group.
    var pick = shell.querySelector('.map-pick');
    pick.value = '';
    // The card shows the lit-up places as small pictures; pointing at one makes it glow on the map.
    var showGroup = function () {
      var list = make('ul', 'mi-group');
      tiles.forEach(function (t) {
        if (!t.classList.contains('on')) return;
        var li = make('li'), a = make('a'), im = make('img');
        im.src = pic(t); im.alt = '';
        a.href = t.querySelector('a').href;
        a.append(im, make('span', '', t.dataset.name));
        a.addEventListener('mouseenter', function () { t.classList.add('found'); });
        a.addEventListener('mouseleave', function () { t.classList.remove('found'); });
        li.append(a);
        list.append(li);
      });
      if (list.children.length > 6 || list.children.length === 4) list.classList.add('four');
      shows = null;
      info.replaceChildren(make('p', 'mi-cat', pick.options[pick.selectedIndex].text), list);
    };
    pick.addEventListener('change', function () {
      var f = pick.value;
      pick.options[0].text = f ? 'Everything' : 'Light up a group';
      map.classList.toggle('filtering', !!f);
      tiles.forEach(function (t) { t.classList.toggle('on', !!f && t.dataset.cat === f); t.classList.remove('found'); });
      Array.prototype.forEach.call(names.children, function (s) { s.classList.toggle('on', !!f && s.dataset.cat === f); });
      if (f) showGroup(); else { shows = null; info.innerHTML = empty; }
    });
    view.addEventListener('mouseleave', function () { if (pick.value) showGroup(); });

    // "Find it on the map" links from the place pages (#find-{page}): show that place, glowing, and say what it is.
    var find = function () {
      var m = /^#find-([a-z0-9-]+)$/.exec(location.hash);
      if (!m) return;
      var tile = null;
      tiles.forEach(function (t) {
        t.classList.remove('found');
        var a = t.querySelector('a');
        // a place or vehicle (/worlds/egypt/chariot/) or a person (/worlds/egypt/people/#people-2)
        if (a && new RegExp('(/' + m[1] + '/|#' + m[1] + ')$').test(a.getAttribute('href'))) tile = t;
      });
      if (!tile) return;
      tile.classList.add('found');
      describe(tile);
      shell.scrollIntoView({ block: 'start' });
      // A zoomed-in map (phones) scrolls the place to the middle of the view.
      var r = tile.getBoundingClientRect(), v = view.getBoundingClientRect();
      view.scrollLeft += r.left + r.width / 2 - v.left - v.width / 2;
      view.scrollTop += r.top + r.height / 2 - v.top - v.height / 2;
      tile.querySelector('a').focus({ preventScroll: true });
    };
    // After the pictures above the map have loaded, so it scrolls to the right place.
    if (document.readyState === 'complete') find(); else window.addEventListener('load', find);
    window.addEventListener('hashchange', find);
  });

  // Copy buttons: data-copy is the text to copy. They show only where the browser can do it.
  if (navigator.clipboard && navigator.clipboard.writeText) document.querySelectorAll('[data-copy]').forEach(function (b) {
    var label = b.textContent;
    b.hidden = false;
    b.addEventListener('click', function () {
      navigator.clipboard.writeText(b.getAttribute('data-copy')).then(function () {
        b.textContent = 'Copied';
        setTimeout(function () { b.textContent = label; }, 2500);
      }, function () {});
    });
  });

  // Listen (place pages, tours, people): reads the page aloud with a voice that runs on this device, so no text leaves it.
  // Browsers without such a voice keep the buttons hidden.
  var listens = document.querySelectorAll('[data-listen]');
  if (listens.length && window.speechSynthesis && window.SpeechSynthesisUtterance) {
    var synth = window.speechSynthesis;
    var voice = function () {
      var en = synth.getVoices().filter(function (v) { return v.localService && /^en([-_]|$)/i.test(v.lang); });
      return en.filter(function (v) { return /^en[-_]US/i.test(v.lang); })[0] || en[0] || null;
    };
    var offer = function () { if (voice()) listens.forEach(function (b) { b.hidden = false; }); };
    offer();
    synth.addEventListener && synth.addEventListener('voiceschanged', offer);
    var reading = null, on = null, label = '';   // on: the button that was pressed
    var stop = function () {
      reading = null;
      synth.cancel();
      document.querySelectorAll('.reading').forEach(function (e) { e.classList.remove('reading'); });
      if (on) { on.textContent = label; on.setAttribute('aria-pressed', 'false'); }
      on = null;
    };
    listens.forEach(function (listen) { listen.addEventListener('click', function () {
      var again = on === listen;
      stop();
      if (again) return;
      on = listen;
      label = listen.textContent;
      // What to read: the button can say (a tour reads its stops); otherwise the title, the summary, then each part
      // of the page (not the sources or the lesson links).
      var sel = listen.getAttribute('data-listen'), parts = [];
      if (sel) parts = Array.prototype.slice.call(document.querySelectorAll(sel));
      else {
        parts = [document.querySelector('h1'), document.querySelector('.b-intro .lead')];
        document.querySelectorAll('.b-grid > .read:not(.sources-box):not(.teach-box)').forEach(function (sec) {
          sec.querySelectorAll('h2, h3, p:not(.check-go, .check-done, .gc-p), li, dt, dd').forEach(function (e) { parts.push(e); });
        });
      }
      var run = reading = {};
      var next = function (i) {
        if (reading !== run) return;
        document.querySelectorAll('.reading').forEach(function (e) { e.classList.remove('reading'); });
        if (i >= parts.length) { stop(); return; }
        var e = parts[i], text = e && e.textContent.replace(/\s+/g, ' ').trim();
        if (!text) { next(i + 1); return; }
        var u = new SpeechSynthesisUtterance(text);
        u.voice = voice(); u.lang = u.voice ? u.voice.lang : 'en-US'; u.rate = .95;
        u.onend = function () { next(i + 1); };
        u.onerror = function () { if (reading === run) stop(); };   // also comes, late, for a reading that another button ended
        e.classList.add('reading');
        synth.speak(u);
      };
      listen.textContent = 'Stop';
      listen.setAttribute('aria-pressed', 'true');
      next(0);
    }); });
    window.addEventListener('pagehide', stop);
  }

  // Print a single image: fill the hidden print sheet, then print only that.
  var sheet = document.querySelector('.print-sheet');
  function printImage(src, title) {
    if (!sheet) return;
    var img = sheet.querySelector('img');
    sheet.querySelector('p').textContent = title || '';
    document.body.classList.add('print-one');
    var go = function () { window.print(); };
    if (img.getAttribute('src') === src && img.complete) go();
    else { img.onload = go; img.src = src; }
  }
  window.addEventListener('afterprint', function () { document.body.classList.remove('print-one'); });

  // Tour certificate: print a copy of it alone, with the full-size frame.
  document.querySelectorAll('.js-print-cert').forEach(function (b) {
    b.hidden = false;
    b.addEventListener('click', function () {
      var old = document.querySelector('.cert-print');
      if (old) old.remove();
      var box = document.createElement('div');
      box.className = 'cert-print';
      box.appendChild(document.querySelector('.cert').cloneNode(true));
      var frame = box.querySelector('.cert-frame');
      box.querySelectorAll('img').forEach(function (i) { i.removeAttribute('loading'); });
      frame.removeAttribute('srcset');
      frame.src = frame.src.replace(/-768\.webp/, '-1536.webp');
      document.body.appendChild(box);
      document.body.classList.add('print-cert');
      if (frame.complete) window.print(); else frame.onload = frame.onerror = function () { window.print(); };
    });
  });
  window.addEventListener('afterprint', function () { document.body.classList.remove('print-cert'); });
  document.querySelectorAll('.js-print-art').forEach(function (b) {
    b.addEventListener('click', function () { printImage(b.dataset.full, b.dataset.title); });
  });

  // Lightbox: any .lb button opens its image full size, with Save, Print and Full screen.
  var lb = document.querySelector('.lightbox');
  var items = Array.prototype.slice.call(document.querySelectorAll('.lb'));
  if (lb && items.length && typeof lb.showModal === 'function') {
    var lbImg = lb.querySelector('.lb-img');
    var stage = lb.querySelector('.lb-stage');
    var save = lb.querySelector('.lb-save');
    var full = lb.querySelector('.lb-full');
    var at = 0;
    var opener = null;
    if (!stage.requestFullscreen) full.hidden = true;
    lb.querySelectorAll('.lb-step').forEach(function (b) { b.hidden = items.length < 2; });

    var show = function (i) {
      at = (i + items.length) % items.length;
      var it = items[at];
      lbImg.src = it.dataset.full;
      lbImg.alt = it.dataset.title || '';
      lb.querySelector('.lb-title').textContent = it.dataset.title || '';
      lb.querySelector('.lb-credit').textContent = it.dataset.credit || '';
      save.href = it.dataset.full;
      save.setAttribute('download', it.dataset.download || '');
    };
    var open = function (el, i) {
      opener = el;
      show(i);
      lb.showModal();
      lb.querySelector('.lb-close').focus();
    };
    items.forEach(function (it, i) { it.addEventListener('click', function () { open(it, i); }); });
    // a second button for a picture that is on the page already (data-lb: its number among the .lb buttons)
    document.querySelectorAll('[data-lb]').forEach(function (b) { b.addEventListener('click', function () { open(b, +b.getAttribute('data-lb')); }); });
    lb.querySelector('.lb-close').addEventListener('click', function () { lb.close(); });
    // Previous and next skip pictures in a hidden part of the page (the Artwork page shows one world at a time).
    var step = function (d) {
      for (var n = 1; n <= items.length; n++) {
        var i = (at + d * n + items.length * n) % items.length;
        if (!items[i].closest('[hidden]')) return show(i);
      }
    };
    lb.querySelector('.lb-prev').addEventListener('click', function () { step(-1); });
    lb.querySelector('.lb-next').addEventListener('click', function () { step(1); });
    lb.querySelector('.lb-print').addEventListener('click', function () { printImage(items[at].dataset.full, items[at].dataset.title); });
    full.addEventListener('click', function () { stage.requestFullscreen().catch(function () {}); });
    lb.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') step(1);
      if (e.key === 'ArrowLeft') step(-1);
    });
    lb.addEventListener('close', function () {
      if (document.fullscreenElement) document.exitFullscreen();
      lbImg.removeAttribute('src');
      if (opener) opener.focus();
    });
  }


  // ---------- People walk when you point at them ----------
  // Everyone has a small sheet with their four steps, each the size and place of the still picture (tools/make-walks.py).
  // atlasWalk(img, 3000) lets someone walk for three seconds; without a time they walk on, and 0 stops them. Tiny pictures
  // stand still, and so do big ones: the sheet is too small for those. The people on a city map have their own steps (streets.js).
  var PERSON = /^(.*\/assets\/worlds\/\w+\/)((?:people|worker)-\d)-\d+\.webp/, still = matchMedia('(prefers-reduced-motion: reduce)'), over = null;
  var walk = window.atlasWalk = function (img, ms) {
    var m = PERSON.exec(img.currentSrc || img.src), w = img.offsetWidth, sheet;
    clearTimeout(img.walking);
    if (!m || ms === 0 || still.matches || w < 40 || w > 240 || Math.abs(w - img.offsetHeight) > 1 || img.closest('.paces')) { img.walking = 0; img.classList.remove('walks'); return; }
    img.walking = -1;
    img.timed = ms > 0;
    sheet = new Image();
    sheet.onload = function () {
      if (!img.walking) return;
      img.style.setProperty('--steps', 'url(' + sheet.src + ')');
      img.classList.add('walks');
      if (ms) img.walking = setTimeout(walk, ms, img, 0);
    };
    sheet.src = m[1] + 'walk-' + m[2] + '.webp';
  };
  var point = function (at) {      // at: the link or button under the pointer, or with the keyboard on it
    if (at === over) return;
    [over, at].forEach(function (box, on) {
      if (box) box.querySelectorAll('img').forEach(function (img) { if (PERSON.test(img.currentSrc || img.src) && (on || !img.timed)) walk(img, on ? undefined : 0); });
    });
    over = at;
  };
  document.addEventListener('pointerover', function (e) { if (e.pointerType !== 'touch') point(e.target.closest('a, button')); });
  document.documentElement.addEventListener('pointerleave', function () { point(null); });
  document.addEventListener('focusin', function (e) { if (e.target.matches('a:focus-visible, button:focus-visible')) point(e.target); });

  // ---------- Counting, without knowing who ----------
  // Tells our own server (src/worker.js) that this page was opened, and when a Buy, download or share button is clicked,
  // so we can see which pages are useful. It sends the page address and the website the visit came from. No cookie,
  // no name, nothing about you or your device is sent or kept (see About > Privacy).
  var tell = function (kind, data) {
    try {
      var body = JSON.stringify(data);
      if (navigator.sendBeacon) navigator.sendBeacon("/c/" + kind, body);
      else fetch("/c/" + kind, { method: "POST", body: body, keepalive: true }).catch(function () {});
    } catch (e) {}
  };
  if (location.protocol === "https:" && !navigator.webdriver) {
    var from = "";
    try { from = document.referrer ? new URL(document.referrer).hostname : ""; } catch (e) {}
    tell("v", { p: location.pathname, r: from });
    document.addEventListener("click", function (e) {
      var a = e.target.closest ? e.target.closest("a[data-buy], a.gc") : null;
      if (a && a.dataset.buy) tell("e", { n: (a.dataset.buy.indexOf("free-") === 0 ? "" : "buy-") + a.dataset.buy });
      else if (a) tell("e", { n: ("share-" + location.pathname.split("/").filter(Boolean).join("-")).slice(0, 50) });   // "Share to Google Classroom"
    });
  }

})();
