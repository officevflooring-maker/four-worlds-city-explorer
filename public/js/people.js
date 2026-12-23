// The people pages (/worlds/{world}/people/): one person open at a time, the "Who am I?" game, and the two sheets to print.
// Without it everyone is open, one under the other.
(function () {
  'use strict';
  var box = document.querySelector('.pp');
  if (!box) return;
  var all = function (s, r) { return Array.prototype.slice.call((r || box).querySelectorAll(s)); };
  var $ = function (s) { return box.querySelector(s); };
  var stage = $('.pp-stage'), faces = all('.pp-line a'), ones = all('.pp-one'), N = ones.length;
  var calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var hush = function () { all('[data-listen][aria-pressed="true"]').forEach(function (b) { b.click(); }); };   // stop reading aloud (site.js)

  // ---------- One person at a time. Their name in the address brings a shared link to the same person ----------
  var at = 0;
  var open = function (i, go) {
    at = (i + N) % N;
    hush();
    ones.forEach(function (o, k) { o.classList.toggle('on', k === at); });
    faces.forEach(function (a, k) { if (k === at) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); });
    $('.pp-at').textContent = at + 1 + ' of ' + N;
    if (window.atlasWalk) faces.forEach(function (a, k) { window.atlasWalk(a.querySelector('img'), k === at ? 3300 : 0); });      // a few steps (site.js)
    if (!go) return;
    if (location.hash !== '#' + ones[at].id) history.replaceState(null, '', '#' + ones[at].id);
    ones[at].querySelector('h2').focus({ preventScroll: true });
    // show as much of them as fits, with the others still in view where there is room
    var hdr = document.querySelector('.site-header'), top = hdr && getComputedStyle(hdr).position === 'sticky' ? hdr.offsetHeight : 0;
    var r = $('.pp-open').getBoundingClientRect(), by = Math.min(r.bottom - innerHeight + 14, r.top - top - 6);
    if (by > 0 || r.top < top) scrollBy({ top: by > 0 ? by : r.top - top - 6, behavior: calm ? 'auto' : 'smooth' });
  };
  var asked = function () { return ones.map(function (o) { return '#' + o.id; }).indexOf(location.hash); };
  ones.forEach(function (o) { o.querySelector('h2').tabIndex = -1; });
  all('[data-turn]').forEach(function (b) {
    b.addEventListener('click', function () { open(at + +b.getAttribute('data-turn'), true); b.focus({ preventScroll: true }); });
  });
  $('.pp-line').addEventListener('click', function (e) {
    var a = e.target.closest('a');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    if (playing) guess(faces.indexOf(a)); else open(faces.indexOf(a), true);
  });
  window.addEventListener('hashchange', function () {
    if (location.hash === '#who') start();
    else if (asked() > -1) { stop(); open(asked(), true); }
  });
  open(Math.max(0, asked()));
  $('.pp-bar').hidden = false;
  box.classList.add('one');

  // ---------- Who am I? A clue in the sky; a tap on the right person answers it ----------
  // The best score of each world is kept in this browser only: { roman: 7 }. The passport page can clear it.
  var KEY = 'atlas.who', world = box.getAttribute('data-world'), best = {};
  try { best = JSON.parse(localStorage.getItem(KEY)); } catch (e) {}
  if (Object.prototype.toString.call(best) !== '[object Object]') best = {};
  var playing = false, order = [], turn = 0, first = 0, missed = false;
  var startB = $('.pp-start'), onB = $('.pp-on'), other = $('.pp-other'), stopB = $('.pp-stop'), clue = $('.pp-clue'), res = $('.pp-res');
  var named = function (i) {   // "the merchant", but "the Roman boy"
    var n = faces[i].querySelector('b').textContent;
    return 'the ' + (/^Roman/.test(n) ? n : n.charAt(0).toLowerCase() + n.slice(1));
  };
  var clear = function () { faces.forEach(function (a) { a.classList.remove('yes', 'no'); a.removeAttribute('aria-disabled'); }); };
  var note = function () {
    var b = best[world];
    startB.querySelector('small').textContent = b ? (b >= N ? '\u2605 all ' + N + ' found' : 'Best: ' + b + ' of ' + N) : '';
  };
  var showGame = function (on) {
    playing = on;
    box.classList.toggle('play', on);
    $('.pp-say').hidden = on;
    $('.pp-game').hidden = !on;
    $('.pp-open').hidden = on;
  };
  var ask = function () {
    clear();
    hush();
    missed = false;
    $('.pp-open').hidden = true;
    $('.pp-n').textContent = 'Who am I? ' + (turn + 1) + ' of ' + N;
    clue.textContent = '\u201c' + faces[order[turn]].getAttribute('data-clue') + '\u201d';
    res.textContent = turn ? '' : 'Tap the right person.';
    onB.hidden = other.hidden = true;
    box.classList.remove('done');
    stopB.textContent = 'Stop';
    clue.focus({ preventScroll: true });
  };
  var guess = function (i) {
    if (turn >= N || !onB.hidden || faces[i].classList.contains('no')) return;
    if (i !== order[turn]) {
      missed = true;
      faces[i].classList.add('no');
      faces[i].setAttribute('aria-disabled', 'true');
      res.textContent = 'Not ' + named(i) + '.';
      return;
    }
    if (!missed) first++;
    faces[i].classList.add('yes');
    res.textContent = 'Yes, ' + named(i) + '!';
    onB.textContent = turn + 1 < N ? 'Next' : 'See my score';
    onB.hidden = false;
    open(i);
    $('.pp-open').hidden = false;
    onB.focus({ preventScroll: true });
  };
  var end = function () {
    clear();
    hush();
    $('.pp-open').hidden = true;
    if (first > (best[world] || 0)) {
      best[world] = first;
      try { localStorage.setItem(KEY, JSON.stringify(best)); } catch (e) {}
      note();
    }
    $('.pp-n').textContent = 'Your score';
    clue.textContent = first === N ? 'You found all ' + N + ' on the first try!' : 'You found ' + first + ' of ' + N + ' on the first try.';
    res.textContent = '';
    var stars = document.createElement('span');
    stars.className = 'pp-stars';
    stars.setAttribute('aria-hidden', 'true');
    for (var k = 0; k < N; k++) stars.appendChild(document.createElement(k < first ? 'b' : 'i')).textContent = '\u2605';
    res.appendChild(stars);
    onB.textContent = 'Play again';
    onB.hidden = other.hidden = false;
    box.classList.add('done');
    stopB.textContent = 'Done';
    clue.focus({ preventScroll: true });
  };
  var start = function () {
    order = faces.map(function (a, i) { return i; });
    for (var i = N - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)), t = order[i]; order[i] = order[j]; order[j] = t; }
    turn = first = 0;
    showGame(true);
    ask();
    stage.scrollIntoView({ block: 'start', behavior: calm ? 'auto' : 'smooth' });
  };
  var stop = function () {
    if (!playing) return;
    clear();
    hush();
    showGame(false);
    box.classList.remove('done');
    if (location.hash && location.hash !== '#' + ones[at].id) history.replaceState(null, '', location.pathname);
    startB.focus({ preventScroll: true });
  };
  startB.addEventListener('click', start);
  stopB.addEventListener('click', stop);
  onB.addEventListener('click', function () {
    if (turn >= N) { start(); return; }
    turn++;
    if (turn < N) ask(); else end();
  });
  note();
  startB.hidden = false;
  if (location.hash === '#who') start();

  // ---------- On paper: everyone on one page, with the words or with lines to write on. The pictures load first ----------
  var paper = document.body.classList;
  window.addEventListener('afterprint', function () { paper.remove('pp-poster', 'pp-blank'); });
  all('[data-paper]').forEach(function (b) {
    b.hidden = false;
    b.addEventListener('click', function () {
      paper.add('pp-poster');
      paper.toggle('pp-blank', b.getAttribute('data-paper') === 'blank');
      var wait = all('.pp-fig img').filter(function (i) { return !i.complete || !i.naturalWidth; });
      var left = wait.length, go = function () { if (left < 0) return; left = -1; window.print(); };
      if (!left) return go();
      wait.forEach(function (i) {
        i.onload = i.onerror = function () { if (--left === 0) go(); };
        i.loading = 'eager';
      });
      setTimeout(go, 5000);
    });
  });
})();
