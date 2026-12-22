// Map hunt (/worlds/{world}/#hunt): read a clue about a place, then find it on the city map.
// Eight clues a round. Best scores are kept in this browser only.
(function () {
  'use strict';
  var shell = document.querySelector('[data-map]');
  var startBtn = shell && shell.querySelector('.hunt-start');
  if (!startBtn) return;
  var map = shell.querySelector('.city'), bar = shell.querySelector('.hunt-bar'), info = shell.querySelector('.map-info');
  var labels = document.getElementById('show-labels'), pick = shell.querySelector('.map-pick');
  var world = (document.body.className.match(/\bworld-(egypt|roman|medieval|modern|green|future|heaven)\b/) || [])[1];
  var KEY = 'atlas.hunt', ROUND = 8;
  var store = {
    get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };
  var make = function (tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; };
  var button = function (text, cls, fn) { var b = make('button', cls, text); b.type = 'button'; b.addEventListener('click', fn); return b; };
  var shuffle = function (a) { for (var i = a.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)); var t = a[i]; a[i] = a[j]; a[j] = t; } return a; };
  var tiles = Array.prototype.slice.call(map.querySelectorAll('.tile[data-name]:not(.decor)'));
  var round = [], res = [], at = 0, firstTry = 0, tries = 0, solved = false, active = false;

  // The clue is the place's one-line summary with the words of its name left blank. It comes back as text, hidden words, text, ...
  // Hidden words side by side ("green roof", "statues of emperors") share one blank.
  var SMALL = ['the', 'and', 'for', 'with', 'from', 'that', 'its', 'above', 'many', 'long'];
  var clueFor = function (tile) {
    var words = tile.getAttribute('data-name').toLowerCase().replace(/\(.*?\)/g, ' ').split(/[^a-z]+/).filter(function (w) { return w.length > 2 && SMALL.indexOf(w) < 0; });
    var ways = words.map(function (w) { return w.length === 3 ? w + 's?\\b' : /[^aeiou]y$/.test(w) ? w.slice(0, -1) + '(?:y|ies)[a-z]*' : w + '[a-z]*'; });
    var text = tile.getAttribute('data-sum');
    if (ways.length) text = text.replace(new RegExp('\\b(?:' + ways.join('|') + ')', 'gi'), '\u0001$&\u0002').replace(/\u0002([ -](?:of )?)\u0001/g, '$1');
    return text.split(/[\u0001\u0002]/);
  };
  var fillIn = function () {
    bar.querySelectorAll('.blank').forEach(function (b) { b.textContent = b.getAttribute('data-word'); b.classList.add('on'); b.style.width = ''; });
  };
  var reset = function () {
    tiles.forEach(function (t) { t.classList.remove('hunt-ok', 'hunt-no', 'hunt-show', 'on'); });
    map.classList.remove('filtering');
  };
  var hint = function () {
    var cat = round[at].getAttribute('data-cat');
    map.classList.add('filtering');
    tiles.forEach(function (t) { t.classList.toggle('on', t.getAttribute('data-cat') === cat); });
  };
  // One dot for each clue: green when it was found on the first try.
  var dots = function () {
    var box = make('span', 'hunt-dots');
    box.setAttribute('role', 'img');
    box.setAttribute('aria-label', 'Found on the first try: ' + firstTry);
    round.forEach(function (t, i) { box.append(make('i', res[i] || (i === at ? 'now' : ''))); });
    return box;
  };
  var say = function (text, cls) { var m = bar.querySelector('.hunt-msg'); m.className = 'hunt-msg' + (cls ? ' ' + cls : ''); m.textContent = text; return m; };
  var showClue = function () {
    reset();
    tries = 0;
    solved = false;
    bar.innerHTML = '';
    var top = make('p', 'hunt-top', 'Clue ' + (at + 1) + ' of ' + round.length);
    top.append(dots());
    var clue = make('p', 'hunt-clue');
    clueFor(round[at]).forEach(function (part, i) {
      if (i % 2 === 0) { clue.appendChild(document.createTextNode(part)); return; }
      var b = make('span', 'blank');
      b.setAttribute('data-word', part);
      b.style.width = Math.max(2.2, part.length * .5) + 'em';
      b.appendChild(make('span', 'sr-only', 'blank'));
      clue.appendChild(b);
    });
    var msg = make('p', 'hunt-msg', 'Find this place on the map.');
    msg.setAttribute('aria-live', 'polite');
    var acts = make('p', 'hunt-acts');
    acts.append(button('Hint', 'ctrl', function () { hint(); say('Hint: it is one of the bright places.'); }),
      ' ', button('Skip', 'ctrl', function () { reveal(false); }), ' ', button('Stop', 'ctrl', stop));
    bar.append(top, clue, msg, acts);
    clue.setAttribute('tabindex', '-1');
    clue.focus({ preventScroll: true });
  };
  var next = function () {
    at++;
    if (at < round.length) showClue(); else finish();
  };
  var reveal = function (found) {
    var tile = round[at];
    solved = true;
    res[at] = found && !tries ? 'ok' : 'late';
    bar.querySelector('.hunt-dots').replaceWith(dots());
    reset();
    fillIn();
    tile.classList.add(found ? 'hunt-ok' : 'hunt-show');
    var name = tile.getAttribute('data-name');
    var m = say(found ? (tries ? 'Found it: ' : 'Found it on the first try: ') + name + '. ' : 'It was the ' + name + '. ', found ? 'ok' : '');
    var link = make('a', '', 'Read about it');
    link.href = tile.querySelector('a').href;
    m.appendChild(link);
    var acts = bar.querySelector('.hunt-acts');
    acts.innerHTML = '';
    var go = button(at + 1 < round.length ? 'Next clue' : 'See your score', 'btn', next);
    acts.append(go, ' ', button('Stop', 'ctrl', stop));
    go.focus({ preventScroll: true });
  };
  var finish = function () {
    reset();
    var best = store.get(KEY, {}) || {};
    var prev = best[world] || 0;
    if (firstTry > prev) { best[world] = firstTry; store.set(KEY, best); }
    var done = store.get('atlas.done', {}) || {};
    if (!done.hunt) { done.hunt = 1; store.set('atlas.done', done); }
    if (window.atlasBadges) window.atlasBadges();
    bar.innerHTML = '';
    var head = make('p', 'hunt-clue', 'You found ' + firstTry + ' of ' + round.length + ' places on the first try!');
    head.setAttribute('tabindex', '-1');
    var msg = make('p', 'hunt-msg', firstTry === round.length ? 'A perfect hunt. You know this city well.' : (prev && firstTry > prev ? 'That is your best score in this city.' : 'Play again for new clues.'));
    var acts = make('p', 'hunt-acts');
    acts.append(button('Play again', 'btn', start), ' ', button('Back to exploring', 'ctrl', stop));
    // The places of this round, each a link to its page; the ones found on the first try have a green ring.
    var board = make('ul', 'mi-group four hunt-board');
    round.forEach(function (t, i) {
      var li = make('li', res[i]), a = make('a'), im = make('img');
      im.src = t.querySelector('img').currentSrc;
      im.alt = '';
      a.href = t.querySelector('a').href;
      a.append(im, make('span', '', t.getAttribute('data-name')));
      if (res[i] === 'ok') a.append(make('span', 'sr-only', ', found on the first try'));
      li.append(a);
      board.append(li);
    });
    var others = make('p', 'hunt-others');
    var more = make('a', '', 'Hunt in another city');
    more.href = '/play/map-hunt/';
    others.appendChild(more);
    bar.append(head, msg, board, acts, others);
    head.focus({ preventScroll: true });
  };
  var start = function () {
    active = true;
    if (pick.value) { pick.value = ''; pick.dispatchEvent(new Event('change')); }   // no group stays lit up
    map.classList.add('hunting');
    shell.classList.add('hunt-on');   // the clue takes the place of the title beside the map (site.css)
    if (labels) { labels.checked = false; labels.disabled = true; map.classList.remove('show-labels'); }
    info.hidden = true;
    bar.hidden = false;
    round = shuffle(tiles.slice()).slice(0, ROUND);
    res = [];
    at = 0;
    firstTry = 0;
    showClue();
    shell.scrollIntoView({ block: 'start' });
  };
  var stop = function () {
    active = false;
    map.classList.remove('hunting');
    shell.classList.remove('hunt-on');
    reset();
    if (labels) labels.disabled = false;
    info.hidden = false;
    bar.hidden = true;
    bar.innerHTML = '';
    startBtn.focus({ preventScroll: true });
  };

  // While hunting, choosing a building answers the clue instead of opening its page.
  map.addEventListener('click', function (e) {
    if (!active) return;
    var tile = e.target.closest('.tile');
    if (!tile) return;
    e.preventDefault();
    e.stopPropagation();
    if (at >= round.length || solved) return;
    if (tiles.indexOf(tile) < 0) { say('Look for a building or a place, not a person, vehicle or tree.'); return; }
    if (tile === round[at]) {
      if (!tries) firstTry++;
      reveal(true);
      return;
    }
    tries++;
    tile.classList.add('hunt-no');
    setTimeout(function () { tile.classList.remove('hunt-no'); }, 800);
    if (tries >= 2) hint();
    say('That is the ' + tile.getAttribute('data-name') + '. ' + (tries >= 2 ? 'Hint: it is one of the bright places.' : 'Try again!'), 'no');
  }, true);

  startBtn.hidden = false;
  startBtn.addEventListener('click', start);
  if (location.hash === '#hunt') {
    start();
    // The browser goes to #hunt (the heading) once the page has loaded: come back to the clue.
    var back = function () { requestAnimationFrame(function () { if (active) shell.scrollIntoView({ block: 'start' }); }); };
    if (document.readyState === 'complete') back(); else window.addEventListener('load', back);
  }
})();
