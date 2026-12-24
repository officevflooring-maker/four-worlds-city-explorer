// A class of cities in as few letters as possible: the link of the class map (classmap.js). A link made today must still open
// in years, so nothing here may change for version 1, and every piece keeps its number (build/piece-ids.json).
// CityPack(table): every piece there is or ever was, [code, kind], in the order of their numbers.
//   pack({name, cities: [{st, name}]}): the text for the link. st is a city as citypaint.js reads it.
//   unpack(text): {name, codes: the City Builder's code of each city, of: how many there should be}, or null. A link that was
//   cut off gives the cities before the cut.
// How: a city is told as a row of yes-no questions (is this square empty? is its ground like the one on its left?). The more
// often an answer was yes so far, the shorter a yes gets: an arithmetic coder writes it down in a part of a bit.
window.CityPack = function (table) {
  'use strict';
  var VERSION = '1', ABC = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
  var WORLDS = 'grkmefh', SIZES = [3, 4, 5, 6, 8, 10], GROUND = ['road', 'water', 'grass', 'plaza'];
  var slotOf = function (kind) { return kind === 'g' ? 'g' : kind === 'p' || kind === 'v' ? 'p' : 'b'; };
  // The pieces of each world and slot, in the order of their numbers; count: only the first ones, as a link knows them.
  var shelves = function (count) {
    var s = {};
    table.slice(0, count).forEach(function (t) { var key = t[0][0] + slotOf(t[1]); (s[key] = s[key] || []).push(t[0]); });
    return s;
  };
  // Half an emoji (from a link that was cut) can't stand in an address.
  var safe = function (s) { try { return encodeURIComponent(s); } catch (e) { return encodeURIComponent(s.replace(/[\ud800-\udfff]/g, '')); } };
  var kindOf = {};
  table.forEach(function (t) { kindOf[t[0]] = t[1]; });

  // The coder. With bytes it reads, without them it writes: ask(key, answer) gives the answer back both ways, so that one
  // walk through a city does for writing and for reading. key: which question it is; its answers so far say what to expect.
  var coder = function (bytes) {
    var lo = 0, hi = 0xffffffff, x = 0, at = 0, out = [], seen = {}, sum = 0;
    var next = function () { return at < bytes.length ? bytes[at++] : (at++, 0); };
    if (bytes) for (var i = 0; i < 4; i++) x = (x * 256 + next()) >>> 0;
    return {
      ask: function (key, answer) {
        var s = seen[key] || (seen[key] = { p: 32768, n: 0 }), wide = hi - lo;
        var mid = lo + Math.floor(wide / 65536) * s.p + Math.floor(wide % 65536 * s.p / 65536);
        var yes = bytes ? x <= mid : !!answer;
        if (yes) hi = mid; else lo = mid + 1;
        while (((lo ^ hi) & 0xff000000) === 0) {
          if (bytes) x = ((x << 8) | next()) >>> 0; else out.push(hi >>> 24);
          lo = (lo << 8) >>> 0;
          hi = ((hi << 8) | 255) >>> 0;
        }
        s.p += Math.trunc(((yes ? 65535 : 0) - s.p) / (Math.min(s.n++, 24) + 1.6));
        s.p = Math.max(300, Math.min(65235, s.p));
        sum = (sum * 33 + (yes ? 7 : 1)) & 0xffff;
        return yes;
      },
      sum: function () { return sum & 255; },
      over: function () { return at > bytes.length + 4; },      // reads far behind the end
      done: function () { out.push((lo >>> 24) + 1); return out; }
    };
  };

  // One walk for both ways: c is a city to write, or empty to read one.
  var walker = function (io, shelf) {
    var num = function (key, value, bits) {
      var node = 1;
      for (var i = bits - 1; i >= 0; i--) node = node * 2 + (io.ask(key + ':' + node, value >> i & 1) ? 1 : 0);
      return node - (1 << bits);
    };
    var one = function (key, list, value) {      // one of a list
      var bits = 0;
      while (1 << bits < list.length) bits++;
      return list[num(key, Math.max(0, list.indexOf(value)), bits)];
    };
    var text = function (key, s) {
      var got = '', before = 0, n, c;
      for (n = 0; n < 60; n++) {
        c = s === undefined ? 0 : n < s.length ? s.charCodeAt(n) : 0;
        if (io.ask(key + 'wide' + (before > 127), c > 127)) c = num(key + 'hi', c >> 8, 8) * 256 + num(key + 'lo', c & 255, 8);
        else c = num(key + (before < 33 ? 0 : before > 127 ? 1 : 'aeiou'.indexOf(String.fromCharCode(before | 32)) > -1 ? 2 : 3), c, 7);
        if (!c) break;
        got += String.fromCharCode(c);
        before = c;
      }
      return got;
    };
    // A piece of the city's own world, or of another one
    var piece = function (key, slot, base, code) {
      var own = io.ask(key + 'own', code && code[0] === base), w = own ? base : WORLDS[num(key + 'world', code ? WORLDS.indexOf(code[0]) : 0, 3)];
      return one(key + w, shelf[w + slot] || [''], code) || '';
    };
    return {
      num: num, text: text,
      city: function (c) {
        var write = !!c, base = WORLDS[num('base', write ? WORLDS.indexOf(c.base) : 0, 3)] || 'm', n = one('size', SIZES, write ? c.n : 0) || 6, roads = io.ask('roads', write && c.roads);
        var name = text('n', write ? c.name : undefined), cells = [], k, cell, me, left, up;
        for (k = 0; k < n * n; k++) {
          cell = write ? c.cells[k] : {};
          left = k % n ? cells[k - 1] : null;
          up = k >= n ? cells[k - n] : null;
          me = { g: '', b: '', p: '', t: 0, not: false };
          cells.push(me);
          if (me.not = io.ask('none' + (left ? left.not : '-') + (up ? up.not : '-'), !cell.g && !cell.b && !cell.p)) continue;
          var gl = left ? left.g : '', gu = up ? up.g : '';
          if (left && io.ask('left' + gl.slice(1), (cell.g || '') === gl)) me.g = gl;
          else if (up && gu !== gl && io.ask('up' + gu.slice(1), (cell.g || '') === gu)) me.g = gu;
          else if (io.ask('ground', cell.g)) me.g = piece('g', 'g', base, cell.g);
          if (io.ask('built' + me.g.slice(1), cell.b)) me.b = piece('b', 'b', base, cell.b);
          if (io.ask('who' + me.g.slice(1) + !!me.b, cell.p)) {
            me.p = piece('p', 'p', base, cell.p);
            me.t = num('turn' + kindOf[me.p], cell.t || 0, kindOf[me.p] === 'v' ? 2 : 1);
          }
        }
        var parts = cells.map(function (m) { return [m.g, m.b, m.p && m.p + (m.t ? '!' + m.t : '')].filter(Boolean).join('+'); });
        while (parts.length && !parts[parts.length - 1]) parts.pop();
        return base + n + (roads ? 'r' : '') + ';' + parts.join('.') + (name ? '&name=' + safe(name) : '');
      }
    };
  };

  var LETTER = { egypt: 'g', roman: 'r', medieval: 'k', modern: 'm', green: 'e', future: 'f', heaven: 'h' };
  return {
    pack: function (cls) {
      var io = coder(), w = walker(io, shelves(table.length)), out = '', bits = 0, have = 0;
      w.num('pieces', table.length, 12);
      w.num('cities', cls.cities.length, 7);
      w.text('n', cls.name || '');
      cls.cities.forEach(function (c) {
        w.city({ base: LETTER[c.st.base], n: c.st.n, roads: c.st.roads, cells: c.st.cells, name: c.name || '' });
        w.num('sum', io.sum(), 8);
      });
      io.done().forEach(function (b) {
        bits = bits * 256 + b;
        for (have += 8; have >= 6; have -= 6) { out += ABC[Math.floor(bits / Math.pow(2, have - 6)) & 63]; bits %= Math.pow(2, have - 6); }
      });
      return VERSION + out + (have ? ABC[bits * Math.pow(2, 6 - have)] : '') + 'z';      // z: the end, so that nothing is lost when a program cuts a - from the end of a link
    },
    unpack: function (text) {
      var m = /^1([\w-]{4,}?)z?$/.exec(text || ''), bytes = [], bits = 0, have = 0;
      if (!m) return null;
      m[1].split('').forEach(function (c) {
        bits = bits * 64 + ABC.indexOf(c);
        have += 6;
        if (have >= 8) { have -= 8; bytes.push(Math.floor(bits / (1 << have))); bits %= 1 << have; }
      });
      var io = coder(bytes), first = walker(io, {}), count = first.num('pieces', 0, 12), of, w, name, codes = [], code, sum;
      if (count > table.length || !count) return null;
      w = walker(io, shelves(count));
      of = w.num('cities', 0, 7);
      name = w.text('n');
      while (codes.length < of) {
        code = w.city();
        sum = io.sum();
        if (w.num('sum', 0, 8) !== sum || io.over()) break;
        codes.push(code);
      }
      return { name: name, codes: codes, of: of };
    }
  };
};
