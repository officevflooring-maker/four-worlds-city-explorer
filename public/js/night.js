// Night on the world maps: stars and the moon, lit windows, torches, street lights and headlights. The moon button turns day
// into night and shows a card about nights in this world. The City Builder has the same setting (atlas.night). The lights are
// second pictures over the places (tools/make-night.py), loaded only at night. The Heavenly City never gets dark: there the
// button only shows the card.
(function () {
  'use strict';
  var shell = document.querySelector('[data-map]'), button = shell && shell.querySelector('.night-btn');
  if (!button) return;
  var stage = button.parentNode, map = shell.querySelector('.city'), info = shell.querySelector('.map-info'), about = shell.querySelector('.night-about');
  var world = (/world-(\w+)/.exec(document.body.className) || [])[1], bright = world === 'heaven';
  var KEY = 'atlas.night', calm = matchMedia('(prefers-reduced-motion: reduce)'), night = false, lit = false, fading = null, card = null, timer = 0;
  // The color of the lights, and how bright the street lights at the crossings are; the other worlds have only torches and lanterns.
  var LAMP = { modern: ['255,206,130', .8], green: ['255,206,120', .3], future: ['140,225,255', .8] }[world] || ['255,176,86', 0];
  var kept = function () { try { return JSON.parse(localStorage.getItem(KEY)) === true; } catch (e) { return false; } };

  // The dark over the ground, seen from above: light falls out of the windows and from the street lights. The curb of the
  // Robotic Future is a light itself, so there the dark ends at the street.
  var darken = function () {
    var n = 6, size = 768, edge = .16 / n + (world === 'future' ? 0 : .0095), L = size / (1 + 2 * edge), cell = L / n, spots = [], i, j;
    var cv = document.createElement('canvas'), ctx = cv.getContext('2d');
    var spot = function (x, y, r, how) { spots.push([edge * L + x * cell, edge * L + y * cell, r * cell, how]); };
    var shine = function (s, color, stops) {
      var g = ctx.createRadialGradient(s[0], s[1], 0, s[0], s[1], s[2]);
      stops.forEach(function (a, k) { g.addColorStop([0, .3, .65, 1][k], 'rgba(' + color + ',' + a * s[3] + ')'); });
      ctx.fillStyle = g;
      ctx.fillRect(s[0] - s[2], s[1] - s[2], s[2] * 2, s[2] * 2);
    };
    map.querySelectorAll('.tile[data-lights]:not(.decor)').forEach(function (t) { spot(+t.style.getPropertyValue('--i') + .62, +t.style.getPropertyValue('--j') + .62, 1.05, .38); });
    if (LAMP[1]) for (i = 0; i <= n; i++) for (j = 0; j <= n; j++) spot(i, j, .52, LAMP[1]);
    cv.width = cv.height = size;
    cv.className = 'night-dark';
    cv.style.setProperty('--edge', (edge * 100).toFixed(3) + '%');
    ctx.fillStyle = 'rgba(8,15,48,.7)';
    ctx.fillRect(0, 0, size, size);
    ctx.globalCompositeOperation = 'destination-out';
    spots.forEach(function (s) { shine(s, '0,0,0', [1, .78, .28, 0]); });
    ctx.globalCompositeOperation = 'source-over';
    spots.forEach(function (s) { shine(s, LAMP[0], [.24, .17, .06, 0]); });
    map.querySelector('.city-ground').append(cv);
  };
  // The lights go on one after another. A vehicle has some at the front and some at the back.
  var light = function () {
    lit = true;
    darken();
    map.querySelectorAll('.tile[data-lights], .tile[data-lights2]').forEach(function (t) {
      var pics = t.querySelectorAll('img'), late = (.4 + Math.random() * 1.4).toFixed(2) + 's';
      [t.dataset.lights, t.dataset.lights2].forEach(function (src, k) {
        if (!src) return;
        var g = document.createElement('img');
        g.className = 'glow' + (pics.length > 1 ? k ? ' v-rear' : ' v-front' : '');
        g.alt = '';
        g.draggable = false;
        g.style.setProperty('--late', late);
        g.addEventListener('load', function () { g.classList.add('on'); });
        g.src = src;
        pics[k].after(g);
      });
    });
    if (world === 'green') swarm();
  };
  // Fireflies, each somewhere over the forest city: x and y in % of the map, which is 62 % as high as wide.
  var swarm = function () {
    var box = document.createElement('div'), n, i, u, v, t;
    box.className = 'fireflies';
    for (n = 0; n < 22; n++) {
      i = box.appendChild(document.createElement('i'));
      u = Math.random() * 6; v = Math.random() * 6; t = 6 + Math.random() * 5;
      i.style.cssText = '--x:' + (50 + (u - v) * 50 / 6).toFixed(1) + '%;--y:' + ((9 + (u + v) * 25 / 6 - Math.random() * 5) / .62).toFixed(1) + '%;--t:' + t.toFixed(1) + 's;--w:-' + (Math.random() * t).toFixed(1) + 's';
    }
    map.append(box);
  };
  var set = function (on, slowly) {
    night = on;
    if (on && !lit) light();
    shell.classList.toggle('night', on);
    shell.classList.toggle('falling', on && slowly);
    clearTimeout(timer);
    if (on && slowly) timer = setTimeout(function () { shell.classList.remove('falling'); }, 2600);
    button.setAttribute('aria-pressed', String(on));
    button.title = on ? 'Back to day' : 'The city at night';
  };

  // The card about nights here stays until you stop at a place on the map (the pointer has to cross the map to get to the
  // card's link), press a place, light up a group or start the hunt. site.js may change the card under it all the while.
  var at = null, stay = 0;
  var tell = function (on) {
    var old = card;
    clearTimeout(stay);
    at = null;
    card = on ? about.content.firstElementChild.cloneNode(true) : null;
    if (old) old.remove();
    if (card) info.append(card);
  };
  var hush = function () { if (card) tell(false); };
  new MutationObserver(function () { if (card && !card.isConnected) info.append(card); }).observe(info, { childList: true });
  map.addEventListener('mousemove', function (e) {
    var t = card && e.target.closest('.tile[data-name]');
    if (t === at) return;
    at = t;
    clearTimeout(stay);
    if (t) stay = setTimeout(hush, 400);
  });
  map.addEventListener('mouseleave', function () { at = null; clearTimeout(stay); });
  ['focusin', 'click'].forEach(function (what) { map.addEventListener(what, function (e) { if (e.target.closest('.tile[data-name]')) hush(); }); });
  shell.querySelector('.map-pick').addEventListener('change', hush);
  shell.querySelector('.hunt-start').addEventListener('click', hush);

  var press = function () {
    if (bright) {
      tell(!card);
      stage.classList.toggle('glory', !!card);
      clearTimeout(timer);
      timer = setTimeout(function () { stage.classList.remove('glory'); }, 4000);
      return;
    }
    var on = !night, go = function () { set(on, true); };
    try { localStorage.setItem(KEY, JSON.stringify(on)); } catch (e) {}
    tell(on && !map.classList.contains('hunting'));
    // The day fades into the night. Then the windows light up. (In full screen it changes at once.)
    if (fading || calm.matches || document.fullscreenElement || !document.startViewTransition) { if (fading) fading.skipTransition(); go(); return; }
    document.documentElement.classList.add('dusk');
    var fade = fading = document.startViewTransition(go);
    fade.ready.catch(function () {});
    fade.finished.then(function () { if (fading === fade) fading = null; document.documentElement.classList.remove('dusk'); });
  };
  button.addEventListener('click', press);
  // While the day fades, the map is only a picture that nobody can press. So a press ends the fade, and a click that fell
  // through it goes to the button that lies there. (When a finger lifts, the browser looks again by itself.)
  var missed = null;
  document.addEventListener('pointerdown', function () { missed = fading; if (fading) fading.skipTransition(); }, true);
  document.addEventListener('click', function (e) {
    var fade = missed;
    missed = null;
    if (fade && e.target.contains(stage)) fade.finished.then(function () {
      var b = document.elementFromPoint(e.clientX, e.clientY);
      b = b && b.closest('button, label');
      if (b && stage.contains(b)) b.click();
    });
  }, true);
  // Back from the City Builder, where the night may have begun or ended
  window.addEventListener('pageshow', function (e) { if (e.persisted && !bright && kept() !== night) set(!night); });

  button.hidden = false;
  if (bright) return;
  button.setAttribute('aria-pressed', 'false');
  if (kept()) set(true);
})();
