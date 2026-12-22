// The passport page (/play/passport/): stamps and word stars, one world at a time, the pet, the badges, and printing it.
// site.js runs first and shares what other pages need too (window.atlasPassport). Everything is read from this browser.
(function () {
  'use strict';
  var P = window.atlasPassport, box = document.querySelector('.pp-all');
  if (!P || !box) return;
  var make = P.make, store = P.store;
  var one = function (s, r) { return (r || document).querySelector(s); };
  var all = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var secs = all('.pp-world', box);
  var worldOf = function (sec) { return sec.getAttribute('data-world'); };
  var visa = function (w) { return one('.pp-visas [data-pick="' + w + '"]'); };
  var fill = function (el, part) { el.style.width = Math.round(part * 1000) / 10 + '%'; };

  // ---------- Stamps, the stars won in each place's word quiz, and the next place to open ----------
  var latest = '';   // the world with the newest stamp
  var nextUp = {};   // world: the link to its next place without a stamp
  var draw = function () {
    var stamps = P.stamps(), checks = store.get('atlas.checks', {}) || {}, sum = 0, places = 0, won = 0, most = 0, newest = 0;
    secs.forEach(function (sec) {
      var w = worldOf(sec), lis = all('[data-pp]', sec), got = 0, at = -1, when = 0, next = null;
      lis.forEach(function (li, i) {
        var key = li.getAttribute('data-pp'), t = stamps[key] ? Number(stamps[key]) || 1 : 0, a = li.firstElementChild;
        var max = li.hasAttribute('data-q') ? Number(li.getAttribute('data-q')) : 3, n = Math.min(checks[key] || 0, max);
        var row = one('.pp-st', a), say = one('.sr-only', a);
        most += max;
        li.classList.toggle('got', !!t);
        li.classList.remove('next');
        if (row) row.remove();
        if (say) say.remove();
        if (!t) return;
        got++;
        won += n;
        if (t > when) { when = t; at = i; }
        li.style.setProperty('--i', got);
        if (max) {
          row = make('span', 'pp-st');
          row.setAttribute('aria-hidden', 'true');
          for (var k = 0; k < max; k++) row.appendChild(make(k < n ? 'b' : 'i', '', '\u2605'));
          one('.pp-art', a).after(row);
        }
        a.appendChild(make('span', 'sr-only', ' (visited' + (max ? ', ' + n + ' of ' + max + ' stars' : '') + ')'));
      });
      // the next stamp: the first place still missing after the one opened last
      for (var k = 1; k <= lis.length && !next; k++) if (!lis[(at + k) % lis.length].classList.contains('got')) next = lis[(at + k) % lis.length];
      var go = one('.pp-go', sec), old = one('.pp-next', go), full = got === lis.length;
      if (old) old.remove();
      nextUp[w] = next ? next.firstElementChild : null;
      if (next) {
        var link = make('a', 'pp-next'), im = make('img'), tx = make('span', '', got ? 'Next stamp' : 'First stamp');
        next.classList.add('next');
        link.href = nextUp[w].getAttribute('href');
        im.src = one('img', next).getAttribute('src');
        im.alt = '';
        tx.append(' ', make('b', '', one('.pp-name', next).textContent.replace(/ \(.+\)$/, '')));   // "Treasury", not "Treasury (Temple of Saturn)"
        link.append(im, tx);
        go.prepend(link);
      }
      one('.pp-count', sec).textContent = got;
      sec.classList.toggle('complete', full);
      sec.classList.toggle('has', got > 0);
      one('b', visa(w)).textContent = got;
      visa(w).style.setProperty('--p', got / lis.length * 100);
      visa(w).classList.toggle('complete', full);
      if (when > newest) { newest = when; latest = w; }
      sum += got;
      places += lis.length;
    });
    one('.pp-total strong').textContent = sum;
    one('.pp-stars').hidden = false;
    one('.pp-stars strong').textContent = won;
    one('.pp-stars span').textContent = most;
    fill(one('.pp-id > .pp-bar span'), sum / places);
  };

  // ---------- One world at a time, picked by its stamp ----------
  var asked = function () { var m = location.hash.match(/^#pp-([a-z]+)$/); return m && P.names[m[1]] ? m[1] : ''; };
  var open = function (w, go) {
    secs.forEach(function (s) {
      var on = worldOf(s) === w, v = visa(worldOf(s));
      s.classList.toggle('on', on);
      if (on) v.setAttribute('aria-current', 'true'); else v.removeAttribute('aria-current');
    });
    if (!go) return;
    if (asked() !== w) history.replaceState(null, '', '#pp-' + w);   // so that Back from a place comes back to this world
    var h = document.getElementById('pp-' + w), top = h.getBoundingClientRect().top;
    h.focus({ preventScroll: true });
    if (top < 64 || top > innerHeight * .6) h.scrollIntoView();
  };
  secs.forEach(function (s) { one('h2', s).tabIndex = -1; });
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href^="#pp-"]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    open(a.getAttribute('href').slice(4), true);
  });
  window.addEventListener('hashchange', function () { if (asked()) open(asked(), true); });

  // ---------- The pet: a baby until 20 stamps, young until 60, then grown. A tap gives a happy hop ----------
  var petBox = one('.pp-pet'), pick = one('.pet-pick', petBox), home = one('.pet-home', petBox), pic = one('.pet-pic', petBox);
  var pet = null;
  var drawPet = function () {
    pet = store.get('atlas.pet', null);
    if (pet && !P.pets[pet.kind]) pet = null;
    pick.hidden = !!pet;
    home.hidden = !pet;
    if (!pet) return;
    var n = P.stampCount(), a = P.petAge(n), next = P.grow[a + 1], left = next ? next[2] - n : 0, img = one('img', pic) || pic.appendChild(make('img'));
    img.src = P.petSrc(pet.kind, a, 512);
    img.alt = '';
    pic.setAttribute('aria-label', 'Pat your ' + P.pets[pet.kind]);
    one('.pet-name', petBox).textContent = P.grow[a][1] + ' ' + P.pets[pet.kind];
    one('.pet-next', petBox).textContent = next ? left + (left === 1 ? ' more stamp' : ' more stamps') + ' until it is ' + next[1].toLowerCase() + '.' : 'All grown up! Thank you for exploring.';
    fill(one('.pp-bar span', petBox), next ? (n - P.grow[a][2]) / (next[2] - P.grow[a][2]) : 1);
  };
  all('.pet-opt', petBox).forEach(function (b) {
    b.addEventListener('click', function () { store.set('atlas.pet', { kind: b.getAttribute('data-pet') }); drawPet(); pic.focus(); });
  });
  pic.addEventListener('click', function () { pic.classList.remove('happy'); void pic.offsetWidth; pic.classList.add('happy'); });
  one('.pet-change', petBox).addEventListener('click', function () { pick.hidden = false; home.hidden = true; one('.pet-opt', petBox).focus(); });
  petBox.hidden = false;

  // ---------- Badges: tap one to see how to win it, and where ----------
  var PLAY = {
    planner: ['/play/city-builder/', 'Build a city'], challenge: ['/play/city-builder/', 'Pick a challenge'], quiz: ['/play/quiz/', 'Play the quiz'],
    hunt: ['/play/map-hunt/', 'Start a hunt'], memory: ['/play/memory/', 'Play memory match'], words: ['/play/word-search/', 'Play word search'],
    sort: ['/play/world-sort/', 'Play World sort'], shadows: ['/play/shadows/', 'Play Shadow match'], zoom: ['/play/zoom/', 'Play Zoom detective'],
    odd: ['/play/odd-one-out/', 'Play Odd one out'], puzzle: ['/play/puzzle/', 'Make a puzzle']
  };
  var EASY = ['first', 'puzzle', 'hunt', 'memory', 'words', 'traveler', 'challenge', 'shadows', 'sort', 'zoom', 'planner', 'quiz', 'odd'];
  var medals = one('.badges'), info = one('.badge-info'), got = {}, shown = '';
  var medalArt = function (b) {
    var art = make('span', 'medal-art'), im = make('img');
    im.src = '/assets/thumbs/' + b[3] + '.webp?v=' + P.thumbsV;
    im.alt = '';
    im.loading = 'lazy';
    art.appendChild(im);
    return art;
  };
  var badge = function (id) { return P.badges.filter(function (b) { return b[0] === id; })[0]; };
  // where to win it: [address, what the button says]
  var where = function (id) {
    if (PLAY[id]) return PLAY[id];
    if (P.names[id]) return ['#pp-' + id, got[id] ? 'See its stamps' : 'See what is left'];
    if (id === 'first') return nextUp.egypt ? [nextUp.egypt.getAttribute('href'), 'Open a place'] : null;
    var w = Object.keys(P.names).filter(function (k) { return !P.visited(k); })[0];
    return w ? ['#pp-' + w, 'Go to ' + P.names[w]] : null;
  };
  var showBadge = function (id) {
    var b = badge(id), to = where(id), text = make('p'), how = b[2], n = P.names[id] ? P.visited(id) : 0;
    shown = id;
    if (n && !got[id]) how = how.replace(/\.$/, '') + ': ' + n + ' of ' + P.totals[id] + ' so far.';
    text.append(make('b', '', b[1]), ' ', make('span', '', (got[id] ? 'Earned! ' : '') + how));
    info.className = 'badge-info' + (got[id] ? ' got' : '');
    info.replaceChildren(medalArt(b), text);
    if (to) { var a = make('a', 'btn btn-sm', to[1]); a.href = to[0]; info.appendChild(a); }
    all('.medal', medals).forEach(function (m) { m.setAttribute('aria-pressed', String(m.getAttribute('data-id') === id)); });
  };
  var drawBadges = function () {
    got = P.earned();
    var n = P.badges.filter(function (b) { return got[b[0]]; }).length, v = one('.pv-badges a');
    medals.replaceChildren();
    P.badges.forEach(function (b) {
      var li = make('li'), m = make('button', 'medal' + (got[b[0]] ? ' got' : ''));
      m.type = 'button';
      m.setAttribute('data-id', b[0]);
      m.append(medalArt(b), make('span', 'medal-name', b[1]), make('span', 'sr-only', got[b[0]] ? ' (earned)' : ' (not yet)'));
      m.addEventListener('click', function () { showBadge(b[0]); });
      li.appendChild(m);
      medals.appendChild(li);
    });
    one('b', v).textContent = n;
    v.style.setProperty('--p', n / P.badges.length * 100);
    v.classList.toggle('complete', n === P.badges.length);
    one('.pp-badges .pp-count').textContent = n;
    // it opens on the one to win next: an easy one first, then the world that is closest to complete
    var worlds = Object.keys(P.names).sort(function (a, b) { return P.visited(b) / P.totals[b] - P.visited(a) / P.totals[a]; });
    showBadge(shown || EASY.concat(worlds).filter(function (id) { return !got[id]; })[0] || 'traveler');
  };
  one('.pp-badges').hidden = false;
  one('.pv-badges').hidden = false;

  // ---------- Print it, or clear everything ----------
  one('.pp-print').addEventListener('click', function () {
    var wait = all('.pp-book img, .medal.got img').filter(function (i) { return !i.complete; }), left = wait.length, done = false;
    var go = function () { if (done) return; done = true; window.print(); };
    if (!left) return go();
    wait.forEach(function (i) { i.onload = i.onerror = function () { if (!--left) go(); }; i.loading = 'eager'; });
    setTimeout(go, 4000);
  });
  one('.pp-print').hidden = false;
  // every key the site saves starts with "atlas."
  var saved = function () { try { return Object.keys(localStorage).filter(function (k) { return k.indexOf('atlas.') === 0; }); } catch (e) { return []; } };
  var clear = one('.pp-clear');
  clear.addEventListener('click', function () {
    if (!window.confirm('Clear your stamps, stars, badges, scores, cards, saved cities and homeschool days on this device? This cannot be undone.')) return;
    saved().forEach(function (k) { try { localStorage.removeItem(k); } catch (e) {} });
    history.replaceState(null, '', location.pathname);
    location.reload();
  });

  var drawAll = function () { draw(); drawPet(); drawBadges(); clear.hidden = !saved().length; };
  drawAll();
  info.setAttribute('role', 'status');   // read out when it changes, not as the page opens
  open(asked() || latest || 'egypt');
  box.classList.add('one');
  // coming back with the Back button: the page can be the old one, kept in memory
  window.addEventListener('pageshow', function (e) { if (e.persisted) drawAll(); });
})();
