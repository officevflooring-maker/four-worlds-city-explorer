// Class map (/teachers/class-map/, build/classmap.php): the cities of a whole class on one map. A teacher pastes the links that
// students copy in the City Builder; the map finds them in any text, gives every city a place and paints it (citypaint.js).
// Then: one city after another on the big screen, the needs each of them meets, prints, a picture, and a link that holds the
// class (citypack.js). Classes are kept in this browser only (atlas.class); nothing is sent anywhere.
(function () {
  'use strict';
  var root = document.querySelector('[data-classmap]');
  if (!root || !window.CityPaint || !window.CityPack) return;
  var KEY = 'atlas.class', MOST = 60;
  var store = {
    get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); return true; } catch (e) { return false; } }
  };
  var $ = function (sel) { return root.querySelector(sel); };
  var all = function (sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); };
  var make = function (tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; };
  var many = function (n, one, more) { return n + ' ' + (n === 1 ? one : more || one + 's'); };
  var calm = matchMedia('(prefers-reduced-motion: reduce)');
  var data = JSON.parse(document.getElementById('cm-data').textContent);
  var board = $('.cm-board'), stage = $('.cm-stage'), map = $('.cm-map'), box = $('#cm-links');
  var NEEDS = all('.cm-need').map(function (b) { return { id: b.dataset.need, name: b.querySelector('span').textContent, icon: b.querySelector('svg'), btn: b }; });

  // ---------- Pieces and their pictures ----------
  var pieces = {}, pack = window.CityPack(data.pieces);
  data.pieces.forEach(function (d) {
    if (d.length < 4) return;      // a piece that is gone: only its number is left
    pieces[d[0]] = window.CityPaint.piece({ code: d[0], kind: d[1], src: d[3], needs: d[4], fit: d[5], go: d[6], rear: d[7], lights: d[8], lights2: d[9] },
      { g: 'egypt', r: 'roman', k: 'medieval', m: 'modern', e: 'green', f: 'future', h: 'heaven' }[d[0][0]], d[2]);
  });
  var art = window.CityPaint(pieces, data.bases, function () { return store.get('atlas.roads', false); }, function (w) {
    var world = document.body.appendChild(make('div', 'world-' + w)), city = world.appendChild(make('div', 'city')), cs = getComputedStyle(city);
    cs = [cs.getPropertyValue('--road').trim(), cs.getPropertyValue('--curb').trim()];
    world.remove();
    return cs;
  }, {});

  // ---------- The class ----------
  // book: every class of this browser, {on: the id of the one on the map, list: [{id, name, cities: [[code, name, who]]}]}.
  // items: the cities on the map: {c: code, n: name, w: who built it, st: the city as citypaint.js reads it, met: the needs it
  // meets, el: its <li>, day and night: its pictures, {el, w: how wide}}. cls: their class in the book; null: the example.
  var book = null, cls = null, items = [], example = [], night = false;
  var text = function (s) { return typeof s === 'string' ? art.cleanName(s) : ''; };
  var cityOf = function (code, name, who) {
    var got = typeof code === 'string' && art.read(code);
    if (!got || got.state.cells.every(function (c) { return !c.g && !c.b && !c.p; })) return null;
    return { c: art.encode(got.state), n: text(name) || got.name, w: text(who), st: got.state, met: art.meets(got.state) };
  };
  var readBook = function () {
    var b = store.get(KEY, null), seen = {};
    if (!b || typeof b !== 'object' || !Array.isArray(b.list)) b = { on: 0, list: [] };
    b.list = b.list.filter(function (c) {
      if (!c || typeof c !== 'object' || !Number.isInteger(c.id) || c.id < 1 || seen[c.id] || !Array.isArray(c.cities)) return false;
      seen[c.id] = true;
      c.name = text(c.name);
      c.cities = c.cities.filter(function (x) { return Array.isArray(x) && typeof x[0] === 'string'; }).slice(0, MOST);
      return true;
    });
    return b;
  };
  var classOf = function (id) { return book.list.filter(function (c) { return c.id === id; })[0] || null; };
  var newClass = function (name) {
    var id = book.list.reduce(function (m, c) { return Math.max(m, c.id); }, 0) + 1;
    var c = { id: id, name: name || 'Class ' + id, cities: [] };
    book.list.push(c);
    return c;
  };
  var save = function () {
    if (cls) cls.cities = items.map(function (it) { return [it.c, it.n, it.w]; });
    book.on = cls ? cls.id : 0;
    return store.set(KEY, book);
  };
  var score = function (it) { return Object.keys(it.met).length; };
  var nameOf = function (it) { return it.n || (it.w ? it.w + (/s$/i.test(it.w) ? '\u2019' : '\u2019s') + ' city' : 'City ' + (items.indexOf(it) + 1)); };
  var linkOf = function (it) { return '/play/city-builder/#city=' + it.c + (it.n ? '&name=' + encodeURIComponent(it.n) : ''); };

  // What the page says about what happened, with a way back where something is gone. It stands in the open window, if there is one.
  var said = $('.cm-said'), saidTimer, was = null;
  var hush = function () { clearTimeout(saidTimer); said.classList.remove('on'); };
  var say = function (words, back, long) {
    var dlg = $('dialog[open]');
    (dlg || root).appendChild(said);
    said.querySelector('p').textContent = words;
    said.querySelector('[data-act="undo"]').hidden = !back;
    said.classList.add('on');
    clearTimeout(saidTimer);
    if (!long) saidTimer = setTimeout(hush, back ? 14000 : 7000);
  };
  var mark = function () { was = { book: JSON.stringify(book), items: items.slice(), id: cls && cls.id }; };

  // ---------- Where the cities stand ----------
  // The plots lie like the squares of a city: diamonds, twice as wide as high, in rows of k and k - 1 side by side. P is half
  // the width of a plot. Above the first row is room for tall buildings (HEAD), below the last one for its signs (FOOT).
  var HEAD = .4, FOOT = .24, now = null;
  var tall = function (rows) { return HEAD + (rows + 1) / 2 + FOOT; };
  // n cities on W x H pixels: as big as they go, but P never under least (then the map gets longer) or over most.
  var plan = function (n, W, H, least, most) {
    var best = null, k, r, left, rows, room, P, good;
    n = Math.max(n, 1);
    for (k = 1; k <= 16; k++) {
      for (rows = 0, left = n; left > 0; rows++) left -= k - rows % 2;
      if (k > 1 && rows === 1 && left < 0) break;      // one row that is not full: fewer side by side are better
      room = H / tall(rows);
      P = Math.min(W / (2 * k), Math.max(room, least), most);
      good = P * (.7 + .3 * 2 * k * P / W);      // big cities, and a full map
      if (!best || good > best.good) best = { k: k, rows: rows, P: room < least ? Math.min(W / (2 * k), most) : P, good: good };
    }
    best.ox = (W - 2 * best.k * best.P) / 2;
    best.oy = HEAD * best.P;
    best.W = W;
    best.H = tall(best.rows) * best.P;
    best.at = [];      // [half plots from the left, row]; a last row that is not full stands in the middle
    for (r = 0, left = n; left > 0; r++) {
      var len = best.k - r % 2, from = left < len ? Math.floor((len - left) / 2) : 0;
      for (var c = from; c < len && left > 0; c++, left--) best.at.push([2 * c + 1 + r % 2, r]);
    }
    return best;
  };

  // ---------- The land: roads between the plots, and fields, woods and lakes where no city stands ----------
  var LAND = {
    day: { grass: '#c4dba0', edge: '#eadfc2', road: '#b3a78f', line: '#f7f1df', wood: '#a9ca82', fields: ['#e3d489', '#cfdc8f', '#d9c491'], rows: 'rgba(120,96,30,.2)', water: '#8ecbe2', shore: '#efe4c3', wave: 'rgba(255,255,255,.75)' },
    night: { grass: '#24374d', edge: '#4a5470', road: '#39435f', line: '#626d8c', wood: '#1d3145', fields: ['#3a445b', '#2e4056', '#373d55'], rows: 'rgba(0,0,0,.2)', water: '#1b3a63', shore: '#46506c', wave: 'rgba(190,215,255,.3)' }
  };
  // A tree in the dark
  var dim = function (img) {
    var cv = make('canvas'), ctx = cv.getContext('2d');
    cv.width = img.naturalWidth; cv.height = img.naturalHeight;
    ctx.drawImage(img, 0, 0);
    ctx.globalCompositeOperation = 'source-atop';
    ctx.fillStyle = 'rgba(14,26,62,.62)';
    ctx.fillRect(0, 0, cv.width, cv.height);
    return cv;
  };
  // Draws the land of a plan, one unit of ctx for one pixel of the plan. used: how many of its plots have a city.
  var paintLand = function (ctx, p, dark, used) {
    var L = LAND[dark ? 'night' : 'day'], P = p.P, W = p.W, H = p.H, taken = {}, trees = [], x, y, r, m, j;      // trees: [x, y, which picture, how wide]
    ctx.fillStyle = L.grass;
    ctx.fillRect(0, 0, W, H);
    p.at.slice(0, used).forEach(function (a) { taken[a[0] + ',' + a[1]] = true; });
    // The roads: the lines through the corners of the plots, in both ways of the map
    ctx.beginPath();
    for (m = -Math.ceil((p.oy + W) / P) - 2; m * P < H + W; m++) {
      y = p.oy + P / 2 + m * P;
      ctx.moveTo(0, y + p.ox / 2); ctx.lineTo(W, y + p.ox / 2 - W / 2);
      ctx.moveTo(0, y - p.ox / 2); ctx.lineTo(W, y - p.ox / 2 + W / 2);
    }
    [[L.edge, .14], [L.road, .094], [L.line, .01, [P * .06, P * .0518]]].forEach(function (s) { ctx.strokeStyle = s[0]; ctx.lineWidth = s[1] * P; ctx.setLineDash(s[2] || []); ctx.stroke(); });
    ctx.setLineDash([]);
    if (dark) for (j = -1; (y = p.oy + j * P / 2) < H + P; j++) for (m = -2 * Math.ceil(p.ox / P / 2) - (j & 1 ? 0 : 1); (x = p.ox + m * P) < W + P; m += 2) {      // street lights where roads cross
      var g = ctx.createRadialGradient(0, 0, 0, 0, 0, P * .34);
      g.addColorStop(0, 'rgba(255,214,140,.55)'); g.addColorStop(1, 'rgba(255,214,140,0)');
      ctx.save(); ctx.translate(x, y); ctx.scale(1, .5); ctx.fillStyle = g; ctx.beginPath(); ctx.arc(0, 0, P * .34, 0, 7); ctx.fill(); ctx.restore();
    }
    // The free plots. at(a, b): a point of the plot, from -1 to 1 along its two ways
    var at = function (a, b) { return [x + (a - b) * P * .44, y + (a + b) * P * .22]; };
    var plot = function (color) {
      ctx.beginPath();
      [[-1, -1], [1, -1], [1, 1], [-1, 1]].forEach(function (c) { var q = at(c[0], c[1]); ctx.lineTo(q[0], q[1]); });
      ctx.closePath();
      ctx.fillStyle = color;
      ctx.fill();
    };
    for (r = -2; (y = p.oy + P / 2 + r * P / 2) - P / 2 < H; r++) for (m = -2 * Math.ceil(p.ox / P / 2) - 2 + (r & 1 ? 0 : 1); (x = p.ox + m * P) < W + P; m += 2) {
      if (x < -P || taken[m + ',' + r]) continue;
      var h = Math.abs(((m + 40) * 73856093 ^ (r + 9) * 19349663) % 997), kind = h % 10;
      if (kind < 2) {
        ctx.fillStyle = L.water; ctx.strokeStyle = L.shore; ctx.lineWidth = P * .035;
        ctx.beginPath(); ctx.ellipse(x, y, P * .6, P * .27, 0, 0, 7); ctx.fill(); ctx.stroke();
        ctx.strokeStyle = L.wave; ctx.lineWidth = P * .014;
        [[-.32, -.08], [.06, .02], [-.16, .12]].forEach(function (w) {
          var wx = x + w[0] * P, wy = y + w[1] * P;
          ctx.beginPath(); ctx.moveTo(wx, wy); ctx.quadraticCurveTo(wx + .06 * P, wy - .035 * P, wx + .12 * P, wy); ctx.quadraticCurveTo(wx + .18 * P, wy + .035 * P, wx + .24 * P, wy); ctx.stroke();
        });
        trees.push([x - P * .68, y + P * .02, 0, .24], [x - P * .55, y - P * .14, 1, .2], [x + P * .7, y + P * .04, 1, .23]);
      } else if (kind < 5) {
        plot(L.fields[h % 3]);
        ctx.save(); ctx.clip(); ctx.beginPath();
        for (j = -.9; j < 1; j += .2) { var q = h & 4 ? at(j, -1) : at(-1, j), z = h & 4 ? at(j, 1) : at(1, j); ctx.moveTo(q[0], q[1]); ctx.lineTo(z[0], z[1]); }
        ctx.strokeStyle = L.rows; ctx.lineWidth = P * .035; ctx.stroke(); ctx.restore();
        if (h & 8) trees.push(at(-.7, .88).concat(1, .22), at(-.35, .92).concat(0, .19));
      } else {
        plot(L.wood);
        for (j = 0; j < (kind < 8 ? 13 : 7); j++) {      // spread out evenly, but not in rows
          var a = (h * .137 + j * .7549) % 1 * 1.76 - .88, b = (h * .211 + j * .5698) % 1 * 1.76 - .88;
          if (a + b > -1.1) trees.push(at(a, b).concat((j + h) % 3 ? 0 : 1, .19 + (h + j * 5) % 7 * .013));
        }
      }
    }
    return Promise.all(data.trees.map(function (t) { return art.loadImg(t); })).then(function (im) {
      if (dark) im = im.map(function (i) { return i && dim(i); });
      trees.sort(function (a, b) { return a[1] - b[1]; }).forEach(function (t) {
        var img = im[t[2]], w = P * t[3], h = img ? w * (img.naturalHeight || img.height) / (img.naturalWidth || img.width) : 0;
        // A tree stands whole on the map or not at all.
        if (img && t[0] - w / 2 > 2 && t[0] + w / 2 < W - 2 && t[1] - h > 2 && t[1] + h * .08 < H - 2) ctx.drawImage(img, t[0] - w / 2, t[1] - h * .92, w, h);
      });
    });
  };
  var sharp = function () { return Math.min(2, window.devicePixelRatio || 1); };
  var newLand = function (dark) {
    var cv = make('canvas', 'cm-land'), ctx = cv.getContext('2d'), p = now;
    cv.width = Math.round(p.W * sharp()); cv.height = Math.ceil(p.H * sharp());
    cv.setAttribute('aria-hidden', 'true');
    ctx.scale(sharp(), sharp());
    return paintLand(ctx, p, dark, items.length).then(function () { return p === now ? cv : null; });
  };

  // ---------- The pictures of the cities ----------
  var turn = 0;
  var show = function (it) {
    var pic = it[night ? 'night' : 'day'], old = it.el.querySelector('.cm-pic');
    if (!pic || old === pic.el) return;
    pic.el.className = 'cm-pic';
    if (old) old.replaceWith(pic.el); else { it.el.appendChild(pic.el); it.el.classList.add('lands'); }
  };
  // The pictures of all cities by day or in the dark: paints what is missing, or much too small, three at a time.
  var ready = function (dark) {
    var look = dark ? 'night' : 'day', W = Math.min(1200, Math.ceil(now.P * 1.8 * sharp() / 40) * 40), run = ++turn, next = 0;
    var list = items.filter(function (it) { return !it[look] || it[look].w < W * .7; });
    var paint = function (it) { return art.paint(it.st, W, W / it.st.n > 330, dark, true).then(function (cv) { return { el: cv, w: W }; }); };
    var lane = function () {
      var it = list[next++];
      if (!it || run !== turn) return Promise.resolve();
      // The example has pictures of its own (tools/make-classroom-pictures.sh).
      var pic = it.eg && !it[look] && W < 740 ? art.loadImg(it.eg.replace('520', 'night-520')).then(function (im) { return im ? { el: im, w: 520 } : paint(it); }) : paint(it);
      return pic.then(function (p) {
        it[look] = p;
        if (night === dark) show(it);
        return lane();
      });
    };
    return Promise.all([lane(), lane(), lane()]);
  };

  // ---------- The map ----------
  var full = false;
  var layout = function () {
    var W = stage.clientWidth, H = full ? stage.clientHeight : Math.max(340, document.documentElement.clientHeight * .6);
    if (!W || !H) return;
    now = plan(items.length || 6, W, H, full ? 46 : W < 600 ? 80 : 78, full ? 420 : 250);
    if (full) { now.oy += Math.max(0, (H - now.H) / 2); now.H = Math.max(H, now.H); }
    map.style.cssText = '--P:' + now.P.toFixed(2) + 'px;--ox:' + now.ox.toFixed(1) + 'px;--oy:' + now.oy.toFixed(1) + 'px;height:' + Math.floor(now.H) + 'px';
    items.forEach(function (it, i) { it.el.style.cssText = '--x:' + now.at[i][0] + ';--y:' + now.at[i][1]; });
    newLand(night).then(function (cv) { if (cv) $('.cm-land').replaceWith(cv); });
    items.forEach(show);
    ready(night);
  };
  var label = function (it) {
    it.el.querySelector('.cm-sign').textContent = nameOf(it);
    it.el.querySelector('.cm-hit .sr-only').textContent = nameOf(it) + (it.w && it.n ? ' by ' + it.w : '') + ', ' + score(it) + ' of ' + NEEDS.length + ' needs';
  };
  var draw = function () {
    items.forEach(function (it, i) {
      if (!it.el) {
        it.el = make('li', 'cm-city');
        it.el.innerHTML = '<button type="button" class="cm-hit"><span class="sr-only"></span></button><span class="cm-sign" aria-hidden="true"></span>';
      }
      if (map.children[i] !== it.el) map.insertBefore(it.el, map.children[i] || null);
      label(it);
    });
    while (map.children.length > items.length) map.lastChild.remove();
    root.classList.toggle('is-eg', !cls);
    $('.cm-eg').hidden = !!cls;
    $('.cm-none').hidden = items.length > 0;
    all('[data-many]').forEach(function (b) { b.disabled = !items.length; });
    drawTabs();
    drawNeeds();
    layout();
  };

  // The ten needs: how many cities have each. Press one, and the cities without it turn gray.
  var want = '';
  var drawNeeds = function () {
    NEEDS.forEach(function (n) {
      n.count = items.filter(function (it) { return it.met[n.id]; }).length;
      n.btn.querySelector('b').textContent = n.count + '/' + items.length;
      n.btn.setAttribute('aria-pressed', n.id === want);
    });
    map.classList.toggle('asks', !!want);
    items.forEach(function (it) { it.el.classList.toggle('off', !!want && !it.met[want]); it.el.classList.toggle('has', !!want && !!it.met[want]); });
  };
  NEEDS.forEach(function (n) {
    n.btn.addEventListener('click', function () {
      want = want === n.id ? '' : n.id;
      drawNeeds();
      if (want) say(n.name + ': ' + (n.count === items.length ? 'every city has it.' : n.count ? n.count + ' of ' + many(items.length, 'city', 'cities') + (n.count === 1 ? ' has it.' : ' have it.') : 'no city has it yet.'));
      else hush();
    });
  });

  // Your classes, one button each
  var tabs = $('.cm-tabs'), renaming = false;
  var openClass = function (c) {
    cls = c;
    items = c ? c.cities.map(function (x) { return cityOf(x[0], x[1], x[2]); }).filter(Boolean) : example;
    want = '';
    renaming = false;
    draw();
    if (book.list.length) save();
  };
  var drawTabs = function () {
    $('.cm-bar').hidden = !book.list.length;
    tabs.textContent = '';
    book.list.forEach(function (c) {
      var on = c === cls, b;
      if (on && renaming) {
        var form = $('.cm-rename-tpl').content.firstElementChild.cloneNode(true), input = form.querySelector('input');
        input.value = c.name;
        form.addEventListener('submit', function (e) { e.preventDefault(); c.name = text(input.value) || c.name; renaming = false; save(); drawTabs(); });
        tabs.appendChild(form);
        input.focus();
        input.select();
        return;
      }
      b = make('button', 'chip cm-tab', c.name + ' ');
      b.type = 'button';
      b.setAttribute('aria-pressed', on);
      b.appendChild(make('b', '', on ? items.length : c.cities.length));
      b.addEventListener('click', function () { if (c !== cls) openClass(c); });
      tabs.appendChild(b);
      if (on) tabs.appendChild($('.cm-pen-tpl').content.firstElementChild.cloneNode(true));
    });
  };

  // ---------- Links in a text, and the names next to them ----------
  var LINK = /[^\s<>"]*(?:city-builder|(?:#|%23|%2523)city(?:=|%3D|%253D))[^\s<>"]*/gi;
  // The city in a link, also when a mail program or a document has wrapped the link into one of its own. '' if there is none.
  var codeIn = function (url) {
    for (var n = 0; n < 4; n++) {
      var at = url.search(/#city=/i), inner = /[?&](?:q|u|url|target|dest|link)=([^&\s]+)/i.exec(url), next;
      if (at > -1) return url.slice(at + 6).replace(/[)\]}>,.;:'\u201d\u2019]+$/, '');
      next = art.plain(inner ? inner[1] : url);
      if (next === url) return '';
      url = next;
    }
    return '';
  };
  // Someone's name in the rest of a line: no dates, times, addresses, numbers or bullets. '' if nothing is left.
  var nameIn = function (line) {
    return line.split(/\t|\u00a0{2,}| {3,}/).map(function (s) {
      s = s.replace(/https?:\S+|\S+@\S+/g, ' ').replace(/\b\d{1,4}[\/.-]\d{1,2}[\/.-]\d{1,4}\b/g, ' ').replace(/\b\d{1,2}:\d{2}(?::\d{2})?(?:\s*[ap]\.?m\b\.?)?/gi, ' ')
        .replace(/\b(?:mon|tues|wednes|thurs|fri|satur|sun)day\b|\b(?:yesterday|today|edited|turned in|copy link|open link)\b/gi, ' ').replace(/\s+/g, ' ')
        .replace(/^[\s\u2022\u25cf\u25cb\u25aa\u2023*#>|:;,.()\[\]\u2013\u2014-]*(?:\d{1,3}[.)]\s*)?/, '').replace(/[\s:;,|=>(\[\u2013\u2014\u2192-]+$/, '').trim();
      return /atlas of cities|city builder|build your own city/i.test(s) || !/[^\s\d\W]|[^\x00-\x7f]/.test(s) || s.length > 40 ? '' : s;
    }).filter(Boolean)[0] || '';
  };
  // Every link to the City Builder in a text: [{code, who}]
  var linksIn = function (all) {
    var lines = all.split(/\r\n?|\n/), found = [], has = [];
    lines.forEach(function (line, i) {
      var here = [], rest = line.replace(LINK, function (w) {
        var at = Math.max(0, w.search(/https?:|www\.|atlasofcities\.org|(?:#|%23|%2523)city|\/play\//i));
        here.push(w.slice(at));
        return w.slice(0, at) + '\t';
      });
      has[i] = here.length > 0;
      here.forEach(function (u) { found.push({ code: codeIn(u), who: here.length === 1 ? nameIn(rest) : '', line: i }); });
    });
    // The name may stand on a line above its link. One heading over a long list is not a name.
    var bare = found.filter(function (f) { return !f.who; }), above = 0;
    bare.forEach(function (f) {
      for (var i = f.line - 1; i >= 0 && i > f.line - 5 && !has[i] && !f.up; i--) f.up = nameIn(lines[i]);
      if (f.up && f.up.split(' ').length > 4) f.up = '';
      if (f.up) above++;
    });
    if (above * 2 >= bare.length) bare.forEach(function (f) { f.who = f.up || ''; });
    return found;
  };
  // A page from a document as plain text, with the address behind each link; a row of a table stays one line.
  var plainOf = function (html) {
    var out = '', row = 0;
    var walk = function (node) {
      if (node.nodeType === 3) { out += node.data.replace(/\s+/g, ' '); return; }
      if (node.nodeType !== 1 || /^(SCRIPT|STYLE|TEMPLATE)$/.test(node.tagName)) return;
      var tag = node.tagName, block = !row && /^(P|DIV|LI|TR|H[1-6]|UL|OL|TABLE|SECTION|ARTICLE|BLOCKQUOTE|PRE|DT|DD)$/.test(tag), href = tag === 'A' && node.getAttribute('href') || '';
      if (tag === 'BR') { out += row ? ' ' : '\n'; return; }
      if (href.search(LINK) > -1) {
        var words = node.textContent.trim();
        out += ' ' + (words.search(LINK) > -1 || /^https?:/.test(words) ? '' : words) + '\t' + href + '\t';
        return;
      }
      if (block) out += '\n';
      if (tag === 'TR') row++;
      Array.prototype.forEach.call(node.childNodes, walk);
      if (/^T[DH]$/.test(tag)) out += '\t';
      if (tag === 'TR') row--;
      if (block) out += '\n';
    };
    walk(new DOMParser().parseFromString(html, 'text/html').body);
    return out;
  };

  // Puts the cities of these links on the map and says what became of them.
  var add = function (found) {
    if (!found.length) { say('No city links in there. They look like this: atlasofcities.org/play/city-builder/#city=\u2026'); return false; }
    var fresh = [], none = [], same = 0, changed = 0, more = 0, old;
    var cities = found.map(function (f) { var c = f.code && cityOf(f.code, '', f.who); if (!c) none.push(f.who); return c; }).filter(Boolean);
    if (cities.length) {
      mark();
      if (!cls) { cls = newClass(); items = []; }
      old = items.slice();
      cities.forEach(function (c) {
        var key = c.c + '|' + c.n, at;
        if (items.some(function (x) { return x.c + '|' + x.n === key && (!c.w || !x.w || x.w === c.w); })) {
          at = items.filter(function (x) { return x.c + '|' + x.n === key && !x.w; })[0];
          if (at && c.w) at.w = c.w;      // the same city, now with a name
          same++;
          return;
        }
        // The same student, or a city with the same name, from an earlier paste: this is the newer one.
        at = old.filter(function (x) { return c.w ? x.w === c.w : !x.w && x.n && x.n === c.n; })[0];
        if (at) { old.splice(old.indexOf(at), 1); items[items.indexOf(at)] = c; changed++; return; }
        if (items.length >= MOST) { more++; return; }
        items.push(c);
        fresh.push(c);
      });
      want = '';
      draw();
      save();
    }
    var out = [];
    if (fresh.length) out.push(many(fresh.length, 'city', 'cities') + ' on the map.');
    if (changed) out.push(many(changed, 'city', 'cities') + ' changed.');
    if (same) out.push(same === cities.length ? (same === 1 ? 'This city is' : 'All ' + same + ' are') + ' on the map already.' : same + ' were there already.');
    if (more) out.push('The map is full: it holds ' + MOST + ' cities.');
    if (none.length) out.push((none.length === 1 ? 'One link has' : none.length + ' links have') + ' no city in ' + (none.length === 1 ? 'it' : 'them') + (none.filter(Boolean).length ? ' (' + none.filter(Boolean).slice(0, 6).join(', ') + ')' : '') + '. Press Copy link under the city, then paste again.');
    say(out.join(' '), fresh.length + changed > 0, none.length > 0);
    return cities.length > 0;
  };
  var form = $('.cm-add');
  form.addEventListener('submit', function (e) { e.preventDefault(); if (add(linksIn(box.value))) box.value = ''; else box.focus(); });
  box.addEventListener('paste', function (e) {
    var clip = e.clipboardData, html = clip && clip.getData('text/html'), words = clip && clip.getData('text/plain') || '', found = linksIn(words), rich;
    var good = function (list) { return list.filter(function (f) { return f.code && art.read(f.code); }).length; };
    if (html) { rich = linksIn(plainOf(html)); if (good(rich) >= good(found)) found = rich; }
    if (!good(found)) return;      // no city in it: the text just lands in the box
    e.preventDefault();
    add(found);
    box.value = '';
  });
  // Enter adds; a new line needs Shift.
  box.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && box.value.trim()) { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : $('.cm-addgo .btn').click(); } });

  // The cities this browser keeps from the City Builder
  var mine = function () {
    var list = store.get('atlas.cities', []);
    return (Array.isArray(list) ? list : []).map(function (x) { return { code: x && typeof x.code === 'string' ? x.code : '', who: '' }; }).filter(function (x) { return x.code && cityOf(x.code); });
  };
  var drawMine = function () { var n = mine().length, b = $('[data-act="mine"]'); b.hidden = !n; b.querySelector('b').textContent = n; };

  // ---------- One city after another, for the big screen ----------
  var dlg = $('.cm-show'), pics = $('.cs-pic'), at = 0, auto = 0;
  var bigOf = function (it) {
    var W = Math.min(2000, Math.max(600, Math.ceil(Math.min(pics.clientWidth, pics.clientHeight * 1.5) * sharp() / 100) * 100)), key = W + (night ? 'n' : 'd');
    if (!it.big || it.big.key !== key) it.big = { key: key, pic: art.paint(it.st, W, W / it.st.n > 200, night, true) };
    return it.big.pic;
  };
  var askOf = function (it, i) {
    var missing = NEEDS.filter(function (n) { return !it.met[n.id]; }), next = items[(i + 1) % items.length];
    if (missing.length && i % 3 < 2) return data.asks[missing[i % missing.length].id];
    return data.talk[i % data.talk.length].replace('{city}', nameOf(it)).replace('{next}', items.length > 1 ? nameOf(next) : 'a city far away');
  };
  var place = function (cv, by) {
    var old = pics.querySelector('canvas');
    cv.className = by && !calm.matches ? (by > 0 ? 'from-right' : 'from-left') : '';
    if (old) old.replaceWith(cv); else pics.appendChild(cv);
  };
  var drawShow = function (by) {
    var it = items[at], small = it[night ? 'night' : 'day'] || it.day;
    $('.cs-n').textContent = (at + 1) + ' of ' + items.length;
    $('.cs-name').textContent = nameOf(it);
    $('.cs-by').textContent = it.w && it.n ? 'by ' + it.w : '';
    $('.cs-by').hidden = !(it.w && it.n);
    $('.cs-score').textContent = score(it) + ' of ' + NEEDS.length + ' needs';
    all('.cs-need').forEach(function (li) { var p = it.met[li.dataset.need]; li.classList.toggle('met', !!p); li.querySelector('.sr-only').textContent = p ? ': yes' : ': missing'; li.title = p ? p.name : ''; });
    $('.cs-ask span').textContent = askOf(it, at);
    $('.cs-open').href = linkOf(it);
    $('.cs-edit').hidden = true;
    $('.cs-pen').hidden = !cls;
    dlg.classList.toggle('night', night);
    all('.cs-go').forEach(function (b) { b.hidden = items.length < 2; });
    $('[data-act="auto"]').hidden = items.length < 2;
    if (small && by !== undefined) {      // at once, until the big picture is there
      var cv = make('canvas');
      cv.width = small.el.naturalWidth || small.el.width; cv.height = small.el.naturalHeight || small.el.height;
      cv.getContext('2d').drawImage(small.el, 0, 0, cv.width, cv.height);
      place(cv, by);
    }
    bigOf(it).then(function (big) {
      if (items[at] !== it || !dlg.open) return;
      place(big, small ? 0 : by);
      // The one before and the one after are painted in advance; the others are let go.
      var near = [at, (at + 1) % items.length, (at + items.length - 1) % items.length];
      items.forEach(function (x, i) { if (near.indexOf(i) < 0) x.big = null; });
      bigOf(items[near[1]]);
    });
  };
  var openShow = function (i) {
    if (!items.length) return;
    at = i;
    hush();
    dlg.showModal();
    drawShow(0);
  };
  var step = function (by) { at = (at + by + items.length) % items.length; drawShow(by); if (auto) setAuto(true); };
  var setAuto = function (on) {
    clearInterval(auto);
    auto = on ? setInterval(function () { at = (at + 1) % items.length; drawShow(1); }, 8000) : 0;
    var b = $('[data-act="auto"]');
    b.setAttribute('aria-pressed', on);
    b.setAttribute('aria-label', on ? 'Pause' : 'Play: the next city every 8 seconds');
    b.title = b.getAttribute('aria-label');
  };
  dlg.addEventListener('close', function () {
    setAuto(false);
    root.appendChild(said);
    items.forEach(function (it) { it.big = null; });
    pics.querySelectorAll('canvas').forEach(function (c) { c.remove(); });
    if (items[at]) items[at].el.querySelector('.cm-hit').focus({ preventScroll: true });
  });
  dlg.addEventListener('keydown', function (e) {
    if (/INPUT/.test(e.target.tagName) || items.length < 2) return;
    if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); step(e.key === 'ArrowRight' ? 1 : -1); }
  });
  var swipe = null;
  pics.addEventListener('pointerdown', function (e) { swipe = e.pointerType === 'mouse' ? null : [e.clientX, e.clientY]; });
  pics.addEventListener('pointerup', function (e) {
    var dx = swipe ? e.clientX - swipe[0] : 0;
    if (swipe && items.length > 1 && Math.abs(dx) > 45 && Math.abs(dx) > 1.6 * Math.abs(e.clientY - swipe[1])) step(dx < 0 ? 1 : -1);
    swipe = null;
  });
  map.addEventListener('click', function (e) {
    var li = e.target.closest('.cm-city');
    if (li) openShow(items.map(function (it) { return it.el; }).indexOf(li));
  });
  var edit = $('.cs-edit');
  edit.addEventListener('submit', function (e) {
    e.preventDefault();
    var it = items[at];
    it.n = text(edit.elements.city.value);
    it.w = text(edit.elements.who.value);
    label(it);
    save();
    drawShow();
    $('.cs-pen').focus();
  });

  // ---------- The check list: every city, and the piece that meets each need ----------
  var check = $('.cm-check');
  var tableOf = function () {
    var t = make('table', 'ck-t'), head = t.createTHead().insertRow(), body = t.createTBody(), foot = t.createTFoot().insertRow(), th = make('th', '', 'City');
    th.scope = 'col';
    head.appendChild(th);
    NEEDS.forEach(function (n) { var h = make('th'); h.scope = 'col'; h.appendChild(n.icon.cloneNode(true)); h.appendChild(make('span', '', n.name)); head.appendChild(h); });
    items.forEach(function (it, i) {
      var tr = body.insertRow(), h = make('th'), b = make('button', 'ck-city', nameOf(it));
      h.scope = 'row';
      b.type = 'button';
      if (it.w && it.n) b.appendChild(make('small', '', it.w));
      b.addEventListener('click', function () { check.close(); openShow(i); });
      h.appendChild(b);
      tr.appendChild(h);
      NEEDS.forEach(function (n) {
        var td = tr.insertCell(), p = it.met[n.id], img;
        if (!p) { td.className = 'no'; td.appendChild(make('span', 'sr-only', n.name + ': missing')); return; }
        img = new Image();
        img.src = p.src; img.alt = n.name + ': ' + p.name; img.title = p.name; img.width = img.height = 48; img.loading = 'lazy';
        if (p.slot === 'g') img.className = 'flat';
        td.appendChild(img);
      });
    });
    th = make('th', '', many(items.length, 'city', 'cities'));
    th.scope = 'row';
    foot.appendChild(th);
    NEEDS.forEach(function (n) { foot.insertCell().textContent = n.count; });
    return t;
  };
  var sums = function () {
    var s = { b: 0, p: 0, v: 0 }, worlds = {};
    items.forEach(function (it) { it.st.cells.forEach(function (c) {
      if (c.b && pieces[c.b].kind === 'b') s.b++;
      if (c.p) s[pieces[c.p].kind]++;
      [c.b, c.p].forEach(function (x) { if (x) worlds[pieces[x].world] = 1; });
    }); });
    return [[items.length, 'city', 'cities'], [s.b, 'building'], [s.p, 'person', 'people'], [s.v, 'vehicle'], [Object.keys(worlds).length, 'world']];
  };
  var openCheck = function () {
    $('.ck-sum').textContent = '';
    sums().forEach(function (s) { var li = make('li'); li.appendChild(make('b', '', s[0])); li.appendChild(document.createTextNode(' ' + (s[0] === 1 ? s[1] : s[2] || s[1] + 's'))); $('.ck-sum').appendChild(li); });
    $('.ck-box').textContent = '';
    $('.ck-box').appendChild(tableOf());
    hush();
    check.showModal();
  };

  // ---------- The whole map as one picture, W x H ----------
  var poster = function (W, H, dark) {
    var p = plan(items.length, W, H, 0, 620), cv = make('canvas'), ctx = cv.getContext('2d'), w = Math.min(1200, Math.ceil(p.P * 1.8)), todo;
    p.oy += Math.max(0, (H - p.H) / 2);
    p.H = H;
    cv.width = W; cv.height = H;
    var xy = function (i) { return [p.ox + p.at[i][0] * p.P, p.oy + (.5 + p.at[i][1] / 2) * p.P]; };
    todo = paintLand(ctx, p, dark, items.length);
    items.forEach(function (it, i) {
      todo = todo.then(function () { return art.paint(it.st, w, w / it.st.n > 330, dark, true); }).then(function (pic) { ctx.drawImage(pic, xy(i)[0] - w / 2, xy(i)[1] + .4925 * p.P - pic.height); });
    });
    return todo.then(function () {
      items.forEach(function (it, i) { plate(ctx, nameOf(it), xy(i)[0], xy(i)[1] + .53 * p.P, Math.min(50, p.P * .125), p.P * 1.6); });
      return cv;
    });
  };
  // A white sign with a name, its lower edge in the middle at x, y
  var plate = function (ctx, words, x, y, size, most) {
    ctx.save();
    ctx.font = 'bold ' + size + 'px Georgia, serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    while (words.length > 2 && ctx.measureText(words).width + size > most) words = words.replace(/\u2026?$/, '').slice(0, -1) + '\u2026';
    var w = ctx.measureText(words).width + size * 1.3, h = size * 1.6, l = x - w / 2, t = y - h, r = h / 2;
    ctx.beginPath();
    ctx.moveTo(l + r, t); ctx.arcTo(l + w, t, l + w, y, r); ctx.arcTo(l + w, y, l, y, r); ctx.arcTo(l, y, l, t, r); ctx.arcTo(l, t, l + w, t, r);
    ctx.closePath();
    ctx.shadowColor = 'rgba(0,0,0,.3)'; ctx.shadowBlur = size * .4; ctx.shadowOffsetY = size * .1;
    ctx.fillStyle = 'rgba(255,255,255,.96)';
    ctx.fill();
    ctx.shadowColor = 'transparent';
    ctx.fillStyle = '#17202b';
    ctx.fillText(words, x, t + h * .53);
    ctx.restore();
  };
  var title = function () { return cls ? cls.name : 'Our cities'; };
  var picture = function () {
    say('Making your picture\u2026', false, true);
    var few = items.length < 4;
    poster(2400, few ? 1500 : 1600, night).then(function (cv) {
      var ctx = cv.getContext('2d'), W = cv.width, H = cv.height;
      ctx.font = 'bold 62px Georgia, serif';
      plate(ctx, title(), 44 + (ctx.measureText(title()).width + 81) / 2, 142, 62, W * .6);
      plate(ctx, 'atlasofcities.org', W - 200, H - 30, 34, 700);
      cv.toBlob(function (blob) {
        if (!blob) { say('Sorry, the picture could not be made.'); return; }
        var a = make('a'), file = (title().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'class') + '-map.png';
        a.href = URL.createObjectURL(blob);
        a.download = file;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
        say('Saved as ' + file + ' in your downloads.');
      }, 'image/png');
    });
  };

  // ---------- On paper: one big map, a card for every city, or the check list ----------
  var paper = null, printer = $('.cm-printer');
  var newPaper = function (kind) {
    if (paper) paper.remove();
    paper = make('div', 'cm-paper paper-' + kind);
    if (kind === 'cards') return;
    var top = paper.appendChild(make('p', 'pp-top'));
    top.appendChild(make('b', '', title()));
    top.appendChild(make('span', '', many(items.length, 'city', 'cities') + ' \u00b7 atlasofcities.org'));
  };
  var usePaper = function () { document.body.appendChild(paper); document.body.classList.add('print-map'); };
  var printAs = function (kind) {
    var todo = Promise.resolve();
    printer.close();
    say('Getting ready to print\u2026', false, true);
    newPaper(kind);
    if (kind === 'map') {
      todo = poster(2400, 1700, false).then(function (cv) { paper.appendChild(cv); });
    } else if (kind === 'list') {
      paper.appendChild(tableOf());
      todo = Promise.all(Array.prototype.map.call(paper.querySelectorAll('img'), function (i) { i.loading = 'eager'; return i.complete ? 0 : new Promise(function (ok) { i.onload = i.onerror = ok; }); }));
    } else items.forEach(function (it) {
      var card = paper.appendChild(make('section', 'pp-card')), pic = card.appendChild(make('div', 'pp-pic')), needs;
      card.appendChild(make('h2', '', nameOf(it)));
      card.appendChild(make('p', 'pp-by', it.w && it.n ? 'by ' + it.w : it.w ? '' : 'by'));
      needs = card.appendChild(make('ul', 'pp-needs'));
      NEEDS.forEach(function (n) { var li = needs.appendChild(make('li', it.met[n.id] ? 'met' : '')); li.appendChild(n.icon.cloneNode(true)); li.appendChild(make('span', '', n.name)); });
      card.appendChild(make('p', 'pp-ask', 'I like this city because'));
      card.appendChild(make('i'));
      card.appendChild(make('i'));
      todo = todo.then(function () { return art.paint(it.st, 800, false, false, true); }).then(function (cv) { pic.appendChild(cv); });
    });
    todo.then(function () { usePaper(); hush(); window.print(); });
  };
  // The print command of the browser prints the map, too: at once, with the pictures that stand on the screen.
  window.addEventListener('beforeprint', function () {
    if (paper || !now || !items.length) return;
    var p = now, dark = night && items.some(function (it) { return !it.day; }), cv = make('canvas'), ctx = cv.getContext('2d'), w = p.P * 1.8;
    var x = function (i) { return p.ox + p.at[i][0] * p.P; }, y = function (i) { return p.oy + (.5 + p.at[i][1] / 2) * p.P; };
    cv.width = p.W * 2; cv.height = p.H * 2;
    ctx.scale(2, 2);
    newPaper('map');
    paper.appendChild(cv);
    usePaper();
    paintLand(ctx, p, dark, items.length).then(function () {
      items.forEach(function (it, i) { var pic = it[dark ? 'night' : 'day'], h = pic ? w * pic.el.height / pic.el.width : 0; if (h) ctx.drawImage(pic.el, x(i) - w / 2, y(i) + .4925 * p.P - h, w, h); });
      items.forEach(function (it, i) { plate(ctx, nameOf(it), x(i), y(i) + .53 * p.P, p.P * .125, p.P * 1.6); });
    });
  });
  window.addEventListener('afterprint', function () { document.body.classList.remove('print-map'); if (paper) { paper.remove(); paper = null; } });

  // ---------- Day and night ----------
  var dusk = window.Dusk && window.Dusk(stage, 'button, .cm-sign'), nightBtns = all('[data-act="night"]');
  var drawNight = function () {
    root.classList.toggle('cm-night', night);
    nightBtns.forEach(function (b) { b.setAttribute('aria-pressed', night); b.setAttribute('aria-label', night ? 'Day' : 'Night'); b.title = night ? 'Day' : 'Night'; });
  };
  var setNight = function (on) {
    night = on;
    if (dusk) dusk.keep(on);
    drawNight();
    if (dlg.open) { drawShow(); layout(); return; }
    // First the pictures, then the fade, so that the whole map gets dark at once.
    var run;
    Promise.all([newLand(on), ready(on)]).then(function (got) {
      if (night !== on) return;
      var change = function () { if (got[0]) $('.cm-land').replaceWith(got[0]); items.forEach(show); };
      if (dusk) dusk.fade(change, full); else change();
    });
  };

  // ---------- Buttons ----------
  var setFull = function (on) {
    if (on === full) return;
    full = on;
    board.classList.toggle('cm-full', on);
    document.documentElement.classList.toggle('cm-locked', on);
    Array.prototype.forEach.call(document.querySelectorAll('.site-header, .site-footer, .skip, main > :not(.cmap), .cm-head, .cm-acts'), function (el) { el.inert = on; });
    var b = $('[data-act="full"]');
    b.setAttribute('aria-label', on ? 'Leave full screen' : 'Full screen');
    b.title = on ? 'Leave full screen' : 'Full screen';
    b.classList.toggle('on', on);
    if (on && document.documentElement.requestFullscreen) document.documentElement.requestFullscreen().catch(function () {});
    else if (!on && document.fullscreenElement) document.exitFullscreen();
    layout();
  };
  document.addEventListener('fullscreenchange', function () { if (full && !document.fullscreenElement) setFull(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && full && !document.fullscreenElement && !$('dialog[open]')) setFull(false); });
  var copy = function (words, done) {
    var ask = function () { window.prompt('Copy this link:', words); };
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(words).then(function () { say(done); }, ask); else ask();
  };
  var acts = {
    show: function () { openShow(0); },
    check: openCheck,
    print: function () { hush(); printer.showModal(); },
    picture: picture,
    link: function () {
      copy(location.origin + location.pathname + '#map=' + pack.pack({ name: title(), cities: items.map(function (it) { return { st: it.st, name: it.n }; }) }),
        'Class link copied. It opens this map on any computer' + (items.some(function (it) { return it.w; }) ? ', without the names of your students.' : '.'));
    },
    mine: function () { add(mine()); },
    night: function () { setNight(!night); },
    full: function () { setFull(!full); },
    mix: function () {
      var from = items.map(function (it) { return it.el.getBoundingClientRect(); }), old = items.slice(), i, j, x;
      for (i = items.length - 1; i > 0; i--) { j = Math.floor(Math.random() * (i + 1)); x = items[i]; items[i] = items[j]; items[j] = x; }
      draw();
      save();
      if (!calm.matches) items.forEach(function (it) {
        var a = from[old.indexOf(it)], b = it.el.getBoundingClientRect();
        if (it.el.animate) it.el.animate([{ transform: 'translate(' + (a.left - b.left) + 'px,' + (a.top - b.top) + 'px)' }, { transform: 'none' }], { duration: 800, easing: 'cubic-bezier(.3,.8,.3,1)' });
      });
      say('Everyone has new neighbors. What can they trade?');
    },
    fresh: function () { openClass(newClass()); box.focus(); },
    rename: function () { renaming = true; drawTabs(); },
    drop: function () {
      var c = cls, i = book.list.indexOf(c);
      mark();
      book.list.splice(i, 1);
      openClass(book.list[Math.min(i, book.list.length - 1)] || null);
      say(c.name + ' is deleted.', true);
    },
    undo: function () {
      if (!was) return;
      book = JSON.parse(was.book);
      cls = classOf(was.id);
      items = was.items;
      was = null;
      want = '';
      if (dlg.open) dlg.close();
      draw();
      save();
      hush();
    },
    hush: hush,
    prev: function () { step(-1); },
    next: function () { step(1); },
    auto: function () { setAuto(!auto); },
    edit: function () { edit.hidden = !edit.hidden; edit.elements.city.value = items[at].n; edit.elements.who.value = items[at].w; if (!edit.hidden) edit.elements.city.focus(); setAuto(false); },
    remove: function () {
      var it = items[at], name = nameOf(it);
      mark();
      items = items.filter(function (x) { return x !== it; });
      if (at >= items.length) at = Math.max(0, items.length - 1);
      draw();
      save();
      if (items.length) drawShow(1); else dlg.close();
      say(name + ' is off the map.', true);
    },
    close: function (b) { b.closest('dialog').close(); }
  };
  root.addEventListener('click', function (e) {
    var b = e.target.closest('[data-act], [data-print]');
    if (b && b.dataset.print) printAs(b.dataset.print);
    else if (b && acts[b.dataset.act]) acts[b.dataset.act](b);
  });
  [check, printer].forEach(function (d) { d.addEventListener('click', function (e) { if (e.target === d) d.close(); }); });      // beside the window

  // ---------- Start ----------
  // A class link adds its class to the ones of this browser, or opens it if it is there already.
  var fromLink = function () {
    var m = /[#&]map=([\w-]+)/.exec(location.hash), got, list, c;
    if (location.hash === '#mine') {
      list = mine();
      if (list.length) {
        c = book.list.filter(function (x) { return x.mine; })[0] || newClass('My cities');
        c.mine = true;
        c.cities = list.map(function (x) { return [x.code, '', '']; });
        openClass(c);
      }
      return list.length > 0;
    }
    if (!m) return false;
    try { history.replaceState(null, '', location.pathname); } catch (e) {}
    got = pack.unpack(m[1]);
    if (!got || !got.codes.length) { say('This class link is broken. Copy it again, or ask for a new one.', false, true); return false; }
    list = got.codes.map(function (x) { return cityOf(x); }).filter(Boolean).map(function (x) { return [x.c, x.n, '']; });
    var same = function (x) { return JSON.stringify(x.cities.map(function (y) { return [y[0], y[1]]; })) === JSON.stringify(list.map(function (y) { return [y[0], y[1]]; })); };
    c = book.list.filter(same)[0] || newClass(text(got.name));
    if (!c.cities.length) c.cities = list;
    openClass(c);
    if (got.codes.length < got.of) say('This link was cut off on its way: ' + got.codes.length + ' of ' + got.of + ' cities came through. Ask for it again.', false, true);
    return true;
  };
  book = readBook();
  example = all('.cm-city').map(function (li) {
    var it = cityOf(li.dataset.code, li.dataset.name), pic = li.querySelector('.cm-pic');
    it.el = li;
    it.eg = pic.src.replace('260', '520');
    it.day = { el: pic, w: 520 };
    return it;
  });
  night = !!dusk && dusk.kept();
  drawNight();
  if (!fromLink()) openClass(classOf(book.on) || book.list[0] || null);
  drawMine();
  setAuto(false);
  window.addEventListener('hashchange', fromLink);
  window.addEventListener('pageshow', function (e) { if (e.persisted) { drawMine(); if (dusk && dusk.kept() !== night) setNight(!night); } });
  var size = [stage.clientWidth, stage.clientHeight];
  new ResizeObserver(function () {
    if (stage.clientWidth === size[0] && (!full || stage.clientHeight === size[1])) return;
    size = [stage.clientWidth, stage.clientHeight];
    layout();
  }).observe(stage);
  root.classList.add('is-on');
})();
