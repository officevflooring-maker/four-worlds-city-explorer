// The homeschool page: a tick for every day that is done, and the week plans on paper. It runs before teachers.js, which opens
// one week at a time: the week with data-now, unless the address asks for another. Without it the page has no ticks.
// A unit study's own page (build/unitpages.php) has one of the weeks, with the same ticks and no tabs; its number is in data-no.
(function () {
  'use strict';
  var box = document.querySelector('.weeks');
  if (!box) return;
  // Kept in this browser only, never sent anywhere: { egypt: [0, 2], last: "egypt" }. The passport page can clear it.
  var KEY = 'atlas.week', DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], all = {};
  try { all = JSON.parse(localStorage.getItem(KEY)); } catch (e) {}
  if (Object.prototype.toString.call(all) !== '[object Object]') all = {};
  var save = function () { try { localStorage.setItem(KEY, JSON.stringify(all)); } catch (e) {} };
  var list = function (s, r) { return Array.prototype.slice.call(r.querySelectorAll(s)); };
  var make = function (tag, cls) { var e = document.createElement(tag); e.className = cls; return e; };
  var weeks = list('.tu', box);
  var did = function (id) { return Array.isArray(all[id]) ? all[id] : []; };
  var full = function (w) { return did(w.id).length >= DAYS.length; };

  // ---------- The ticks ----------
  var draw = function (week, k, spoken) {
    var days = did(week.id), n = days.length, tab = box.querySelector('.tt[href="#' + week.id + '"]');
    list('.wd, .ud', week).forEach(function (li, d) {
      li.classList.toggle('did', days.indexOf(d) > -1);
      li.querySelector('.wd-tick').setAttribute('aria-pressed', String(days.indexOf(d) > -1));
    });
    if (tab) {
      var mark = tab.querySelector('.tt-n') || tab.appendChild(make('span', 'tt-n'));
      mark.hidden = !n;
      mark.classList.toggle('full', full(week));
      mark.textContent = full(week) ? '\u2605' : n + '/' + DAYS.length;
      mark.setAttribute('role', 'img');
      mark.setAttribute('aria-label', full(week) ? 'done' : n + ' of ' + DAYS.length + ' days done');
    }
    var say = !n ? '' : full(week) ? '\u2605 Week ' + (week.getAttribute('data-no') || k + 1) + ' is done!' : n + ' of ' + DAYS.length + ' days done';
    if (spoken || say) week.querySelector('.wk-done').textContent = say;
  };
  weeks.forEach(function (week, k) {
    list('.wd, .ud', week).forEach(function (li, d) {
      var b = make('button', 'wd-tick');
      b.type = 'button';
      b.setAttribute('aria-label', DAYS[d] + ' done');
      b.title = 'Tick it when it is done';
      b.appendChild(make('i', ''));
      b.addEventListener('click', function () {
        var days = did(week.id), on = days.indexOf(d);
        if (on > -1) days.splice(on, 1); else days.push(d);
        all[week.id] = days.sort();
        all.last = week.id;
        save();
        draw(week, k, true);
      });
      li.appendChild(b);
    });
    draw(week, k);
  });
  // the week they are in the middle of, or the one after the week they finished
  var now = weeks.filter(function (w) { return w.id === all.last; })[0];
  if (now && full(now)) now = weeks.slice(weeks.indexOf(now)).concat(weeks).filter(function (w) { return !full(w); })[0];
  if (now) now.setAttribute('data-now', '');

  // ---------- On paper: the open week, or all seven, one page each. Its pictures load first ----------
  window.addEventListener('afterprint', function () { document.body.classList.remove('print-weeks'); });
  list('.wk-print', box).forEach(function (b) {
    b.hidden = false;
    b.addEventListener('click', function () {
      var every = b.hasAttribute('data-all');
      document.body.classList.toggle('print-weeks', every);
      var wait = list('img', every ? box : b.closest('.tu')).filter(function (i) { return !i.complete; });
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
