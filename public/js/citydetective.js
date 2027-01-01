// City Detective (/city-detective/): mysteries that play in a family's own City Builder city. Something is missing. Everybody in
// the city says where they were that morning, neighbors say what they saw, and with the map in front of them the family finds out
// who has it and where it is now. Everything happens in the visitor's browser: the city and the names go nowhere.
//   CityDetective.puzzle(town, o)   makes one case and checks it: exactly one person and one place fit all the clues
//   var d = CityDetective(kit, stories)     kit: FoundersKit(data); stories: /assets/city-detective/cases.json (build/citydetective.php)
//   d.open(code, {name, people, level, number, paper, print, parts, sealed})   → a promise of {city, puzzle, title, im, plan, parts: [{id, name, pages}]}
// The same city, level and case number always give the same case, whoever plays in it.
(function () {
  'use strict';
  // ---------- The puzzle: no pictures, only squares ----------
  var hash = function (s) { var h = 2166136261, k; for (k = 0; k < s.length; k++) { h ^= s.charCodeAt(k); h = Math.imul(h, 16777619); } return h >>> 0; };
  var dice = function (seed) { var a = seed >>> 0; return function () { a = (a + 0x6d2b79f5) | 0; var t = Math.imul(a ^ (a >>> 15), 1 | a); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; };
  var LEVELS = {
    easy: { people: 4, hours: 3, clues: 3, steps: 4, kinds: ['row', 'col', 'next', 'not', 'side'] },
    middle: { people: 5, hours: 4, clues: 4, steps: 5, kinds: ['row', 'col', 'next', 'not', 'side', 'far', 'never', 'walk', 'steps', 'met', 'alone'] },
    hard: { people: 6, hours: 4, clues: 6, steps: 6, wrong: 1, kinds: ['row', 'col', 'next', 'side', 'far', 'never', 'walk', 'steps', 'met', 'alone', 'total'] },
  };
  var HOURS = ['9:00', '10:00', '11:00', '12:00'], COMPASS = { north: [0, -1], south: [0, 1], west: [-1, 0], east: [1, 0] }, LET = 'ABCDEFGHIJ';
  var far = function (a, b) { return Math.abs(a.x - b.x) + Math.abs(a.y - b.y); };
  var square = function (s) { return LET.charAt(s.x) + (s.y + 1); };
  var blocks = function (n) { return n + (n === 1 ? ' block ' : ' blocks '); };
  var blocks0 = function (n) { return n + (n === 1 ? ' block' : ' blocks'); };
  // From a to b in words: "2 blocks north and 1 block east".
  var way = function (a, b) { var x = b.x - a.x, y = b.y - a.y, w = []; if (y) w.push(blocks(Math.abs(y)) + (y < 0 ? 'north' : 'south')); if (x) w.push(blocks(Math.abs(x)) + (x < 0 ? 'west' : 'east')); return w.join(' and '); };

  // town: {n, stops: [{x, y, the}]}: the squares with a building whose name is there only once. o: {level, people: [names], seed}
  var puzzle = function (town, o) {
    var L = LEVELS[o.level], R = dice(hash(o.seed)), S = town.stops, H = L.hours, P = L.people, tries, k;
    var pick = function (a) { return a[Math.floor(R() * a.length)]; };
    var mix = function (a) { a = a.slice(); for (var i = a.length - 1; i > 0; i--) { var j = Math.floor(R() * (i + 1)), t = a[i]; a[i] = a[j]; a[j] = t; } return a; };
    if (S.length < 6) return null;

    // Everybody's morning: one place for every hour, never the same place twice, not too far to walk.
    var walks = function () {
      var all = [], h, i, r, near, other, limit = L.steps, seen = {};
      for (i = 0; i < P; i++) {
        r = [pick(S)];
        for (h = 1; h < H; h++) {
          near = S.filter(function (s) { return r.indexOf(s) < 0 && far(s, r[h - 1]) <= limit; });
          // Now and then two people are at the same place at the same hour.
          other = o.level !== 'easy' && i && R() < .3 ? near.filter(function (s) { return all.filter(function (q) { return q[h] === s; }).length === 1; }) : [];
          if (!near.length) near = S.filter(function (s) { return r.indexOf(s) < 0; });
          r.push(pick(other.length ? other : near));
        }
        if (o.level === 'easy' && all.some(function (q) { return q.some(function (s, h) { return s === r[h]; }); }) && R() < .8) { i--; if (++near.tries > 9) return null; if (!seen.n) seen.n = 0; if (++seen.n > 60) return null; continue; }
        all.push(r);
      }
      for (h = 0; h < H; h++) for (i = 0; i < P; i++) if (all.filter(function (q) { return q[h] === all[i][h]; }).length > 2) return null;
      return all;
    };

    // ---------- What the neighbors saw: each clue is a question that is true or not for a walk ----------
    var ask = function (c, r, all) {
      var s = r[c.h], t = r[c.h + 1];
      switch (c.kind) {
        case 'row': return s.y === c.v;
        case 'col': return s.x === c.v;
        case 'next': return far(s, c.at) === 1;
        case 'far': return far(s, c.at) === c.v;
        case 'not': return s !== c.at;
        case 'side': return (s.x - c.at.x) * COMPASS[c.v][0] + (s.y - c.at.y) * COMPASS[c.v][1] > 0;
        case 'never': return r.every(function (q) { return q[c.axis] !== c.v; });
        case 'walk': return (t.x - s.x) * COMPASS[c.v][0] + (t.y - s.y) * COMPASS[c.v][1] > 0;
        case 'steps': return far(s, t) === c.v;
        case 'met': return all.some(function (q) { return q !== r && q[c.h] === s; });
        case 'alone': return !all.some(function (q) { return q !== r && q[c.h] === s; });
        case 'total': return r.reduce(function (n, q, h) { return h ? n + far(q, r[h - 1]) : 0; }, 0) > c.v;
      }
    };
    var clues = function () {
      var out = [], h, v, n = town.n, kinds = L.kinds, can = function (k) { return kinds.indexOf(k) >= 0; };
      for (h = 0; h < H; h++) {
        if (can('row')) for (v = 0; v < n; v++) out.push({ kind: 'row', h: h, v: v }, { kind: 'col', h: h, v: v });
        S.forEach(function (at) {
          if (can('next')) out.push({ kind: 'next', h: h, at: at });
          if (can('not')) out.push({ kind: 'not', h: h, at: at });
          if (can('far')) out.push({ kind: 'far', h: h, at: at, v: 2 }, { kind: 'far', h: h, at: at, v: 3 });
          if (can('side')) Object.keys(COMPASS).forEach(function (d) { out.push({ kind: 'side', h: h, at: at, v: d }); });
        });
        if (can('met')) out.push({ kind: 'met', h: h }, { kind: 'alone', h: h });
        if (h < H - 1 && can('walk')) { Object.keys(COMPASS).forEach(function (d) { out.push({ kind: 'walk', h: h, v: d }); }); for (v = 1; v <= L.steps; v++) out.push({ kind: 'steps', h: h, v: v }); }
      }
      if (can('never')) for (v = 0; v < n; v++) out.push({ kind: 'never', axis: 'y', v: v }, { kind: 'never', axis: 'x', v: v });
      if (can('total')) for (v = 4; v < 13; v++) out.push({ kind: 'total', v: v });
      return out;
    };
    var ALL = clues(), family = { row: 'line', col: 'line', never: 'never', met: 'met', alone: 'met' };
    var kin = function (c) { return family[c.kind] || c.kind; };
    // Clues that leave one person: every one of them is needed, and no kind comes too often.
    var choose = function (all, who) {
      var others = all.filter(function (r, i) { return i !== who; }), t, best = null;
      var marks = ALL.map(function (c) { return { c: c, me: ask(c, all[who], all), no: others.map(function (r) { return !ask(c, r, all); }) }; });
      var good = marks.filter(function (m) { var n = m.no.filter(Boolean).length; return m.me && n && n < others.length; }), bad = L.wrong ? marks.filter(function (m) { return !m.me && ['row', 'col', 'next', 'side', 'far', 'walk', 'steps'].indexOf(m.c.kind) >= 0 && m.no.some(Boolean); }) : [];
      var shelf = {}; good.forEach(function (m) { (shelf[m.c.kind] = shelf[m.c.kind] || []).push(m); });
      var shelves = Object.keys(shelf);
      if (!shelves.length) return null;
      for (t = 0; t < 260; t++) {
        var set = [], kinds = {}, hours = {}, left, m, tries2 = 0, score;
        if (L.wrong) { if (!bad.length) return null; m = pick(bad); set.push(m); kinds[kin(m.c)] = 1; }
        while (set.length < L.clues && tries2++ < 60) {
          m = pick(shelf[pick(shelves)]);
          if (set.indexOf(m) >= 0 || (kinds[kin(m.c)] || 0) >= (o.level === 'easy' ? 2 : kin(m.c) === 'never' || kin(m.c) === 'met' ? 1 : 2)) continue;
          if (set.some(function (x) { return x.c.h === m.c.h && x.c.at && x.c.at === m.c.at; })) continue;
          set.push(m); kinds[kin(m.c)] = (kinds[kin(m.c)] || 0) + 1;
        }
        if (set.length < L.clues) continue;
        left = others.map(function (r, i) { return set.filter(function (x) { return x.no[i]; }).length; });
        if (left.some(function (n) { return n < (L.wrong ? 2 : 1); })) continue;
        if (!L.wrong && !set.every(function (x) { return others.some(function (r, i) { return x.no[i] && left[i] === 1; }); })) continue;
        set.forEach(function (x) { hours[x.c.h] = 1; });
        score = Object.keys(kinds).length * 2 + Object.keys(hours).length - Math.abs(left.reduce(function (a, b) { return a + b; }, 0) - others.length * (L.wrong ? 2.4 : 1.3));
        if (!best || score > best.score) best = { score: score, set: set };
        if (best && t > 90) break;
      }
      return best && best.set;
    };

    // ---------- Where it is now: two clues that leave one of that person's places ----------
    var whereAsk = function (c, s) {
      switch (c.kind) {
        case 'row': return s.y === c.v;
        case 'col': return s.x === c.v;
        case 'norow': return s.y !== c.v;
        case 'nocol': return s.x !== c.v;
        case 'next': return far(s, c.at) === 1;
        case 'far': return far(s, c.at) === c.v;
        case 'side': return (s.x - c.at.x) * COMPASS[c.v][0] + (s.y - c.at.y) * COMPASS[c.v][1] > 0;
      }
    };
    var WHERE = (function () {
      var out = [], v;
      for (v = 0; v < town.n; v++) out.push({ kind: 'row', v: v }, { kind: 'col', v: v }, { kind: 'norow', v: v }, { kind: 'nocol', v: v });
      S.forEach(function (at) { out.push({ kind: 'next', at: at }, { kind: 'far', at: at, v: 2 }, { kind: 'far', at: at, v: 3 }); Object.keys(COMPASS).forEach(function (d) { out.push({ kind: 'side', at: at, v: d }); }); });
      return out;
    })();
    var hide = function (r) {
      var t, best = null, a, b, s = pick(r), ok = WHERE.filter(function (c) { return whereAsk(c, s) && c.at !== s; });
      for (t = 0; t < 400; t++) {
        a = pick(ok); b = pick(ok);
        if (!a || a.kind === b.kind || a.at && a.at === b.at) continue;
        var left = function (list) { return r.filter(function (q) { return list.every(function (c) { return whereAsk(c, q); }); }).length; };
        if (left([a, b]) !== 1 || left([a]) < 2 || left([b]) < 2) continue;
        var city = S.filter(function (q) { return whereAsk(a, q) && whereAsk(b, q); }).length, score = Math.min(city, 4) + R();
        if (!best || score > best.score) best = { score: score, set: [a, b] };
      }
      return best && { at: s, clues: best.set };
    };

    // ---------- What everybody says: each line gives one place, sometimes only with the help of another line or another card ----------
    var say = function (all) {
      var near = function (s) { var l = S.filter(function (q) { return q !== s && far(q, s) <= 2 && q.the.length < 25; }); return l.length ? pick(l) : null; }, t, lines;
      for (t = 0; t < 40; t++) {
        lines = all.map(function (r, i) {
          return r.map(function (s, h) {
            var friend = all.findIndex(function (q, j) { return j !== i && q[h] === s; }), b = near(s), x = R();
            if (o.level === 'easy') return h === (i % 2 ? 2 : 1) ? { how: 'dir' } : { how: 'both' };
            if (o.level === 'middle') {
              if (!h) return { how: x < .5 ? 'name' : 'square' };
              if (friend >= 0 && x < .55) return { how: 'met', who: friend };
              if (h === 1 || x < .45) return { how: 'dir' };
              return b && x < .75 ? { how: 'from', at: b } : { how: x < .9 ? 'name' : 'square' };
            }
            if (!h) return x < .5 ? { how: 'back' } : b && x < .8 ? { how: 'from', at: b } : { how: 'square' };
            if (friend >= 0 && x < .6) return { how: 'met', who: friend };
            return x < .5 ? { how: 'dir' } : b && x < .85 ? { how: 'from', at: b } : { how: x < .93 ? 'square' : 'name' };
          });
        });
        // Can every place really be found? Go over the cards again and again, like the players do.
        var known = all.map(function (r) { return r.map(function () { return false; }); }), more = true;
        while (more) {
          more = false;
          lines.forEach(function (r, i) { r.forEach(function (l, h) {
            if (known[i][h]) return;
            if (l.how === 'dir' ? known[i][h - 1] : l.how === 'back' ? known[i][h + 1] : l.how === 'met' ? known[l.who][h] : true) known[i][h] = more = true;
          }); });
        }
        if (known.every(function (r) { return r.every(Boolean); }) && (o.level === 'easy' || lines.every(function (r) { return r.filter(function (l) { return l.how === 'met'; }).length < 2; }))) return lines;
      }
      return null;
    };

    for (tries = 0; tries < 400; tries++) {
      var all = walks(), who, set, hidden, lines;
      if (!all) continue;
      who = Math.floor(R() * P);
      set = choose(all, who);
      if (!set) continue;
      hidden = hide(all[who]);
      if (!hidden) continue;
      lines = say(all);
      if (!lines) continue;
      set = mix(set);
      // The last look: count the crosses of everybody once more. One person is left, or the case is thrown away.
      var table = all.map(function (r) { return set.map(function (m) { return ask(m.c, r, all); }); }), crosses = table.map(function (r) { return r.filter(function (x) { return !x; }).length; }), fit = L.wrong || 0;
      if (crosses.filter(function (n) { return n === fit; }).length !== 1 || crosses[who] !== fit || crosses.some(function (n) { return n < fit; })) continue;
      return { level: o.level, hours: HOURS.slice(0, H), people: o.people.slice(0, P), walks: all, lines: lines, clues: set.map(function (m) { return m.c; }), wrong: L.wrong ? set.findIndex(function (m) { return !m.me; }) : -1, who: who, where: hidden.at, tips: hidden.clues, fits: all[who].map(function (s) { return hidden.clues.map(function (c) { return whereAsk(c, s); }); }), table: table, tries: tries + 1 };
    }
    return null;
  };

  // ---------- The same in words ----------
  var sayLine = function (p, i, h) {
    var l = p.lines[i][h], s = p.walks[i][h], n;
    switch (l.how) {
      case 'name': return 'I was at ' + s.the + '.';
      case 'both': return 'I was at ' + s.the + ' (' + square(s) + ').';
      case 'square': return 'I was on square ' + square(s) + '.';
      case 'dir': return 'Then I walked ' + way(p.walks[i][h - 1], s) + '.';
      case 'from': return 'I was ' + way(l.at, s) + ' of ' + l.at.the + '.';
      case 'met': n = p.people[l.who]; return 'I met ' + n + '. Look on ' + n + '’s card.';
      case 'back': return 'I forgot. From there I walked ' + way(s, p.walks[i][h + 1]) + ' to my ' + p.hours[h + 1] + ' stop.';
    }
  };
  // What gives the basket away ("the ringing"), how people notice it ("heard"), and whether it is more than one thing ("the bees").
  var sayClue = function (p, c, sign, verb, many) {
    var at = c.h === undefined ? '' : p.hours[c.h], next = c.h === undefined ? '' : p.hours[c.h + 1], was = many ? ' were ' : ' was ', Sign = sign.charAt(0).toUpperCase() + sign.slice(1);
    switch (c.kind) {
      case 'row': return 'At ' + at + ' I ' + verb + ' ' + sign + ' in row ' + (c.v + 1) + '.';
      case 'col': return 'At ' + at + ' I ' + verb + ' ' + sign + ' in column ' + LET.charAt(c.v) + '.';
      case 'next': return 'At ' + at + ' ' + sign + was + 'right next to ' + c.at.the + '.';
      case 'far': return 'At ' + at + ' ' + sign + was + 'exactly ' + blocks0(c.v) + ' from ' + c.at.the + '.';
      case 'not': return 'At ' + at + ' I was at ' + c.at.the + '. ' + Sign + was + 'not there.';
      case 'side': return 'At ' + at + ' ' + sign + was + 'farther ' + c.v + ' than ' + c.at.the + '.';
      case 'never': return 'All morning ' + sign + ' did not stop in ' + (c.axis === 'y' ? 'row ' + (c.v + 1) : 'column ' + LET.charAt(c.v)) + '.';
      case 'walk': return 'Between ' + at + ' and ' + next + ' ' + sign + ' went farther ' + c.v + '.';
      case 'steps': return 'Between ' + at + ' and ' + next + ' ' + sign + ' went exactly ' + blocks0(c.v) + '.';
      case 'met': return 'At ' + at + ' ' + sign + was + 'with a helper who was not alone.';
      case 'alone': return 'At ' + at + ' ' + sign + was + 'with a helper who was alone.';
      case 'total': return 'All morning ' + sign + ' went more than ' + blocks0(c.v) + '.';
    }
  };
  var sayTip = function (c) {
    switch (c.kind) {
      case 'row': return 'It is in row ' + (c.v + 1) + '.';
      case 'col': return 'It is in column ' + LET.charAt(c.v) + '.';
      case 'norow': return 'It is not in row ' + (c.v + 1) + '.';
      case 'nocol': return 'It is not in column ' + LET.charAt(c.v) + '.';
      case 'next': return 'It is right next to ' + c.at.the + '.';
      case 'far': return 'It is exactly ' + blocks0(c.v) + ' from ' + c.at.the + '.';
      case 'side': return 'It is farther ' + c.v + ' than ' + c.at.the + '.';
    }
  };
  // ---------- The cities in this browser ----------
  // City Builder keeps them here: 'atlas.cities' is the list, the last one changed first.
  var mine = function () {
    var get = function (k) { try { return JSON.parse(localStorage.getItem(k)); } catch (e) { return null; } }, full = function (x) { return typeof x === 'string' && /[;.+][grkmefh][a-z]/.test(x); };
    var list = get('atlas.cities'), one = get('atlas.city');
    list = (Array.isArray(list) ? list : []).map(function (x) { return x && x.code; }).filter(full);
    return list.length || !full(one) ? list : [one];
  };
  var calledIn = function (code) { var m = /&name=([^&]*)/.exec(code); try { return m ? decodeURIComponent(m[1]) : ''; } catch (e) { return ''; } };

  // ---------- A case in a city ----------
  var COLORS = ['#b3261e', '#1f5fa8', '#2e7d32', '#8a4fb0', '#b85c00', '#00707a'];
  var make = function (kit, stories) {
    var t = kit.tools, T = t.T, para = t.para, box = t.box, rule = t.rule, disc = t.disc, pic = t.pic, INK = t.INK, art = kit.art, data = kit.data;
    var GREY = '#555b66', PALE = '#a9afba';

    // A name has room for 18 letters. A longer one ends after a whole word.
    var short = function (s) { var cut = s.slice(0, 18); return s.length <= 18 ? s : s[18] !== ' ' && cut.indexOf(' ') > 0 ? cut.slice(0, cut.lastIndexOf(' ')) : cut.trim(); };
    // The names: the family's own first, then people of that world.
    var named = function (text, n, world) {
      var out = [], add = function (s) { s = short(String(s).trim().replace(/\s+/g, ' ')); if (s && !out.some(function (x) { return x.toLowerCase() === s.toLowerCase(); })) out.push(s); };
      (Array.isArray(text) ? text : String(text || '').split(/[,;\n]+/)).forEach(add);
      out = out.slice(0, 6);
      // Helpers whose names begin with another letter first, so that each has a mark of its own.
      var fresh = function (s) { return !out.some(function (x) { return x.charAt(0).toLowerCase() === s.charAt(0).toLowerCase(); }); };
      stories.names[world].forEach(function (s) { if (out.length < n && fresh(s)) add(s); });
      stories.names[world].forEach(function (s) { if (out.length < n) add(s); });
      return n ? out.slice(0, n) : out;
    };
    // A short mark for each of them: M, or Mi and Mo when two begin with the same letter.
    var marks = function (names) {
      return names.map(function (n) { var c = Array.from(n), k = 1; while (k < 3 && names.some(function (m) { return m !== n && Array.from(m).slice(0, k).join('').toLowerCase() === c.slice(0, k).join('').toLowerCase(); })) k++; return c.slice(0, k).join(''); });
    };
    // Everything about a case but its pictures. Throws 'empty', 'heaven' or 'few'.
    var solveable = function (code, o) {
      var got = art.read(code), st = got && got.state, c, seen = {}, stops, n = Math.max(1, Math.min(999, Math.round(o.number) || 1)), level = LEVELS[o.level] ? o.level : 'easy', p = null, k, seed, s, e;
      if (!st || !st.cells.some(function (x) { return x.b; })) throw new Error('empty');
      c = t.survey(st, { name: o.name || got.name });
      if (c.heaven) throw new Error('heaven');      // nothing gets lost there
      c.places.forEach(function (q) { seen[q.name] = (seen[q.name] || 0) + q.at.length; });
      stops = c.places.filter(function (q) { return seen[q.name] === 1; }).map(function (q) { return { x: q.k[0] % c.n, y: Math.floor(q.k[0] / c.n), the: t.the(q.name), code: q.code, name: q.name }; });
      if (stops.length > 8) stops = stops.filter(function (q) { return !/(building-materials|public-art)$/.test(q.code); });
      if (stops.length < 6) { e = new Error('few'); e.have = stops.length; throw e; }
      seed = art.encode(st, '');
      for (k = 0; !p && k < 6; k++) p = puzzle({ n: c.n, stops: stops }, { level: level, people: named(o.people, LEVELS[level].people, c.world), seed: [seed, level, n, k].join('|') });
      if (!p) throw new Error('none');
      // The stories take turns, in an order of this city's own.
      s = stories.cases.filter(function (x) { return !x.worlds || x.worlds.indexOf(c.world) >= 0; });
      k = dice(hash(seed + 'story'));
      s = s.map(function (x) { return [k(), x]; }).sort(function (a, b) { return a[0] - b[0]; })[(n - 1) % s.length][1];
      p.story = s; p.number = n; p.marks = marks(p.people); p.stops = stops; p.city = c; p.state = st;
      p.fill = function (text) { var who = p.people[p.who]; return text.replace(/\{city\}/g, c.name === 'My City' ? 'the city' : c.name).replace(/\{n\}/g, t.word(p.people.length)).replace(/\{who\}/g, who); };
      // Who tells each clue: somebody who works at a place in this city.
      var used = {}, r = dice(hash(seed + level + n + 'who')), all = c.places.slice().map(function (q) { return [r(), q]; }).sort(function (a, b) { return a[0] - b[0]; }).map(function (q) { return q[1]; });
      p.tellers = p.clues.map(function (cl) {
        var at = cl.kind === 'not' ? c.places.filter(function (q) { return q.code === cl.at.code; })[0] : all.filter(function (q) { return data.jobs[q.code] && !used[q.code] && !(cl.at && cl.at.code === q.code); })[0] || all.filter(function (q) { return !used[q.code]; })[0] || all[0], job = data.jobs[at.code];
        used[at.code] = 1;
        return { code: at.code, name: job ? 'The ' + t.low(job[0]) : 'A neighbor at ' + t.the(at.name) };
      });
      p.says = p.people.map(function (x, i) { return p.hours.map(function (h, j) { return sayLine(p, i, j); }); });
      p.hints = p.clues.map(function (cl) { return sayClue(p, cl, s.sign, s.verb, s.many); });
      p.notes = p.tips.map(sayTip);
      return p;
    };

    // ---------- Small drawings ----------
    // A basket with a blue cloth: every helper has the same.
    var basket = function (ctx, x, y, w) {
      var k = w / 60, X = function (v) { return x + v * k; }, Y = function (v) { return y + v * k; };
      ctx.strokeStyle = '#8a5a22'; ctx.lineWidth = 3.4 * k; ctx.beginPath(); ctx.moveTo(X(9), Y(24)); ctx.bezierCurveTo(X(10), Y(-6), X(50), Y(-6), X(51), Y(24)); ctx.stroke();
      ctx.beginPath(); ctx.moveTo(X(5), Y(26)); ctx.lineTo(X(55), Y(26)); ctx.lineTo(X(48), Y(52)); ctx.lineTo(X(12), Y(52)); ctx.closePath(); ctx.fillStyle = '#c98f45'; ctx.fill();
      ctx.lineWidth = 1.1 * k; ctx.strokeStyle = '#8a5a22'; ctx.stroke();
      [33, 40, 46.5].forEach(function (v) { rule(ctx, X(6 + (v - 26) * .27), Y(v), X(54 - (v - 26) * .27), Y(v), '#9c6a2c', .9 * k); });
      [16, 23, 30, 37, 44].forEach(function (v) { rule(ctx, X(v), Y(28), X(30 + (v - 30) * .78), Y(51), '#9c6a2c', .9 * k); });
      ctx.beginPath(); ctx.moveTo(X(3), Y(27)); ctx.bezierCurveTo(X(10), Y(14), X(22), Y(13), X(30), Y(17)); ctx.bezierCurveTo(X(38), Y(12), X(51), Y(15), X(57), Y(27)); ctx.lineTo(X(49), Y(35)); ctx.lineTo(X(41), Y(28)); ctx.lineTo(X(31), Y(37)); ctx.lineTo(X(20), Y(28)); ctx.lineTo(X(11), Y(34)); ctx.closePath();
      ctx.fillStyle = '#3f74b8'; ctx.fill(); ctx.strokeStyle = '#2a5288'; ctx.lineWidth = .9 * k; ctx.stroke();
      [[13, 22], [24, 21], [36, 20], [47, 22], [31, 29], [20, 25.5], [42, 25.5]].forEach(function (d) { disc(ctx, X(d[0]), Y(d[1]), 1.3 * k, '#fff'); });
    };
    var tag = function (ctx, p, i, x, y, r) { disc(ctx, x, y, r, COLORS[i]); T(ctx, p.marks[i], x, y + r * .36, { f: 'N', s: r * (p.marks[i].length > 1 ? .82 : 1.05), c: '#fff', a: 'c' }); };
    var head = function (ctx, W, m, title, line, p) {
      T(ctx, title, m, m + 24, { f: 'D', s: 27, c: p.city.look.ink, max: W - 2 * m - 172 });
      if (line) para(ctx, line, m, m + 41, W - 2 * m, { f: 'I', s: 10.6, lead: 14, c: GREY });
      T(ctx, 'Case No. ' + p.number, W - m, m + 11, { f: 'N', s: 8, c: p.city.look.accent, a: 'r', t: .08, up: 1 });
      T(ctx, p.story.title, W - m, m + 23, { f: 'I', s: 10.6, c: GREY, a: 'r', max: 124 });
    };
    var cut = function (ctx, x, y, w, h) { ctx.strokeStyle = PALE; ctx.lineWidth = .8; ctx.setLineDash([4, 3]); ctx.strokeRect(x, y, w, h); ctx.setLineDash([]); };
    var LEVEL = { easy: 'Level 1', middle: 'Level 2', hard: 'Level 3' };

    // ---------- The pages: (ctx, W, H, p, A) ----------
    // 1: the paper of the day, with what happened and how to solve it.
    var extra = function (ctx, W, H, p, A) {
      var m = 34, w = W - 2 * m, c = p.city, ink = c.look.ink, acc = c.look.accent, y = m + 30, name = c.name === 'My City' ? 'City' : c.name.replace(/^the\s+/i, '');
      box(ctx, m, m - 2, 58, 21, 3, '#b3261e'); T(ctx, 'Extra!', m + 29, m + 13, { f: 'D', s: 14, c: '#fff', a: 'c' });
      T(ctx, 'Case No. ' + p.number, W - m, m + 7, { f: 'N', s: 8.4, c: acc, a: 'r', t: .08, up: 1 }); T(ctx, LEVEL[p.level], W - m, m + 19, { f: 'I', s: 10.6, c: GREY, a: 'r' });
      T(ctx, 'The ' + name + ' ' + (c.look.paper || 'News'), W / 2, y - 8, { f: 'D', s: 31, c: ink, a: 'c', max: w - 156 });
      y += 7; rule(ctx, m, y, W - m, y, ink, 1.8); rule(ctx, m, y + 3.4, W - m, y + 3.4, ink, .6);
      y += 46;
      T(ctx, p.story.head, W / 2, y, { f: 'D', s: 40, c: INK, a: 'c', max: w });
      y += 15;
      var ph = H > 800 ? 256 : 222, cv = A.scene('case', function (k) { return t.scene(c, A.day, w, ph, k, [10, 8, w - 20, ph - 14]); });
      ctx.drawImage(cv, m, y, w, ph); ctx.strokeStyle = ink; ctx.lineWidth = .8; ctx.strokeRect(m, y, w, ph);
      y += ph + 24;
      // What happened, and what the neighbors noticed.
      var left = w * .62, end = para(ctx, p.fill(p.story.text), m, y, left, { s: 12.4, lead: 17 }), bx = m + left + 20, bw = w - left - 20, by = y - 13, bh = Math.max(end - y + 6, 112);
      box(ctx, bx, by, bw, bh, 7, c.look.soft, null);
      basket(ctx, bx + bw / 2 - 27, by + 9, 54);
      para(ctx, p.fill(p.story.trace), bx + 12, by + 75, bw - 24, { f: 'I', s: 11.2, lead: 14.4, a: 'c' });
      y = by + bh + 27;
      T(ctx, 'How to solve it', m, y, { f: 'D', s: 18, c: acc });
      var wrong = p.level === 'hard', steps = [
        'Cut out the helper cards and the clues. Fold and tape the answer without reading it. Keep the two notes about the basket for later.',
        'Give out the helper cards and read them aloud. Anybody can be the one, even you. Write every stop on the detective’s map and in the table: “' + p.marks[0] + ' 9:00” is where ' + p.people[0] + ' was at nine.',
        'Read the clues one by one. On the detective’s sheet, put a cross next to each helper who doesn’t fit the clue.',
        wrong ? 'Careful: one neighbor made a mistake. So the helper who has the basket has exactly one cross. All the others have two or more.' : 'One helper is left without a cross. That is the one with the basket.',
        'Now read the two notes. They lead you to the stop where the basket is. Agree on an answer, and open the sealed page.',
      ], gap = 24, col = (w - gap) / 2, ys = [y + 22, y + 22];
      steps.forEach(function (s, n) {
        var side = n < 3 ? 0 : 1, x = m + side * (col + gap);
        disc(ctx, x + 8, ys[side] - 3.4, 8.5, c.look.deep); T(ctx, n + 1, x + 8, ys[side], { f: 'N', s: 9, c: '#fff', a: 'c' });
        ys[side] = para(ctx, s, x + 24, ys[side], col - 24, { s: 10.8, lead: 14.2 }) + 7;
      });
      var x = m + col + gap, yy = ys[1] + 2, from = yy - 8;
      T(ctx, 'Detective words', x + 11, yy + 8, { f: 'D', s: 12.5, c: acc });
      yy += 23;
      ['C4 is column C, row 4. North is up.', 'A block is one square. Count up, down and sideways, never diagonally.', 'Next to: the two squares share a side.', 'Farther north: in a row closer to the top. The same row is not farther.'].concat(wrong ? ['“I forgot”: find the next stop first, then walk back.'] : []).forEach(function (s) { yy = para(ctx, s, x + 11, yy, col - 22, { s: 9.8, lead: 12.4 }) + 2.5; });
      box(ctx, x, from, col, yy - from - 5, 6, null, acc, .9);
    };

    // 2: the map of the city and the list of its places.
    var map = function (ctx, W, H, p, A) {
      var m = 30, c = p.city, by = {}, list = [], y = m + 50, rows, lead, q, x, cw;
      head(ctx, W, m, 'Map of ' + c.name, 'Find a place in the list. Its letter and number lead you to the square.', p);
      c.places.forEach(function (s) { if (by[s.name]) by[s.name].at = by[s.name].at.concat(s.at); else list.push(by[s.name] = { name: s.name, at: s.at.slice() }); });
      list.sort(function (a, b) { return a.name < b.name ? -1 : 1; });
      rows = Math.ceil(list.length / 4); lead = rows > 14 ? 9.8 : 12.4; q = Math.min(W - 2 * m - 16, H - m - y - 44 - rows * lead); x = (W - q) / 2 + 7;
      y += 20;
      t.chart(ctx, x, y, q, c, A);
      t.compass(ctx, W - m - 148, m + 17, 11, c);
      y += q + 21; cw = (W - 2 * m) / 4;
      list.forEach(function (s, n) {
        var cx = m + Math.floor(n / rows) * cw, cy = y + n % rows * lead, a = T(ctx, s.at.join(' '), cx + cw - 12, cy, { f: 'N', s: Math.min(8.2, lead - 3), c: c.look.accent, a: 'r', max: cw * .45 });
        T(ctx, s.name, cx, cy, { s: Math.min(9.2, lead - 2), max: cw - 18 - a.w });
      });
    };

    // 3: the same squares, empty, to write everybody's stops on.
    var notes = function (ctx, W, H, p) {
      var m = 30, c = p.city, n = c.n, y = m + 74, q = Math.min(W - 2 * m - 16, H - y - m - 60), s = q / n, x = (W - q) / 2 + 7, k, tint = { road: '#eae5da', water: '#dcebf6' };
      head(ctx, W, m, 'The detective’s map', 'Write everybody’s stops here: “' + p.marks[0] + ' 9:00” is where ' + p.people[0] + ' was at nine.', p);
      c.st.cells.forEach(function (e, at) {
        var g = (/~(road|water)$/.exec(e.g || '') || [])[1], X = x + at % n * s, Y = y + Math.floor(at / n) * s;
        if (g) { ctx.fillStyle = tint[g]; ctx.fillRect(X, Y, s, s); }
        if (e.b && t.P[e.b].kind === 'b') para(ctx, t.place(e.b).name, X + 2.5, Y + Math.min(9, s * .17), s - 5, { s: Math.max(5.2, Math.min(7.6, s * .105)), lead: Math.max(5.8, Math.min(8.6, s * .12)), c: GREY, a: 'c' });
      });
      for (k = 0; k <= n; k++) { rule(ctx, x + k * s, y, x + k * s, y + q, k % n ? PALE : c.look.ink, k % n ? .7 : 1.6); rule(ctx, x, y + k * s, x + q, y + k * s, k % n ? PALE : c.look.ink, k % n ? .7 : 1.6); }
      for (k = 0; k < n; k++) { T(ctx, LET.charAt(k), x + (k + .5) * s, y - 7, { f: 'N', s: 11, c: c.look.ink, a: 'c' }); T(ctx, k + 1, x - 11, y + (k + .5) * s + 4, { f: 'N', s: 11, c: c.look.ink, a: 'c' }); }
      t.compass(ctx, W - m - 148, m + 17, 11, c);
      y += q + 30;
      var gap = (W - 2 * m) / p.people.length;
      p.people.forEach(function (who, i) { tag(ctx, p, i, m + gap * i + 11, y, 10); T(ctx, who, m + gap * i + 26, y + 4, { s: 12, max: gap - 34 }); });
    };

    // 4: what everybody did that morning. In level 1 each stop has its picture.
    var cards = function (ctx, W, H, p, A) {
      var m = 24, gap = 10, rows = Math.ceil(p.people.length / 2), w = (W - 2 * m - gap) / 2, h = (H - 2 * m - (rows - 1) * gap) / rows, big = rows === 2;
      var c0 = p.city;
      p.people.forEach(function (who, i) {
        var x = m + i % 2 * (w + gap), y = m + Math.floor(i / 2) * (h + gap), easy = p.level === 'easy', step = (h - 62) / p.hours.length, yy = y + 62 + step / 2 - 8;
        cut(ctx, x, y, w, h);
        box(ctx, x + 7, y + 7, w - 14, 46, 6, COLORS[i]);
        disc(ctx, x + 31, y + 30, 15, '#fff'); T(ctx, p.marks[i], x + 31, y + 35.5, { f: 'N', s: p.marks[i].length > 1 ? 12.5 : 16, c: COLORS[i], a: 'c' });
        T(ctx, who, x + 54, y + 31, { f: 'D', s: 21, c: '#fff', max: w - 130 }); T(ctx, 'My morning', x + 54, y + 44, { f: 'I', s: 9.6, c: '#fff' });
        basket(ctx, x + w - 62, y + 9, 46);
        p.hours.forEach(function (hour, k) {
          var tx = x + (big ? 64 : 56), tw = w - (big ? 78 : 70) - (easy ? 76 : 0), o = { s: big ? 14 : 11.8, lead: big ? 18.4 : 14.8, dry: true }, high = para(ctx, p.says[i][k], tx, 0, tw, o), mid = y + 60 + (k + .5) * step, at = mid - high / 2 + o.lead * .72;
          o.dry = false;
          T(ctx, hour, x + 14, at, { f: 'N', s: big ? 12 : 10.5, c: COLORS[i] });
          para(ctx, p.says[i][k], tx, at, tw, o);
          // A stop that has to be found on the map gets a question mark.
          if (easy && p.lines[i][k].how === 'both') pic(ctx, A.im(p.walks[i][k].code), x + w - 88, mid - step / 2 + 10, 76, step - 20, false, true);
          else if (easy) { disc(ctx, x + w - 50, mid, 21, c0.look.soft); T(ctx, '?', x + w - 50, mid + 9, { f: 'D', s: 25, c: COLORS[i], a: 'c' }); }
          if (k) rule(ctx, x + 14, y + 60 + k * step, x + w - 14, y + 60 + k * step, '#dfe2e8', .7);
        });
      });
    };

    // 5: the clues, and the two notes for later.
    var clues = function (ctx, W, H, p, A) {
      var m = 24, gap = 10, c = p.city, n = p.clues.length, w = (W - 2 * m - gap) / 2, one = n < 4, rows = one ? n : Math.ceil(n / 2), h, y = m + 52;
      h = Math.min(one ? 146 : 188, (H - y - m - 30 - (rows + 1) * gap) / (rows + 1));
      head(ctx, W, m, 'What the neighbors noticed', p.level === 'hard' ? 'One of these neighbors made a mistake.' : 'Cut out the clues and read them one at a time.', p);
      p.hints.forEach(function (s, k) {
        var x = m + (one ? 0 : k % 2) * (w + gap), yy = y + (one ? k : Math.floor(k / 2)) * (h + gap), W2 = one ? 2 * w + gap : w, px = one ? 128 : 84;
        cut(ctx, x, yy, W2, h);
        box(ctx, x + 7, yy + 7, px, h - 14, 6, c.look.soft); pic(ctx, A.im(p.tellers[k].code), x + 13, yy + (one ? 14 : 30), px - 12, h - (one ? 28 : 46), false, true);
        disc(ctx, x + 20, yy + 20, 10.5, c.look.deep); T(ctx, k + 1, x + 20, yy + 24.2, { f: 'N', s: 11.5, c: '#fff', a: 'c' });
        var end = para(ctx, p.tellers[k].name, x + px + 18, yy + (one ? 34 : 24), W2 - px - 30, { f: 'I', s: one ? 13 : 11.4, lead: 14, c: c.look.accent });
        para(ctx, '“' + s + '”', x + px + 18, end + (one ? 14 : 7), W2 - px - 30, { s: one ? 18 : 13.6, lead: one ? 24 : 18 });
      });
      y += rows * (h + gap) + 20;
      T(ctx, 'For later: where is the basket now?', m, y, { f: 'D', s: 15, c: c.look.accent }); T(ctx, 'Keep these two face down until you know who has it.', W - m, y, { f: 'I', s: 10, c: GREY, a: 'r' });
      y += 10;
      p.notes.forEach(function (s, k) {
        var x = m + k * (w + gap), hh = Math.min(116, H - m - y);
        cut(ctx, x, y, w, hh);
        basket(ctx, x + 14, y + hh / 2 - 27, 54);
        T(ctx, 'Basket note ' + (k + 1), x + 84, y + hh / 2 - 22, { f: 'D', s: 14, c: c.look.deep });
        para(ctx, 'The basket is at one of the helper’s stops. ' + s, x + 84, y + hh / 2 - 4, w - 98, { s: 11.8, lead: 15.4 });
      });
    };

    // 6: the sheet with the two tables.
    var sheet = function (ctx, W, H, p) {
      var m = 34, w = W - 2 * m, c = p.city, y = m + 66, nw = 132, rh = Math.min(48, (H - m - y - 300) / 2 / p.people.length), hard = p.level === 'hard';
      head(ctx, W, m, 'The detective’s sheet', 'Print one for the whole team, or one for everybody.', p);
      var table = function (title, line, cols, cw) {
        T(ctx, title, m, y, { f: 'D', s: 16.5, c: c.look.accent }); T(ctx, line, W - m, y, { f: 'I', s: 10.4, c: GREY, a: 'r' });
        y += 11;
        var full = nw + cols.reduce(function (a, b) { return a + b[1] * cw; }, 0), x = m + nw, top = y;
        box(ctx, m, y, full, 23, 0, c.look.soft);
        cols.forEach(function (q) { T(ctx, q[0], x + q[1] * cw / 2, y + 15.5, { f: 'N', s: 10, c: c.look.ink, a: 'c' }); x += q[1] * cw; });
        y += 23;
        p.people.forEach(function (who, i) { rule(ctx, m, y, m + full, y, PALE, .7); tag(ctx, p, i, m + 15, y + rh / 2, 9.5); T(ctx, who, m + 31, y + rh / 2 + 4.5, { s: 13, max: nw - 38 }); y += rh; });
        x = m + nw;
        cols.forEach(function (q) { rule(ctx, x, top, x, y, PALE, .7); x += q[1] * cw; });
        ctx.strokeStyle = c.look.ink; ctx.lineWidth = 1.2; ctx.strokeRect(m, top, full, y - top);
      };
      table('Where was everybody?', 'Write the square, such as C4.', p.hours.map(function (h) { return [h, 1]; }), (w - nw) / p.hours.length);
      y += 34;
      table('Who fits the clues?', 'Put a cross if the helper doesn’t fit.', p.clues.map(function (q, k) { return ['Clue ' + (k + 1), 1]; }).concat(hard ? [['Crosses', 1.2]] : []), (w - nw) / (p.clues.length + (hard ? 1.2 : 0)));
      y += 42;
      var blank = function (text, x, w2) { var a = T(ctx, text, x, y, { s: 13 }); rule(ctx, x + a.w + 7, y + 3, x + w2, y + 3, c.look.ink, .8); };
      blank('The basket was with', m, w); y += 36;
      blank('It is now at', m, w * .66); blank('on square', m + w * .7, w * .3); y += 36;
      blank('Signed by the detectives', m, w);
    };

    // 8: the answer. The bottom part folds up, both fold behind the top part, and a piece of tape keeps them closed.
    var answer = function (ctx, W, H, p, A, sealed) {
      var m = 34, w = W - 2 * m, c = p.city, h = H / 3, y = h * .36, who = p.people[p.who], hard = p.level === 'hard';
      [h, 2 * h].forEach(function (v) { rule(ctx, 12, v, W - 12, v, PALE, .8, [5, 4]); });
      t.star(ctx, W / 2, y - 12, 27, '#b3261e', 18, .86); T(ctx, '?', W / 2, y - 2, { f: 'D', s: 29, c: '#fff', a: 'c' });
      T(ctx, 'The answer to case No. ' + p.number, W / 2, y + 44, { f: 'D', s: 24, c: c.look.ink, a: 'c', max: w });
      T(ctx, 'Open it when the whole team agrees.', W / 2, y + 63, { f: 'I', s: 12.5, c: GREY, a: 'c' });
      para(ctx, 'The answer is printed upside down. To close it, fold the bottom part up, fold both parts behind this one, and tape it.', m + 60, h - 38, w - 120, { s: 9.6, lead: 12.6, c: GREY, a: 'c' });
      if (sealed) { [h, 2 * h].forEach(function (v) { box(ctx, 18, v + 10, W - 36, h - 20, 8, c.look.soft); T(ctx, 'Sealed until your detectives are done', W / 2, v + h / 2 + 5, { f: 'I', s: 15, c: GREY, a: 'c' }); }); return; }
      // Upside down, in gray and without a picture, so whoever takes it out of the printer can still play.
      ctx.save(); ctx.translate(W, 4 * h); ctx.rotate(Math.PI);
      y = h + 58;
      T(ctx, 'It was with ' + who + '.', m, y, { f: 'D', s: 21, c: GREY, max: w });
      y = para(ctx, 'The basket is at ' + p.where.the + ', on square ' + square(p.where) + '.', m, y + 26, w, { s: 13.5, lead: 18 });
      para(ctx, p.fill(p.story.end), m, y + 14, w, { f: 'I', s: 12.6, lead: 17.4 });
      // How we know.
      y = 2 * h + 30; var nw = 112, hw = 46, cw = (w - nw - p.hours.length * hw) / p.clues.length, rh = Math.min(21, (h - 96) / p.people.length);
      T(ctx, 'How you can tell', m, y, { f: 'D', s: 16, c: c.look.accent });
      y += 20;
      p.hours.forEach(function (q, k) { T(ctx, q, m + nw + (k + .5) * hw, y, { f: 'N', s: 8.4, c: c.look.ink, a: 'c' }); });
      p.clues.forEach(function (q, k) { T(ctx, 'Clue ' + (k + 1), m + nw + p.hours.length * hw + (k + .5) * cw, y, { f: 'N', s: 8.4, c: k === p.wrong ? '#b3261e' : c.look.ink, a: 'c' }); });
      y += 6;
      p.people.forEach(function (x, i) {
        if (i === p.who) box(ctx, m - 4, y, w + 8, rh, 3, c.look.soft);
        tag(ctx, p, i, m + 9, y + rh / 2, 7); T(ctx, x, m + 21, y + rh / 2 + 4, { s: 11, max: nw - 26 });
        p.walks[i].forEach(function (s, k) { T(ctx, square(s), m + nw + (k + .5) * hw, y + rh / 2 + 3.6, { f: 'N', s: 9.4, a: 'c' }); });
        p.table[i].forEach(function (ok, k) { T(ctx, ok ? 'fits' : 'no', m + nw + p.hours.length * hw + (k + .5) * cw, y + rh / 2 + 3.6, { f: ok ? 'S' : 'N', s: 9.4, c: ok ? GREY : '#b3261e', a: 'c' }); });
        y += rh;
      });
      var left = p.walks[p.who].filter(function (s) { return s !== p.where; }).map(square);
      para(ctx, (hard ? 'Clue ' + (p.wrong + 1) + ' was the mistake. ' : '') + 'The two notes rule out ' + t.list(left) + ', so the basket is on ' + square(p.where) + '.', m, y + 17, w, { s: 10.6, lead: 14 });
      ctx.restore();
    };

    // 7: the case is closed: a page to sign, and a badge for everybody.
    var badges = function (ctx, W, H, p, A) {
      var m = 30, c = p.city, mid = W / 2, h = H * .47, y = m + 66, team = p.team.length ? p.team : p.people, n = team.length > 3 ? 6 : 3, k;
      t.border(ctx, m, m, W - 2 * m, h - m, c);
      T(ctx, 'Case closed', mid, y, { f: 'C', s: 36, c: c.look.ink, a: 'c', t: .05 });
      T(ctx, 'Case No. ' + p.number + ': ' + p.story.title, mid, y + 24, { f: 'I', s: 14, c: c.look.accent, a: 'c' });
      pic(ctx, A.im(c.top.code), mid - 70, y + 34, 140, h - y - 138, false, true);
      y = h - 82;
      para(ctx, 'The detectives of ' + c.name + ' read the map, listened well and found the basket.', mid - 190, y, 380, { s: 12.6, lead: 17, a: 'c' });
      [m + 66, mid + 24].forEach(function (x, i) { rule(ctx, x, h - 36, x + 176, h - 36, c.look.ink, .8); T(ctx, i ? 'Date' : 'Signed', x + 88, h - 26, { f: 'N', s: 6.6, c: c.look.accent, a: 'c', t: .14, up: 1 }); });
      var bw = (W - 2 * m) / 3, bh = (H - h - m - 24) / 2, r = Math.min(bw, bh) / 2 - 8;
      T(ctx, 'Cut out the badges. Tape a safety pin or a string to the back.', mid, h + 18, { f: 'I', s: 10.4, c: GREY, a: 'c' });
      for (k = 0; k < 6; k++) {
        var x = m + bw * (k % 3 + .5), yy = h + 28 + bh * (Math.floor(k / 3) + .5), who = team[k] || '';
        t.star(ctx, x, yy, r, COLORS[k], 16, .9); disc(ctx, x, yy, r * .84, '#fffdf6'); disc(ctx, x, yy, r * .79, null, COLORS[k], 1);
        t.round(ctx, ('Detective of ' + c.name).toUpperCase(), x, yy, r * .62, { f: 'N', s: r * .135, c: c.look.ink, t: .1, arc: Math.PI * 1.02 });
        if (who) T(ctx, who, x, yy + r * .13, { f: 'D', s: r * .36, c: COLORS[k], a: 'c', max: r * 1.02 }); else rule(ctx, x - r * .5, yy + r * .14, x + r * .5, yy + r * .14, COLORS[k], .9);
        T(ctx, 'Case No. ' + p.number, x, yy + r * .42, { f: 'I', s: r * .15, c: GREY, a: 'c' });
      }
    };

    // ---------- A case, ready to draw ----------
    // o: name (of the city), people ("Mia, Grandpa"), level, number, paper, parts (only these), sealed (the answer stays hidden), print (as in founderskit.js).
    var kept = null;
    var open = function (code, o) {
      var p, W = o.paper === 'A4' ? 595 : 612, H = o.paper === 'A4' ? 842 : 792, c, key, im = {}, scenes = {}, A;
      try { p = solveable(code, o); } catch (e) { return Promise.reject(e); }
      c = p.city; p.team = named(o.people, 0, c.world);
      key = [art.encode(p.state, ''), W].join(' ');
      var all = function () {
        var made = [['extra', 'The newspaper', extra], ['map', 'The map', map], ['notes', 'The detective’s map', notes], ['cards', 'The helper cards', cards], ['clues', 'The neighbors', clues], ['sheet', 'The detective’s sheet', sheet], ['badges', 'Certificate and badges', badges], ['answer', 'The answer', answer]];
        return { city: c, puzzle: p, title: 'Case No. ' + p.number + ': ' + p.story.title, im: A.im, plan: A.plan, parts: made.filter(function (x) { return !o.parts || o.parts.indexOf(x[0]) >= 0; }).map(function (x) { return { id: x[0], name: x[1], pages: [{ w: W, h: H, draw: function (ctx) { x[2](ctx, W, H, p, A, o.sealed); } }] }; }) };
      };
      if (!o.print && kept && kept.key === key) { A = kept; return Promise.resolve(all()); }
      A = { key: key, im: function (k) { return im[k]; }, scene: function (k, fn) { return scenes[k] || (scenes[k] = fn(o.print ? o.print * 300 / 72 : 2)); } };
      var size = function (src) { return o.print ? art.grand(src) : src.replace('-240.webp', '-480.webp'); };
      return Promise.all([kit.ready(), art.paint(p.state, o.print ? Math.round(2300 * o.print) : 1300, o.print ? 2 : 1, false, true), art.plan(p.state, o.print ? Math.round(2300 * o.print) : 1000, o.print ? 2 : 1)].concat(c.all.map(function (q) {
        var src = t.P[q.code].src;
        return art.loadImg(size(src)).then(function (i) { return i || art.loadImg(src); }).then(function (i) { im[q.code] = i; });
      }))).then(function (got) { A.day = got[1]; A.plan = got[2]; A.plan.canvas.solid = true; if (!o.print) kept = A; return all(); });
    };
    return { open: open, solve: solveable, basket: basket, COLORS: COLORS, kit: kit };
  };
  window.CityDetective = make;
  Object.assign(make, { mine: mine, calledIn: calledIn, puzzle: puzzle, sayLine: sayLine, sayClue: sayClue, sayTip: sayTip, LEVELS: LEVELS, square: square, hash: hash, dice: dice });
})();
