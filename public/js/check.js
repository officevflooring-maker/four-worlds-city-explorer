// "Check yourself" on a place's page: read a meaning, pick the word. One question for each of the page's key words, with
// other words from the page and its world to choose from (data-more, written by build/worldpages.php). The best score
// stays on this device.
(function () {
  'use strict';
  var box = document.querySelector('.words-box'), go = box && box.querySelector('.check-go');
  if (!go) return;
  var list = box.querySelector('.words'), KEY = 'atlas.checks', page = box.getAttribute('data-key');
  var qs = Array.prototype.slice.call(list.children).filter(function (d) { return d.hasAttribute('data-more'); }).map(function (d) {
    return { t: d.querySelector('dt').textContent, d: d.querySelector('dd').textContent, more: d.getAttribute('data-more').split('|').filter(Boolean) };
  });
  if (qs.length < 2) return;
  var make = function (tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; };
  var shuffle = function (a) { for (var i = a.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)), x = a[i]; a[i] = a[j]; a[j] = x; } return a; };
  var read = function () { try { return JSON.parse(localStorage.getItem(KEY)) || {}; } catch (e) { return {}; } };
  var write = function (n) { var s = read(); if (n > (s[page] || 0)) { s[page] = n; try { localStorage.setItem(KEY, JSON.stringify(s)); } catch (e) {} } };
  var start = go.querySelector('button'), done = make('p', 'check-done');
  done.setAttribute('role', 'status');
  go.before(done);
  var stars = function (n) { return '\u2605'.repeat(n) + '\u2606'.repeat(qs.length - n); };
  var show = function (n, text) {
    var s = make('span', 'check-stars', stars(n));
    s.setAttribute('aria-hidden', 'true');
    done.replaceChildren(s, ' ' + text);
    start.textContent = 'Try again';
  };
  var best = Math.min(read()[page] || 0, qs.length);
  if (best) show(best, 'Your best: ' + best + ' of ' + qs.length);
  go.hidden = false;

  start.addEventListener('click', function () {
    var at = 0, right = 0, order = shuffle(qs.slice()), panel = make('div', 'check');
    var count = make('p', 'check-n'), ask = make('p', 'check-q'), opts = make('div', 'check-opts'), say = make('p', 'check-say'), next = make('button', 'btn btn-sm');
    next.type = 'button';
    say.setAttribute('role', 'status');
    ask.tabIndex = -1;
    var foot = make('div', 'check-foot');
    foot.append(say, next);
    panel.append(count, ask, opts, foot);
    box.style.minHeight = box.offsetHeight + 'px';   // the page below stays where it is
    list.hidden = go.hidden = done.hidden = true;
    list.after(panel);
    var draw = function () {
      var q = order[at], other = shuffle(qs.filter(function (o) { return o !== q; }))[0];
      count.textContent = 'Question ' + (at + 1) + ' of ' + order.length;
      ask.replaceChildren(make('b', '', q.d), ' Which word is it?');
      say.textContent = '';
      say.className = 'check-say';
      next.hidden = true;
      opts.replaceChildren();
      shuffle([q.t, other.t].concat(shuffle(q.more.slice()).slice(0, 2))).forEach(function (t) {
        var b = make('button', 'check-opt', t);
        b.type = 'button';
        b.addEventListener('click', function () {
          var ok = t === q.t;
          if (ok) right++;
          Array.prototype.forEach.call(opts.children, function (o) {
            o.disabled = true;
            if (o.textContent === q.t) o.classList.add('yes'); else if (o === b) o.classList.add('no');
          });
          say.textContent = ok ? 'Yes!' : 'Not this time. It is \u201c' + q.t + '\u201d.';
          say.classList.add(ok ? 'yes' : 'no');
          next.textContent = at + 1 < order.length ? 'Next' : 'See your stars';
          next.hidden = false;
          next.focus({ preventScroll: true });
        });
        opts.appendChild(b);
      });
    };
    next.addEventListener('click', function () {
      if (++at < order.length) { draw(); ask.focus({ preventScroll: true }); return; }
      write(right);
      panel.remove();
      list.hidden = go.hidden = done.hidden = false;
      box.style.minHeight = '';
      show(right, right === order.length ? right + ' of ' + right + '. You know these words!' : right + ' of ' + order.length + '. Read the words once more, then try again.');
      start.focus({ preventScroll: true });
    });
    draw();
    ask.focus({ preventScroll: true });
  });
})();
