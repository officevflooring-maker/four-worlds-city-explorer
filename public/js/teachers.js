// The Teachers page (/teachers/): one topic open at a time, picked with its tab, and the buttons that pick lessons by grade
// and length. The homeschool page's weeks use the same tabs. Without it every topic is open, one under the other.
(function () {
  'use strict';
  var box = document.querySelector('.units');
  if (!box) return;
  var all = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var units = all('.tu', box), tabs = all('.tt', box);

  // ---------- One topic at a time. Its name in the address brings Back (and a shared link) to the same topic ----------
  var asked = function () { return units.filter(function (u) { return '#' + u.id === location.hash; })[0]; };
  var open = function (unit, go) {
    units.forEach(function (u) { u.classList.toggle('on', u === unit); });
    tabs.forEach(function (t) {
      if (t.hash === '#' + unit.id) t.setAttribute('aria-current', 'true'); else t.removeAttribute('aria-current');
    });
    if (!go) return;
    if (location.hash !== '#' + unit.id) history.replaceState(null, '', '#' + unit.id);
    var h = unit.querySelector('h2'), top = unit.getBoundingClientRect().top;
    h.focus({ preventScroll: true });
    if (top < 60 || top > innerHeight * .62) unit.scrollIntoView();
  };
  units.forEach(function (u) { u.querySelector('h2').tabIndex = -1; });
  box.addEventListener('click', function (e) {
    var a = e.target.closest('.tt, .tt-go');   // a tab, or the link to the next week
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    open(document.getElementById(a.hash.slice(1)), true);
  });
  window.addEventListener('hashchange', function () { if (asked()) open(asked(), true); });
  open(asked() || box.querySelector('.tu[data-now]') || units[0]);   // data-now: the week they are in (homeschool.js)
  box.classList.add('one');

  // ---------- All lessons: by grade and by length ----------
  if (!box.querySelector('.lfs')) return;   // the homeschool page has no such list
  var rows = all('.lrs > li', box), chips = all('.lf .chip', box), say = box.querySelector('.lf-n'), pick = { g: '', t: '' };
  var draw = function () {
    var g = pick.g ? pick.g.split(' ').map(Number) : null, n = 0;
    rows.forEach(function (li) {
      var r = li.getAttribute('data-g').split(' ').map(Number);
      li.hidden = !!(g && (r[1] < g[0] || r[0] > g[1])) || !!(pick.t && pick.t !== li.getAttribute('data-t'));
      if (!li.hidden) n++;
    });
    say.textContent = pick.g || pick.t ? n + (n === 1 ? ' lesson' : ' lessons') : '';
  };
  chips.forEach(function (b) {
    var what = b.hasAttribute('data-g') ? 'g' : 't';
    b.addEventListener('click', function () {
      pick[what] = b.getAttribute('data-' + what);
      chips.forEach(function (c) { if (c.hasAttribute('data-' + what)) c.setAttribute('aria-pressed', String(c === b)); });
      draw();
    });
  });
  box.querySelector('.lfs').hidden = false;
})();
