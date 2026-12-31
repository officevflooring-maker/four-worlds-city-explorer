// The classes a teacher keeps in this browser (atlas.class), and the City Builder links students send: found in any pasted text,
// with the names next to them. Used by the class map (classmap.js) and the Class Atlas Kit (classatlaspage.js). Nothing is
// sent anywhere: a class is in this browser only.
// ClassBook(art). art: how to read a city's code (CityPaint in citypaint.js).
//   read() → {on: the id of the class in use, list: [{id, name, cities: [[code, name, who]]}]}      write(book) → saved or not
//   add(book, name) → a new class in it      clean(text) → a name without what doesn't belong in one
//   city(code, name, who) → {c: code, n: name, w: who built it, st: the city, met: the needs it meets}, or null
//   links(text) → [{code, who}]      pasted(event) → the same from what is being pasted, or null when no city is in it
//   merge(items, cities, change) → puts cities into items: {fresh, changed, same, more}
window.ClassBook = function (art) {
  'use strict';
  var KEY = 'atlas.class', MOST = 60;
  var clean = function (s) { return typeof s === 'string' ? art.cleanName(s) : ''; };
  var city = function (code, name, who) {
    var got = typeof code === 'string' && art.read(code);
    if (!got || got.state.cells.every(function (c) { return !c.g && !c.b && !c.p; })) return null;
    return { c: art.encode(got.state), n: clean(name) || got.name, w: clean(who), st: got.state, met: art.meets(got.state) };
  };
  var read = function () {
    var b = null, seen = {};
    try { b = JSON.parse(localStorage.getItem(KEY)); } catch (e) {}
    if (!b || typeof b !== 'object' || !Array.isArray(b.list)) b = { on: 0, list: [] };
    b.list = b.list.filter(function (c) {
      if (!c || typeof c !== 'object' || !Number.isInteger(c.id) || c.id < 1 || seen[c.id] || !Array.isArray(c.cities)) return false;
      seen[c.id] = true;
      c.name = clean(c.name);
      c.cities = c.cities.filter(function (x) { return Array.isArray(x) && typeof x[0] === 'string'; }).slice(0, MOST);
      return true;
    });
    return b;
  };
  var write = function (book) { try { localStorage.setItem(KEY, JSON.stringify(book)); return true; } catch (e) { return false; } };
  var add = function (book, name) {
    var id = book.list.reduce(function (m, c) { return Math.max(m, c.id); }, 0) + 1;
    var c = { id: id, name: name || 'Class ' + id, cities: [] };
    book.list.push(c);
    return c;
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
      return /atlas of cities|city builder|build your own city|^(?:\W|new|newer|old|older|updated|final|first|second|my|the|city|link|version)+$/i.test(s) || !/[^\s\d\W]|[^\x00-\x7f]/.test(s) || s.length > 40 ? '' : s;
    }).filter(Boolean)[0] || '';
  };
  // Every link to the City Builder in a text: [{code, who}]
  var links = function (all) {
    var lines = all.split(/\r\n?|\n/), found = [], has = [];
    lines.forEach(function (line, i) {
      var here = [], rest = line.replace(LINK, function (w) {
        var at = Math.max(0, w.search(/https?:|www\.|atlasofcities\.org|(?:#|%23|%2523)city|\/play\//i));
        here.push(w.slice(at));
        return w.slice(0, at) + '\u0001';
      });
      // One name for the whole line (a student's old link and the new one), or a name before (or after) every link
      var names = rest.split('\u0001').map(nameIn), only = names.filter(function (s, k, all) { return s && all.indexOf(s) === k; });
      has[i] = here.length > 0;
      here.forEach(function (u, k) { found.push({ code: codeIn(u), who: only.length === 1 ? only[0] : here.length === 1 ? names[0] || names[1] : names.slice(0, -1).every(Boolean) ? names[k] : !names[0] && names.slice(1).every(Boolean) ? names[k + 1] : '', line: i }); });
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
        out += '\t' + (words.search(LINK) > -1 || /^https?:/.test(words) ? '' : words) + '\t' + href + '\t';   // (a tab first: a document may show the page's title in place of the link, and that is no name)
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
  var pasted = function (e) {
    var clip = e.clipboardData, html = clip && clip.getData('text/html'), words = clip && clip.getData('text/plain') || '', found = links(words), rich;
    var good = function (list) { return list.filter(function (f) { return f.code && art.read(f.code); }).length; };
    if (html) { rich = links(plainOf(html)); if (good(rich) >= good(found)) found = rich; }
    return good(found) ? found : null;
  };
  // Puts cities into a class. The same student, or a city with the same name, from an earlier paste: this is the newer one.
  var merge = function (items, cities) {
    var old = items.slice(), did = { fresh: 0, changed: 0, same: 0, more: 0 };
    cities.forEach(function (c) {
      var key = c.c + '|' + c.n, at;
      if (items.some(function (x) { return x.c + '|' + x.n === key && (!c.w || !x.w || x.w === c.w); })) {
        at = items.filter(function (x) { return x.c + '|' + x.n === key && !x.w; })[0];
        if (at && c.w) at.w = c.w;      // the same city, now with a name
        did.same++;
        return;
      }
      at = old.filter(function (x) { return c.w ? x.w === c.w : !x.w && x.n && x.n === c.n; })[0];
      if (at) { old.splice(old.indexOf(at), 1); items[items.indexOf(at)] = c; did.changed++; return; }
      if (items.length >= MOST) { did.more++; return; }
      items.push(c);
      did.fresh++;
    });
    return did;
  };
  return { MOST: MOST, clean: clean, city: city, read: read, write: write, add: add, links: links, pasted: pasted, merge: merge };
};
