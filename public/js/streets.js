// The streets of a world map, alive: people and vehicles go along the front of the city and through the streets behind, each
// on a way of their own that comes back to where it began. build/streets.php has worked out the ways and the timetable. The
// browser moves everyone on its own (Web Animations); a few times a second this script only looks who has to turn or pass
// behind a building. They are links like the buildings, so everyone waits while you point at one of them.
(function () {
  'use strict';
  var shell = document.querySelector('[data-map]'), map = shell && shell.querySelector('.city'), button = shell && shell.querySelector('.life-stop');
  if (!button || !map.animate) return;
  var KEY = 'atlas.life', kept = null, alive, seen = true, held = false, folk = null, all = [], beat = 0;      // KEY: the home page and the City Builder have the same one
  try { kept = JSON.parse(localStorage.getItem(KEY)); } catch (e) {}
  alive = typeof kept === 'boolean' ? kept : !matchMedia('(prefers-reduced-motion: reduce)').matches;
  var PERSON = /^(.*\/)((?:people|worker)-\d)-\d+\.webp/;

  // A way as the browser wants it. A place is [seconds, right, down, z, view, 0 if out of sight], in % of the map's width;
  // from the fourth on there is only what changes there.
  var frames = function (w) {
    var one = map.clientWidth / 100;
    return [[0, 0, 0]].concat(w.way, [[w.round, 0, 0]]).map(function (p) { return { offset: Math.min(1, p[0] / w.round), translate: (p[1] * one).toFixed(2) + 'px ' + (p[2] * one).toFixed(2) + 'px' }; });
  };
  var run = function (el, what, seconds, easing, turns) {
    var a = el.animate(what, { duration: seconds * 1000, iterations: Infinity, easing: easing || 'linear', direction: turns ? 'alternate' : 'normal' });
    a.pause();
    all.push(a);
    return a;
  };
  var start = function () {
    folk.forEach(function (w, n) {
      var strip;
      w.move = run(w.li, frames(w), w.round);
      if (w.steps) {      // their four steps, side by side, lie where the still picture is
        strip = document.createElement('span');
        strip.className = 'pace';
        strip.appendChild(document.createElement('i')).style.backgroundImage = 'url(' + w.steps + ')';
        w.pics[0].after(strip);
        w.li.classList.add('paces');
        run(strip.firstChild, { transform: ['none', 'translate(-100%)'] }, 1.4, 'steps(4)').effect.updateTiming({ iterationStart: n * .37 % 1 });      // out of step with each other
      } else if (w.sway) run(w.li.firstElementChild, { translate: ['0 0', w.sway === 1 ? '0 -2.5%' : '0 -4%'] }, w.sway === 1 ? .2 : 1.5, 'ease-in-out', true);      // a horse trots, a hover car floats
    });
    if (window.ResizeObserver) new ResizeObserver(function () { folk.forEach(function (w) { w.move.effect.setKeyframes(frames(w)); }); }).observe(map);
    draw();
    found();
  };
  // Who is where: in front of which buildings, and which side of them you see.
  var look = function () {
    var now = folk[0].move.currentTime / 1000;
    folk.forEach(function (w) {
      var t = now % w.round, n = w.way.length, p = null;
      while (n && w.way[n - 1][0] > t) n--;
      for (; n && !p; n--) if (w.way[n - 1].length > 3) p = w.way[n - 1];
      p = p || w.first;
      if (p === w.is) return;
      w.is = p;
      w.li.style.setProperty('--z', p[3]);
      w.li.classList.toggle('flip', w.person ? p[4] === 1 || p[4] === 2 : p[4] % 2 === 1);
      w.li.classList.toggle('rear', !w.person && p[4] > 1);
      w.li.classList.toggle('away', p[5] === 0);
    });
    if (focus) wait();
  };
  var draw = function () {
    var go = alive && seen && !held && !!all.length;
    all.forEach(function (a) { if (go) a.play(); else a.pause(); });
    clearInterval(beat);
    if (go) beat = setInterval(function () { requestAnimationFrame(look); }, 100);      // in a frame of the page: a click finds people where they are now
    button.classList.toggle('paused', !alive);
    button.title = alive ? 'Stop everyone' : 'Let everyone move';
    button.setAttribute('aria-label', button.title);
  };

  // Everyone waits while the mouse points at someone, for five seconds after a tap, and as long as the keyboard is on someone
  // (who comes back into the picture first).
  var over = false, focus = null, until = 0, timer = 0, tabbed = false;
  var inside = function (li) { var a = li.getBoundingClientRect(), b = map.parentNode.getBoundingClientRect(); return !li.classList.contains('away') && a.left >= b.left - 2 && a.right <= b.right + 2; };
  var wait = function () {
    var on = over || Date.now() < until || !!focus && inside(focus);
    if (on === held) return;
    held = on;
    draw();
  };
  var rest = function (ms) {
    until = Date.now() + ms;
    clearTimeout(timer);
    timer = setTimeout(wait, ms + 20);
    wait();
  };
  var who = function (e) { return e.target.closest('.decor'); };
  map.addEventListener('pointermove', function (e) { if (e.pointerType !== 'touch') { over = !!who(e); wait(); } });
  map.addEventListener('pointerleave', function () { over = false; wait(); });
  map.addEventListener('pointerdown', function (e) { if (e.pointerType === 'touch') rest(who(e) ? 5000 : 0); });
  document.addEventListener('keydown', function (e) { tabbed = e.key === 'Tab'; }, true);
  document.addEventListener('pointerdown', function () { tabbed = false; }, true);
  map.addEventListener('focusin', function (e) { focus = tabbed ? who(e) : null; wait(); });
  map.addEventListener('focusout', function () { focus = null; wait(); });
  // Whoever is looked for with "Find them on the map" waits a little too (site.js makes them glow).
  var found = function () { if (map.querySelector('.decor.found')) rest(5000); };
  window.addEventListener('hashchange', found);

  // The page comes first, then the pictures they need on the way, then everyone at once.
  var load = function () {
    var left = 1, done = function () { if (!--left) start(); };
    folk = Array.prototype.map.call(map.querySelectorAll('[data-way]'), function (li) {
      var way = JSON.parse(li.getAttribute('data-way')), pics = Array.prototype.slice.call(li.querySelectorAll('img')), m = PERSON.exec(pics[0].currentSrc || pics[0].src), im;
      var w = { li: li, round: way.shift(), sway: way.shift(), first: [0, 0, 0, way.shift(), way.shift()], way: way, pics: pics, person: !!m };
      w.is = w.first;
      left++;
      if (m) {
        im = new Image();
        im.onload = function () { w.steps = im.src; done(); };
        im.onerror = done;
        im.src = m[1] + 'walk-' + m[2] + '.webp';
      } else {
        left += pics.length - 1;
        pics.forEach(function (im) { im.loading = 'eager'; if (im.complete && im.naturalWidth) done(); else im.onload = im.onerror = done; });
      }
      return w;
    });
    done();
  };
  button.addEventListener('click', function () {
    alive = !alive;
    try { localStorage.setItem(KEY, JSON.stringify(alive)); } catch (e) {}
    if (alive && !folk) load();
    draw();
  });
  var open = function () {
    button.hidden = false;
    draw();
    if (alive) load();
    if (window.IntersectionObserver) new IntersectionObserver(function (e) { seen = e[e.length - 1].isIntersecting; draw(); }).observe(map);
  };
  if (document.readyState === 'complete') open(); else window.addEventListener('load', open);
})();
