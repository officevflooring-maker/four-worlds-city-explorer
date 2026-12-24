// The Play page: each card shows the visitor's own best result, read from what the games keep in this browser.
// Nothing is sent anywhere. The cards come from play_card() in build/play.php (data-mine is the game's address).
(function () {
  'use strict';
  var get = function (k) { try { return JSON.parse(localStorage.getItem(k)); } catch (e) { return null; } };
  var values = function (k) { var o = get(k); return o && typeof o === 'object' ? Object.keys(o).map(function (m) { return Number(o[m]); }).filter(function (n) { return n > 0; }) : []; };
  var most = function (k) { return Math.max.apply(null, [0].concat(values(k))); };
  var fewest = function (k) { var v = values(k); return v.length ? Math.min.apply(null, v) : 0; };
  var count = function (o) { return o && typeof o === 'object' ? Object.keys(o).length : 0; };
  var best = function (n, after) { return n ? 'Your best: ' + n + after : ''; };
  var MINE = {
    'chariot-race': function () { var r = get('atlas.race'), n = r ? Math.floor(Number(r.wins)) : 0; return n > 0 ? 'Races won: ' + n : ''; },
    'shadows': function () { return best(most('atlas.shadows'), ' of 10'); },
    'zoom': function () { return best(most('atlas.zoom'), ' of 30'); },
    'odd-one-out': function () { return best(most('atlas.odd'), ' of 10'); },
    'puzzle': function () { var n = count(get('atlas.puzzle')); return n ? 'Solved: ' + n + (n === 1 ? ' picture' : ' pictures') : ''; },
    'world-sort': function () { return best(most('atlas.sort'), ' sorted'); },
    'quiz': function () { return best(most('atlas.quiz'), ' of 10'); },
    'map-hunt': function () { return best(most('atlas.hunt'), ' of 8'); },
    'hero-cards': function () { var a = get('atlas.herocards'), n = a ? count(a.have) : 0; return n ? 'You have ' + n + ' of 56' : ''; },
    'card-memory': function () { return best(Number(get('atlas.cardmemory')) || 0, ' moves'); },
    'memory': function () { return best(fewest('atlas.memory'), ' moves'); },
    'passport': function () { var n = count(get('atlas.passport')); return n ? 'You have ' + n + (n === 1 ? ' stamp' : ' stamps') : ''; }
  };
  var draw = function () {
    document.querySelectorAll('.play-mine').forEach(function (el) {
      var f = MINE[el.getAttribute('data-mine')];
      el.textContent = f ? f() : '';
    });
    // A city is waiting in the builder: it opens where the visitor left off.
    var go = document.querySelector('.btn[data-mine="city-builder"]');
    var cities = get('atlas.cities');
    if (go && Array.isArray(cities) && cities.some(function (c) { return c && !c.auto; })) go.textContent = 'Go on building';
    // The aqueduct opens at the first of its eight lands that is not built yet.
    var water = document.querySelector('.btn[data-mine="aqueduct"]'), lands = (get('atlas.aqueduct') || {}).lands || {}, n = 0;
    while (n < 8 && Array.isArray(lands[n])) n++;
    if (water && n) water.textContent = n < 8 ? 'Go on with land ' + (n + 1) : 'Build one more';
    // The water works open at the first of its six waters that is not clean yet.
    var works = document.querySelector('.btn[data-mine="clean-water"]'), clean = (get('atlas.water') || {}).done || {}, w = 0;
    ['river', 'lake', 'well', 'glacier', 'storm', 'sea'].some(function (id) { if (!Array.isArray(clean[id])) return true; w++; });
    if (works && w) works.textContent = w < 6 ? 'Go on with water ' + (w + 1) : 'Try a mystery water';
  };
  draw();
  window.addEventListener('pageshow', function (e) { if (e.persisted) draw(); });   // back from a game
})();
