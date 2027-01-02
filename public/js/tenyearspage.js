// The free year on the product page of Ten Years Later (build/tenyears.php): "The river rises" with the class of the class map in
// this browser, with the example class, or with one pasted city. The year itself is in tenyears.js. No city and no name
// is sent anywhere, only "somebody played the free year", once per visit.
(function () {
  'use strict';
  var root = document.querySelector('[data-years="try"]');
  if (!root) return;
  var $ = function (s) { return root.querySelector(s); }, say = $('[data-say]'), box = $('.ty-box'), on = $('.ty-on'), back = $('.ty-back'), form = $('.ty-own'), told = form.querySelector('p');
  if (!window.TenYears || !window.FoundersKit || !window.fetch || !window.HTMLDialogElement) { box.textContent = 'This browser is too old for the game. A newer one on a computer or tablet will show it.'; form.hidden = true; return; }
  var ty, klass, act = null, sample = JSON.parse($('#ty-sample').textContent);
  var bar = function () { var n = act ? act.at() : 0; back.disabled = !n; on.disabled = false; on.textContent = ['Look at the maps \u2192', 'Show what happened \u2192', 'And in the real world \u2192', 'Play it again \u2192'][n]; };
  var play = function (list) {
    if (act) act.close();
    act = null;
    act = ty.play(box, ty.RIVER, list.map(function (x) { return { n: x.n || (x.w ? x.w + '\u2019s City' : 'My City'), w: x.w, st: x.st }; }), { no: 2, of: 10, onStep: bar });
    bar();
  };
  var fit = function (x) { return x && x.st.base !== 'heaven' && x.st.cells.some(function (c) { return c.b; }); };
  var turn = function (d) { var n = act.at() + d; act.step(n >= act.steps ? 0 : Math.max(0, n)); if (root.getBoundingClientRect().top < -80) $('.ty-frame').scrollIntoView({ block: 'start' }); };
  var counted = false, count = function () { if (counted || location.protocol !== 'https:') return; counted = true; fetch('/c/e', { method: 'POST', body: JSON.stringify({ n: 'year-played' }), keepalive: true }).catch(function () {}); };
  on.addEventListener('click', function () { if (act) { turn(1); count(); } });
  back.addEventListener('click', function () { if (act) turn(-1); });
  var loading = null, load = function () {
    loading = loading || fetch(root.dataset.src).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }).then(function (d) {
      var kit = window.FoundersKit(d), book, mine;
      ty = window.TenYears(kit); klass = window.ClassBook(kit.art); book = klass.read();
      mine = book.list.filter(function (c) { return c.id === book.on; })[0];
      mine = mine ? mine.cities.map(function (x) { return klass.city(x[0], x[1], x[2]); }).filter(fit) : [];
      if (mine.length) say.textContent = 'These are the cities of your class, from the class map in this browser.';
      play(mine.length ? mine : sample.cities.map(function (x) { return klass.city(x[0], x[1], x[2]); }).filter(fit));
    });
    loading.catch(function (e) { loading = null; if (window.console) console.error(e); box.textContent = 'The cities could not be loaded. Please check your connection and open the page again.'; });
    return loading;
  };
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    load().then(function () {
      var l = klass.links(form.querySelector('input').value), x = l.length ? klass.city(l[0].code, '', '') : null;
      told.textContent = !x ? 'That is not a city link. In City Builder press Copy link and paste it here.' : x.st.base === 'heaven' ? 'This city stands on the Heavenly City\u2019s ground. It has no hard years, so it is not in the game.' : !fit(x) ? 'Nothing is built in this city yet.' : '';
      if (fit(x)) { say.textContent = 'This is ' + (x.n || 'your city') + '.'; play([x]); $('.ty-frame').scrollIntoView({ block: 'start', behavior: 'smooth' }); }
    }).catch(function () {});
  });
  if (!window.IntersectionObserver) { load(); return; }
  var eye = new IntersectionObserver(function (e) { if (e.some(function (x) { return x.isIntersecting; })) { eye.disconnect(); load(); } }, { rootMargin: '600px' });
  eye.observe(root);
})();
