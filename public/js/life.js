// The city at the top of the home page, alive: vehicles drive along its two roads and people walk around its blocks. At
// night, too (the second part).
// living_city() in build/living.php has worked out every run, a straight way from one place to another. Each one is a small
// element that the browser moves on its own (Web Animations), so no script runs while they are on their way. Everyone comes
// from one small sheet of pictures, which loads after the page.
(function () {
  'use strict';
  var box = document.querySelector('.life'), button = document.querySelector('.life-stop');
  if (!box || !button || !box.animate) return;
  var KEY = 'atlas.life', kept = null, alive, seen = true, all = [], moves = [];      // KEY: the City Builder's pause button has the same one
  try { kept = JSON.parse(localStorage.getItem(KEY)); } catch (e) {}
  alive = typeof kept === 'boolean' ? kept : !matchMedia('(prefers-reduced-motion: reduce)').matches;
  var life = JSON.parse(box.getAttribute('data-life')), FADE = .4, NOW = 1136500;      // seconds to come and go at the edge of the map; a moment with many in sight, well spread, to begin with

  // One round of a run: there in r.go seconds, then out of sight until r.round is over.
  var way = function (r) {
    var w = box.clientWidth / 100, h = box.clientHeight / 100, frames = [];
    var at = function (s, seen) {
      var u = Math.min(1, s / r.go);
      frames.push({ offset: Math.min(1, s / r.round), opacity: seen, translate: ((r.x + (r.x2 - r.x) * u) * w).toFixed(2) + 'px ' + ((r.y + (r.y2 - r.y) * u) * h).toFixed(2) + 'px' });
    };
    at(0, r.fade & 1 ? 0 : 1);
    if (r.fade & 1) at(FADE, 1);
    if (r.fade & 2) at(r.go - FADE, 1); else at(r.go, 1);
    at(r.go, 0);
    at(r.round, 0);
    return frames;
  };
  var run = function (el, frames, seconds, easing, turns) {
    var a = el.animate(frames, { duration: seconds * 1000, iterations: Infinity, easing: easing || 'linear', direction: turns ? 'alternate' : 'normal' });
    a.pause();
    all.push(a);
    return a;
  };
  var start = function () {
    life.runs.forEach(function (v) {
      var r = { row: v[0], col: v[1], steps: v[2], x: v[4], y: v[5], x2: v[6], y2: v[7], start: v[8], go: v[9], round: v[10], fade: v[11], sway: v[12] };
      var el = document.createElement('i'), body = el.appendChild(document.createElement('u')), pic = r.steps > 1 ? body.appendChild(document.createElement('b')) : body, a;
      el.className = (v[13] || '') + (v[3] ? ' flip' : '');
      pic.className = 'pic';
      if (r.steps > 1) {
        pic.style.height = life.rows * 100 + '%';
        a = 'translate(0, ' + -100 * r.row / life.rows + '%)';
        run(pic, { transform: [a, a.replace('(0', '(-100%')] }, 1.24, 'steps(4)').effect.updateTiming({ iterationStart: r.row * .37 % 1 });      // out of step with each other
      } else {
        pic.style.backgroundSize = '400% ' + life.rows * 100 + '%';
        pic.style.backgroundPosition = r.col * 100 / 3 + '% ' + r.row * 100 / (life.rows - 1) + '%';
        if (r.sway === 't') run(body, { transform: ['none', 'translateY(-2.5%)'] }, .2, 'ease-in-out', true);
        if (r.sway === 'f') run(body, { transform: ['none', 'translateY(-4%)'] }, 1.5, 'ease-in-out', true);
      }
      box.appendChild(el);
      a = run(el, way(r), r.round);
      a.effect.updateTiming({ iterationStart: 1 - r.start / r.round });
      moves.push([a, r]);
    });
    all.forEach(function (a) { a.currentTime = NOW; });
    box.style.setProperty('--sheet', 'url(' + box.getAttribute('data-sheet') + ')');
    box.style.webkitMaskImage = box.style.maskImage = 'url(' + box.getAttribute('data-mask') + ')';
    box.classList.add('on');
    button.hidden = false;
    draw();
    if (window.IntersectionObserver) new IntersectionObserver(function (e) { seen = e[e.length - 1].isIntersecting; draw(); }).observe(box);
    if (window.ResizeObserver) new ResizeObserver(function () { moves.forEach(function (m) { m[0].effect.setKeyframes(way(m[1])); }); }).observe(box);
  };
  var draw = function () {
    all.forEach(function (a) { if (alive && seen) a.play(); else a.pause(); });
    button.classList.toggle('paused', !alive);
    button.title = alive ? 'Stop everyone' : 'Let everyone move';
    button.setAttribute('aria-label', button.title);
  };
  button.addEventListener('click', function () {
    alive = !alive;
    try { localStorage.setItem(KEY, JSON.stringify(alive)); } catch (e) {}
    draw();
  });
  // The page comes first, then the two pictures, then everyone at once.
  var load = function () {
    var left = 2;
    ['data-sheet', 'data-mask'].forEach(function (name) {
      var im = new Image();
      im.onload = function () { if (!--left) start(); };
      im.src = box.getAttribute(name);
    });
  };
  if (document.readyState === 'complete') load(); else window.addEventListener('load', load);
})();

// Night: the moon button makes the whole top of the page dark. The city and the sheet with everyone who moves are other
// pictures then (tools/make-classroom-pictures.sh home), which load at the first need.
(function () {
  'use strict';
  var stage = document.querySelector('.hero3'), button = stage && stage.querySelector('.night-btn');
  if (!button || !window.Dusk) return;
  var dusk = Dusk(stage, 'a, button'), day = stage.querySelector('.seven > img'), box = stage.querySelector('.life'), late = null, night = false;
  var load = function () {
    if (late) return;
    late = document.createElement('img');
    late.className = 'seven-night';
    late.alt = '';
    late.sizes = day.sizes;
    late.addEventListener('load', function () { late.classList.add('on'); });
    late.addEventListener('animationend', function () { stage.classList.remove('falling'); });
    late.srcset = day.getAttribute('data-night');
    day.after(late);
    var sheet = new Image();
    sheet.addEventListener('load', function () { box.style.setProperty('--night', 'url(' + sheet.src + ')'); box.classList.add('late'); });
    sheet.src = box.getAttribute('data-night');
  };
  // It gets dark, and then the lights go on (slowly: when the button was pressed).
  var set = function (slowly) {
    if (night) load();
    stage.classList.toggle('night', night);
    stage.classList.toggle('falling', night && slowly);
    button.setAttribute('aria-pressed', String(night));
    button.title = night ? 'Back to day' : 'The city at night';
  };
  ['pointerenter', 'focus'].forEach(function (what) { button.addEventListener(what, load); });
  button.addEventListener('click', function () {
    night = !night;
    dusk.keep(night);
    dusk.fade(function () { set(true); });
  });
  // Back from a map or the City Builder, where the night may have begun or ended
  window.addEventListener('pageshow', function (e) { if (e.persisted && dusk.kept() !== night) { night = !night; set(false); } });
  night = dusk.kept();
  set(false);
  button.hidden = false;
})();
