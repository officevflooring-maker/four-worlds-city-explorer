// City Mail (/city-mail/, /play/city-mail/): letters to a child from the people who live in the City Builder city that child built.
// This file has what all pages need: the people, how a city is read for a letter, the first letter (free), and the pens for a
// letter, an answer card, a map and an envelope. Letters 2 to 6 are in the buyer's script (atlas-products city-mail/, FILES store):
// they answer what the child wrote and notice what changed in the city. Everything happens in the visitor's browser.
//   var M = CityMail(kit)                 kit: FoundersKit(data)
//   M.town(code, name)                    a city as the letters see it. Throws 'empty', 'heaven' or 'few'
//   M.cast(town)                          who writes: {1, 2, 3, a, b, 5}, ids like 'rpeople-1'
//   M.open(box, n, o)                     → a promise of {letter, parts: [{id, name, pages: [{w, h, draw}]}]}
//     box: {child, code, name, cast, answers: {...}, codes: {1: code, ...}, ps, from}     o: {paper, print, parts, free}
(function () {
  'use strict';
  var hash = function (s) { var h = 2166136261, k; for (k = 0; k < s.length; k++) { h ^= s.charCodeAt(k); h = Math.imul(h, 16777619); } return h >>> 0; };
  var LET = 'ABCDEFGHIJ', LETTER = { egypt: 'g', roman: 'r', medieval: 'k', modern: 'm', green: 'e', future: 'f' };

  // ---------- The people ----------
  // Only what build/people.php says about them is told as true; the rest is their own small news. id: [name, who they are, hello, P.S.]
  var PEOPLE = {
    'gpeople-1': ['Merit', 'water carrier', 'Every day I fetch water in a clay jar and carry it home on my head. I have not spilled a drop since spring.', 'The jar is heavier than it looks.'],
    'gpeople-5': ['Hori', 'farmer', 'I sow when the flood goes down and I harvest in spring. Part of every harvest is paid as tax, and the scribe counts it twice.', 'The scribe is right. I counted it, too.'],
    'gpeople-3': ['Nefret', 'picker of figs', 'I help my family pick figs, and then I play with my ball. One of every ten figs gets lost on the way home. Nobody knows why.', 'I know why.'],
    'gpeople-6': ['Tiye', 'owner of a cat', 'I run a small business of my own, and my cat runs me. She keeps the mice away from our grain.', 'The cat has read this letter and has no questions.'],
    'gworker-2': ['Senbi', 'helper of the builders', 'I bring water to the builders, for the mortar and for everybody who is thirsty. My clay jar keeps it cool, even at noon.', 'I have sand in both shoes.'],
    'gpeople-2': ['Ani', 'scribe', 'I can read and write, and few people here can. So everybody comes to me when they want something written down.', 'Please excuse the spot. That is ink.'],
    'rpeople-1': ['Livia', 'seller of wool', 'I run my own business, and I sell wool. I am not allowed to vote, but everybody asks me what I think.', 'I think it is a good city.'],
    'rpeople-4': ['Felix', 'merchant', 'I buy and sell olive oil and grain that come in by ship. I carry the full jars myself, because I trust nobody else with them.', 'I have dropped only one. It was a big one.'],
    'rpeople-3': ['Titus', 'pupil', 'I go to a teacher, and he shows us how to read, write and do arithmetic. I am best at going home.', 'My teacher says that I spelled everything right. Almost.'],
    'rpeople-5': ['Julia', 'shopper', 'Our apartment has no kitchen, so I buy our food every day. I know every seller by name, and they know that I count my change.', 'The bread was still warm today.'],
    'rpeople-6': ['Marcus', 'soldier', 'I am a soldier, and I serve for about 25 years. When there is no war, we build roads and bridges. I like that part better.', 'My helmet itches.'],
    'rworker-2': ['Gaius', 'carpenter', 'I build roofs, scaffolding and the wooden molds for arches. When an arch is dry, my wood comes out, and the arch stays up. I always watch that from a few steps away.', 'So far all of them stayed up.'],
    'kpeople-1': ['Alice', 'daughter of the baker', 'We are up before dawn to light the oven. I carry the loaves to our customers, and they are so warm that I need no gloves in winter.', 'There are crumbs in this envelope. Sorry.'],
    'kworker-2': ['Thomas', 'carpenter', 'I build the frames of houses, and I join the beams with wooden pegs instead of nails. My own bed squeaks anyway.', 'I will fix the bed on Saturday.'],
    'kpeople-3': ['Robin', 'rider of a wooden horse', 'I play in the street with my wooden horse. He is called Thunder, and he never gets hungry.', 'Thunder says hello.'],
    'kpeople-6': ['Matilda', 'owner of a painted book', 'I own a small book with painted pages, and I read in it every day. In the evening the candle in my lantern lights my way home.', 'There is a snail painted on page nine.'],
    'kpeople-2': ['Hugh', 'squire', 'I look after a horse and armor that belong to a knight. One day I hope to be a knight myself. So far the horse listens only to him.', 'The horse ate the first page of this letter. This is the second try.'],
    'kworker-1': ['Walter', 'stonemason', 'I cut stones for walls and towers, and I carve my own small mark into them. If you look long enough, you will find it.', 'You have to look behind the ivy.'],
    'mpeople-1': ['Grace', 'walker', 'I go everywhere on foot, so I see everything first: new doors, new cats, and who is baking.', 'Somebody is baking right now.'],
    'mworker-2': ['Ben', 'carpenter', 'I frame houses, build stairs and fit doors and windows. If a door in this city closes very quietly, it was probably mine.', 'The loud one was not mine.'],
    'mpeople-3': ['Leo', 'walks to school', 'I am too young to drive, so I walk to school. I know five shortcuts, and two of them really are shorter.', 'I wrote this on the way. That is why it wobbles.'],
    'mpeople-5': ['Sam', 'expert on benches', 'I walk with a cane, so I like a good bench and a long green light. I have sat on everything in this city that you can sit on.', 'The best seat is in the sun until three.'],
    'mpeople-4': ['Rosa', 'runner', 'I run around the whole city every morning. I count my steps, and I lose count at the same corner every time.', 'It was 4,000 and something.'],
    'mpeople-6': ['Nora', 'walks with Biscuit', 'I am out with Biscuit in every kind of weather. He is a dog, and he thinks that he is the mayor.', 'Biscuit signed this letter, too. He used mud.'],
    'epeople-1': ['Linnea', 'weaver', 'My clothes are woven from the stems of a plant called flax. It has blue flowers, and it grows taller than my little brother.', 'My little brother says that this is not true. It is.'],
    'epeople-2': ['Rowan', 'ranger', 'I am the ranger. I keep the trails safe and count the animals. Yesterday I counted eleven deer, or one deer eleven times.', 'It looked at me as if it knew.'],
    'epeople-3': ['Fern', 'pupil in the forest', 'My classroom is outside, in all weather. Today we built a shelter out of branches. It held until lunch.', 'There is a leaf in the envelope. If not, it fell out.'],
    'epeople-5': ['Basil', 'gardener', 'I water our shared garden early in the morning, before the sun gets hot. Only the snails are up earlier.', 'I do not water the snails.'],
    'eworker-1': ['Ash', 'woodworker', 'I make tables and chairs, and I mend old ones so that they last longer. I sit on every chair first, to be sure.', 'I fell only once.'],
    'eworker-2': ['Oren', 'picker of apples', 'I pick apples. Some of my trees are older than my grandfather, and they still carry more than he can.', 'I ate one while I was writing.'],
    'fpeople-1': ['Nova', 'settler', 'I put on a suit with air and warmth whenever I go outside. It takes a while, so I try not to forget anything.', 'I forgot the letter the first time.'],
    'fpeople-2': ['Tom', 'engineer', 'I keep the air, the power and the machines running. If it hums, everything is fine. If it stops humming, I run.', 'It is humming.'],
    'fpeople-6': ['Pip', 'helper robot', 'I am small and round, and I count our supplies every night: 412 cans of soup, 96 blankets and one sock. I am still looking for the other sock.', 'I have read this letter 31 times. It is correct.'],
    'fpeople-5': ['Orion', 'doctor', 'I am the doctor here. When I am not sure, I ask the doctors on Earth by video. Their answer takes a while to arrive, so I hum.', 'Everybody in the city is healthy. One robot has a cold. We do not know how.'],
    'fpeople-3': ['Max', 'pilot', 'I take people and cargo from one landing pad to the next. Landing is the hard part, and I have landed every time.', 'The second time I also landed on the pad.'],
    'fworker-2': ['Bolt', 'robot with a cart', 'I push heavy things so that people don’t have to. I have never been tired. I have been stuck in a doorway.', 'It was a small doorway.'],
  };
  // Who writes which letter. a and b are the two neighbors who can't agree.
  var ROLES = {
    egypt: { 1: 'gpeople-1', 2: 'gpeople-5', 3: 'gpeople-3', a: 'gpeople-6', b: 'gworker-2', 5: 'gpeople-2' },
    roman: { 1: 'rpeople-1', 2: 'rpeople-4', 3: 'rpeople-3', a: 'rpeople-5', b: 'rpeople-6', 5: 'rworker-2' },
    medieval: { 1: 'kpeople-1', 2: 'kworker-2', 3: 'kpeople-3', a: 'kpeople-6', b: 'kpeople-2', 5: 'kworker-1' },
    modern: { 1: 'mpeople-1', 2: 'mworker-2', 3: 'mpeople-3', a: 'mpeople-5', b: 'mpeople-4', 5: 'mpeople-6' },
    green: { 1: 'epeople-1', 2: 'epeople-2', 3: 'epeople-3', a: 'epeople-5', b: 'eworker-1', 5: 'eworker-2' },
    future: { 1: 'fpeople-1', 2: 'fpeople-2', 3: 'fpeople-6', a: 'fpeople-5', b: 'fpeople-3', 5: 'fworker-2' },
  };
  var SOUNDS = { rooster: 'A rooster', bells: 'Bells', music: 'Music', quiet: 'Nothing at all, please' };
  // What stands at the top of each envelope, under the name.
  var ON = { 1: 'The first letter from your city', 2: 'A letter with a request', 3: 'Please open this in a quiet corner', 4: 'Urgent. Two people are waiting', 5: 'Secret. Look around before you open it', 6: 'From all of us' };

  window.CityMail = function (kit) {
    var t = kit.tools, T = t.T, para = t.para, box = t.box, rule = t.rule, disc = t.disc, pic = t.pic, INK = t.INK, art = kit.art, data = kit.data, P = t.P;
    var GRAY = '#555b66', PALE = '#a9afba';
    var person = function (id) { var x = PEOPLE[id]; return { id: id, name: x[0], job: x[1], hello: x[2], ps: x[3], world: P[id].world, look: data.worlds[P[id].world] }; };

    // ---------- A city, as the letters see it ----------
    var town = function (code, name) {
      var got = art.read(code), st = got && got.state, n, c, W = {}, e;
      if (!st || !st.cells.some(function (x) { return x.b; })) throw new Error('empty');
      c = t.survey(st, { name: name || got.name }); n = c.n;
      if (c.heaven) throw new Error('heaven');
      var stops = [], names = {};
      c.places.forEach(function (q) { q.k.forEach(function (k, i) { stops.push({ k: k, x: k % n, y: Math.floor(k / n), sq: q.at[i], code: q.code, name: q.name, the: t.the(q.name), needs: q.needs, world: q.world }); }); names[q.name] = (names[q.name] || 0) + q.at.length; });
      stops = stops.filter(function (s) { return !/building-materials$/.test(s.code) && s.world !== 'heaven'; });
      if (stops.length < 3) { e = new Error('few'); e.have = stops.length; throw e; }
      stops.forEach(function (s) { s.only = names[s.name] === 1; W[s.world] = (W[s.world] || 0) + 1; });
      var worlds = Object.keys(W).filter(function (w) { return LETTER[w]; }).sort(function (a, b) { return W[b] - W[a] || (a === st.base ? -1 : 1); });
      var tn = { code: code, c: c, st: st, n: n, name: c.name === 'My City' ? 'your city' : c.name, called: c.name, full: /^(my|the|city|town|our) /i.test(c.name) ? c.name : 'The City of ' + c.name, stops: stops, worlds: worlds, count: W,
        empty: st.cells.map(function (x, k) { return x.b || /~(road|water)$/.test(x.g || '') ? -1 : k; }).filter(function (k) { return k >= 0; }),
        homes: stops.filter(function (s) { return s.needs.indexOf('homes') >= 0; }), wet: function (k) { return /~water$/.test(st.cells[k].g || ''); }, roads: c.roads, plazas: st.cells.filter(function (x) { return /~plaza$/.test(x.g || ''); }).length };
      tn.way = tn.roads > 1 ? 'street' : tn.plazas ? 'square' : 'path';
      tn.far = function (a, b) { return Math.abs(a.x - b.x) + Math.abs(a.y - b.y); };
      tn.at = function (k) { return LET.charAt(k % n) + (Math.floor(k / n) + 1); };
      tn.near = function (s, list) { return (list || stops).filter(function (q) { return q.k !== s.k; }).sort(function (a, b) { return tn.far(a, s) - tn.far(b, s) || a.k - b.k; }); };
      return tn;
    };
    var cast = function (tn) {
      var main = ROLES[tn.worlds[0]], out = {}, k;
      for (k in main) out[k] = main[k];
      // When many of the buildings come from a second world, two of its people write, too.
      if (tn.worlds[1] && tn.count[tn.worlds[1]] * 4 >= tn.stops.length) { out.b = ROLES[tn.worlds[1]].b; out[5] = ROLES[tn.worlds[1]][5]; }
      return out;
    };
    // Where a person lives: an ordinary house first, each in another one while there are enough of them.
    var homeOf = function (tn, id, castOf) {
      var order = [1, 2, 3, 'a', 'b', 5], i = Math.max(0, order.findIndex(function (k) { return castOf[k] === id; }));
      var all = tn.homes.slice().sort(function (a, b) { var grand = function (s) { return /palace|castle/i.test(s.name) ? 1 : 0; }; return grand(a) - grand(b) || hash(a.code + a.k) - hash(b.code + b.k); });
      // When there are not enough houses, the others live where they work.
      if (i && all.length) all = all.concat(tn.stops.filter(function (s) { return s.only && !tn.wet(s.k) && all.indexOf(s) < 0 && s.needs.some(function (q) { return ['food', 'work', 'learn', 'health', 'lead', 'safety'].indexOf(q) >= 0; }); }));
      return all.length ? all[i % all.length] : null;
    };
    var steps = function (n) { return n === 1 ? 'one block' : t.word(n) + ' blocks'; };

    // ---------- Letter 1 ----------
    var first = function (bx) {
      var tn = town(bx.code, bx.name), me = person(bx.cast[1]), home = homeOf(tn, me.id, bx.cast), seed = hash(bx.child + '|' + tn.called), pick = function (a, s) { return a[(seed >>> (s || 0)) % a.length]; };
      var here = home || tn.stops[seed % tn.stops.length], others = tn.near(here).filter(function (s) { return s.only && s.name !== here.name; }), by = others[0], d = by ? tn.far(by, here) : 0;
      var view = tn.stops.filter(function (s) { return s.only && s !== here && s !== by && s.needs.indexOf('homes') < 0; }).sort(function (a, b) { var r = function (s) { var k = data.order.indexOf(s.code); return k < 0 ? 99 : k; }; return r(a) - r(b); })[0];
      var all = tn.way === 'street' ? 'The whole street' : 'Everybody here';
      return {
        n: 1, who: me, town: tn, home: here, photo: home ? 'Our house' : 'We sleep here',
        greet: 'Dear ' + (bx.child || 'builder') + ',',
        say: [
          'You don’t know me yet, but I live in your city. ' + me.hello,
          (home ? 'Last week we moved into the ' + t.low(here.name) + ' on square ' + here.sq + '. ' : 'There is no house for us yet, so we sleep in the ' + t.low(here.name) + ' on square ' + here.sq + '. ')
            + (by ? (d === 1 ? t.cap(by.the) + ' is right next door' : 'It is ' + steps(d) + ' from ' + by.the) : 'It is quiet here') + (view ? ', and from the window we can see ' + view.the + '. ' : '. ')
            + pick(['On the first night I lay awake and listened. Everything sounds new.', 'When we opened the door for the first time, a cat walked out. She has not told us whose she is.', 'On the first evening we sat outside on our boxes and had bread for dinner. It was the best table in the city.'], 3),
          'Everybody says that you built all this. People ask me what you are like, and I have no idea! So I am asking you. There is a card in the envelope with a few questions. You can write on it, or tell a grown-up what to write.',
          'Please answer soon. ' + all + ' wants to know, and they come to my door to ask.',
        ],
        bye: 'Your neighbor' + (tn.called === 'My City' ? '' : ' in ' + tn.name), ps: me.ps,
      };
    };
    // The questions of the first card: id, the question, and what to choose from (none: a line to write on).
    var ASK1 = function (tn) {
      return [['street', { street: 'Our street has no name yet. What should we call it?', square: 'The square where we meet has no name yet. What should we call it?', path: 'The path between our houses has no name. What should we call it?' }[tn.way]],
        ['first', 'Which place did you build first?'], ['sound', 'What should we hear in the morning?', SOUNDS]];
    };
    // What comes back at once on the screen, on the free page.
    // A child writes "my brother" and "where I can swim"; in a letter back to the child that is "your brother" and "where you can swim".
    var yours = function (s) {
      return String(s || '').replace(/\bI am\b|\bI[’']m\b/g, 'you are').replace(/\bI\b(?=\s+[a-z])/g, 'you').replace(/\bmyself\b/gi, 'yourself').replace(/\bmy\b/g, 'your').replace(/\bMy\b/g, 'Your').replace(/\bmine\b/g, 'yours').replace(/\bme\b/g, 'you');
    };
    var back = function (bx) {
      var tn = town(bx.code, bx.name), a = bx.answers || {}, me = person(bx.cast[1]), two = person(bx.cast[2]), s = (a.street || '').trim(), f = yours(a.first).trim(), out = [];
      if (s) out.push(s + '! We read your card aloud, and everybody tried the name three times. A sign is going up in the morning.');
      if (f) out.push('So the first place was ' + (/^(the|a|an|my|your|our) /i.test(f) ? f.charAt(0).toLowerCase() + f.slice(1) : 'the ' + f) + '. I walked over to look at it. It looks a little proud.');
      if (a.sound) out.push({ rooster: 'The rooster has already moved in. He has a good voice and no idea what time it is.', bells: 'The bells begin tomorrow. They will never be late. I will.', music: 'Somebody found a flute. He knows two songs, and we will hear both.', quiet: 'It is very quiet now. Even the cats walk on tiptoe.' }[a.sound]);
      if (!out.length) out.push('The card was empty, but the mailbox was not, and that made us happy, too.');
      out.push(two.name + ' is looking for a pen. I think there is a request coming.');
      return { greet: 'Dear ' + (bx.child || 'builder') + ',', say: out, bye: me.name, who: me, town: tn };
    };

    // ---------- Pens ----------
    // The strip along the edge of the paper, in the style of the writer's world.
    var strip = function (ctx, x, y, w, world) {
      var L = data.worlds[world], k, n, s, a = L.accent, d = L.deep;
      if (world === 'modern') { n = Math.round(w / 15); s = w / n; for (k = 0; k < n; k++) { var xx = x + k * s; t.shape(ctx, [[xx + 3, y], [xx + 3 + s * .5, y], [xx + s * .5, y + 8], [xx, y + 8]], k % 2 ? a : d); } return; }
      if (world === 'egypt') { n = Math.round(w / 12); s = w / n; [0, 4.5].forEach(function (dy, i) { ctx.strokeStyle = i ? a : d; ctx.lineWidth = 1.5; ctx.beginPath(); ctx.moveTo(x, y + 4 + dy); for (k = 0; k < n; k++) { ctx.lineTo(x + (k + .5) * s, y + dy); ctx.lineTo(x + (k + 1) * s, y + 4 + dy); } ctx.stroke(); }); return; }
      if (world === 'roman') { n = Math.round(w / 16); s = w / n; ctx.strokeStyle = d; ctx.lineWidth = 1.4; ctx.beginPath(); ctx.moveTo(x, y + 9); for (k = 0; k < n; k++) { var q = x + k * s; ctx.lineTo(q, y); ctx.lineTo(q + s * .7, y); ctx.lineTo(q + s * .7, y + 6); ctx.lineTo(q + s * .35, y + 6); ctx.lineTo(q + s * .35, y + 3); ctx.moveTo(q, y + 9); ctx.lineTo(q + s, y + 9); } ctx.stroke(); return; }
      if (world === 'green') { rule(ctx, x, y + 5, x + w, y + 5, d, 1); n = Math.round(w / 13); s = w / n; for (k = 0; k < n; k++) { var c = x + (k + .5) * s, u = k % 2 ? -1 : 1; ctx.beginPath(); ctx.moveTo(c - 4, y + 5); ctx.bezierCurveTo(c - 2, y + 5 - 6 * u, c + 4, y + 5 - 6 * u, c + 5, y + 5 - 5 * u); ctx.bezierCurveTo(c + 4, y + 5, c, y + 5, c - 4, y + 5); ctx.closePath(); ctx.fillStyle = k % 4 > 1 ? a : d; ctx.fill(); } return; }
      if (world === 'future') { n = Math.round(w / 22); s = w / n; for (k = 0; k < n; k++) { rule(ctx, x + k * s + 3, y + 4.5, x + (k + 1) * s - 3, y + 4.5, d, 1.1); disc(ctx, x + k * s, y + 4.5, k % 3 ? 1.6 : 3, k % 3 ? d : a); } disc(ctx, x + w, y + 4.5, 1.6, d); return; }
      n = Math.round(w / 15); s = w / n;                        // medieval: a chain of diamonds
      for (k = 0; k <= n; k++) { var r = k % 2 ? 1.8 : 4.2; t.shape(ctx, [[x + k * s, y + 4.5 - r], [x + k * s + r, y + 4.5], [x + k * s, y + 4.5 + r], [x + k * s - r, y + 4.5]], k % 2 ? d : a); }
    };
    // Paragraphs beside a picture: lines above `till` are `less` narrower. Gives the next baseline. dry: only measure.
    var flow = function (ctx, list, x, y, w, o) {
      list.forEach(function (str) {
        var hang = o.till ? Math.max(0, Math.ceil((o.till - y) / o.lead)) : 0, L = t.split(ctx, str, w, { f: o.f || 'S', s: o.s, hang: hang ? [hang, o.less] : null });
        if (!o.dry) L.forEach(function (line, i) { var at = x; line.forEach(function (b) { t.setFont(ctx, b[2], o.s); ctx.fillStyle = o.c || INK; ctx.fillText(b[0], at, y + i * o.lead); at += b[1] + L.gap; }); });
        y += L.length * o.lead + o.gap;
      });
      return y - o.gap;
    };
    // A piece of the painted city around one square, as a photo with a white edge.
    var photo = function (ctx, A, tn, k, x, y, w, h, tilt, words) {
      var cv = A.day, u = cv.width / 106, n = tn.n, i = k % n, j = Math.floor(k / n), cut = Math.round(74 * u) - cv.height, sx = (53 + (i - j) * 50 / n) * u, sy = (20 + (i + j + 1) * 25 / n) * u - cut;
      var sw = Math.min(cv.width, Math.max(50 / n * u * 3.1, cv.width * .21)), sh = sw * h / w, cx, cy;
      if (sh > cv.height) { sh = cv.height; sw = sh * w / h; }
      cx = Math.max(0, Math.min(cv.width - sw, sx - sw / 2)); cy = Math.max(0, Math.min(cv.height - sh, sy - sh * .68));
      ctx.save(); ctx.translate(x + w / 2, y + h / 2); ctx.rotate(tilt || 0); ctx.translate(-w / 2, -h / 2);
      ctx.fillStyle = '#e4e0d6'; ctx.fillRect(-6, -5, w + 15, h + (words ? 35 : 15)); ctx.fillStyle = '#ffffff'; ctx.fillRect(-7, -7, w + 14, h + (words ? 34 : 14)); ctx.strokeStyle = '#c9c4b8'; ctx.lineWidth = .7; ctx.strokeRect(-7, -7, w + 14, h + (words ? 34 : 14));
      ctx.fillStyle = A.sky; ctx.fillRect(0, 0, w, h);
      ctx.drawImage(cv, cx, cy, sw, sh, 0, 0, w, h);
      if (words) T(ctx, words, w / 2, h + 18, { f: 'H', s: 16, c: INK, a: 'c', max: w - 8 });
      ctx.fillStyle = '#ecdfae'; ctx.translate(w / 2, -7); ctx.rotate(-.05); ctx.fillRect(-27, -8, 54, 16);
      ctx.restore();
    };
    // The letter itself. L: {who, town, home, photo, greet, say: [...], bye, ps, more(ctx, W, H, y): something drawn under the words}
    var letter = function (ctx, W, H, L, A, bx) {
      var m = 54, w = W - 2 * m, look = L.who.look, s, lead, y, pw = 196, ph = 132, top = 152, room = 176, e;
      strip(ctx, m, 30, w, L.who.world); strip(ctx, m, H - 40, w, L.who.world);
      if (L.home) photo(ctx, A, L.town, L.home.k, W - m - pw - 2, 70, pw, ph, .035, L.photo);
      T(ctx, (L.home ? 'Square ' + L.home.sq + ', ' : '') + L.town.called, m, 76, { f: 'I', s: 12, c: GRAY, max: w - (L.home ? pw + 34 : 0) });
      T(ctx, L.greet, m, 118, { f: 'H', s: 31, c: look.ink, max: w - (L.home ? pw + 34 : 0) });
      // As large as the page allows.
      var ends = H - 60 - (L.foot || 232);
      for (s = 14.6; s > 10.6; s -= .2) { lead = s * 1.46; e = flow(ctx, L.say, m, top, w, { s: s, lead: lead, gap: lead * .5, till: L.home ? 70 + ph + 50 : 0, less: pw + 30, dry: 1 }); if (e - lead * .5 <= ends) break; }
      y = flow(ctx, L.say, m, top, w, { s: s, lead: lead, gap: lead * .5, till: L.home ? 70 + ph + 50 : 0, less: pw + 30 });
      if (L.more) { L.more(ctx, W, H, y, s, lead); return; }
      y = Math.max(y + lead * .7, H - 60 - 200);
      T(ctx, L.bye + ',', m, y, { f: 'S', s: s, max: w - room });
      T(ctx, L.who.name, m, y + 40, { f: 'H', s: 36, c: look.deep, max: w - room });
      T(ctx, L.who.job, m, y + 57, { f: 'I', s: 12, c: GRAY, max: w - room });
      var q = y + 84;
      if (L.ps) q = para(ctx, 'P.S. ' + L.ps, m, q, w - room, { s: Math.min(s, 13), lead: 17.5 }) + 6;
      if (bx && bx.ps) para(ctx, 'P.S. ' + (bx.from ? 'from ' + bx.from + ': ' : '') + bx.ps, m, q, w - room, { f: 'I', s: 12.4, lead: 16.5, c: '#1f5fa8', most: 3 });
      rule(ctx, W - m - 148, H - 58, W - m - 2, H - 58, PALE, .8);
      pic(ctx, A.face(L.who.id), W - m - 158, H - 60 - 198, 160, 200);
    };
    var cut = function (ctx, x, y, w, h) { ctx.strokeStyle = '#9aa1ad'; ctx.lineWidth = .9; ctx.strokeRect(x, y, w, h); };   // solid: cut; dashed: fold
    var ring = function (ctx, x, y, text, s) { disc(ctx, x, y, 6, '#fff', INK, 1); T(ctx, text, x + 12, y + 4, { s: s || 12.4 }); };
    // The card to send back. rows: [question, {choices} or 0 for a line, lines]; drawIt: the words for a box to draw in.
    var card = function (ctx, x, y, w, h, title, who, rows, drawIt, note) {
      var look = who.look, m = 20, dw = drawIt ? 168 : 0, lw = w - 2 * m - (dw ? dw + 22 : 0), yy = y + 66;
      cut(ctx, x, y, w, h); strip(ctx, x + m, y + 12, w - 2 * m, who.world);
      T(ctx, title, x + m, y + 46, { f: 'D', s: 20, c: look.ink, max: w - 2 * m });
      rows.forEach(function (r, i) {
        disc(ctx, x + m + 8, yy + 1, 8.5, look.deep); T(ctx, i + 1, x + m + 8, yy + 4.6, { f: 'N', s: 10.5, c: '#fff', a: 'c' });
        yy = para(ctx, r[0], x + m + 24, yy + 5, lw - 24, { s: 13, lead: 17 }) + 4;
        if (r[1]) {
          var keys = Object.keys(r[1]), cols = r[3] || 2, cw = (lw - 24) / cols;
          keys.forEach(function (k, q) { ring(ctx, x + m + 31 + (q % cols) * cw, yy + 2 + Math.floor(q / cols) * 20, r[1][k]); });
          yy += Math.ceil(keys.length / cols) * 20 + 12;
        } else { for (var q = 0; q < (r[2] || 1); q++) { rule(ctx, x + m + 24, yy + 15 + q * 25, x + m + lw, yy + 15 + q * 25, '#8d93a1', .8); } yy += (r[2] || 1) * 25 + 8; }
      });
      if (dw) { var bx2 = x + w - m - dw, by = y + 62, bh = h - 62 - m - 2; box(ctx, bx2, by, dw, bh, 8, '#fff', look.deep, 1.4); para(ctx, drawIt, bx2 + 10, by + 17, dw - 20, { f: 'I', s: 10.6, lead: 13.6, c: GRAY, a: 'c' }); }
      if (note) T(ctx, note, x + m, y + h - 11, { f: 'N', s: 9, c: GRAY, max: w - 2 * m - dw });
      return yy;
    };
    // The city from above with its letters and numbers. o: {flag: [k, ...], mark(ctx, k, cx, cy, cell), bare: no buildings}
    var map = function (ctx, x, y, size, tn, A, o) {
      o = o || {};
      var n = tn.n, pad = 15, S = size - pad, pl = A.plan, off = pl.off / pl.canvas.width * S, cell = pl.cell / pl.canvas.width * S, x0 = x + pad, y0 = y + pad, k;
      ctx.drawImage(pl.canvas, x0, y0, S, S);
      for (k = 1; k < n; k++) { rule(ctx, x0 + off + k * cell, y0, x0 + off + k * cell, y0 + S, '#e6eadb', .5); rule(ctx, x0, y0 + off + k * cell, x0 + S, y0 + off + k * cell, '#e6eadb', .5); }
      ctx.strokeStyle = tn.c.look.ink; ctx.lineWidth = 1.2; ctx.strokeRect(x0, y0, S, S);
      if (!o.bare) tn.st.cells.forEach(function (e, k) { if (e.b) pic(ctx, A.im(e.b), x0 + off + (k % n) * cell + cell * .07, y0 + off + Math.floor(k / n) * cell + cell * .06, cell * .86, cell * .87, false, true); });
      for (k = 0; k < n; k++) { T(ctx, LET.charAt(k), x0 + off + (k + .5) * cell, y + 11, { f: 'N', s: 10, c: tn.c.look.ink, a: 'c' }); T(ctx, k + 1, x + 9, y0 + off + (k + .5) * cell + 3.6, { f: 'N', s: 10, c: tn.c.look.ink, a: 'r' }); }
      var mid = function (k) { return [x0 + off + (k % n + .5) * cell, y0 + off + (Math.floor(k / n) + .5) * cell]; };
      if (o.mark) tn.st.cells.forEach(function (e, k) { var p = mid(k); o.mark(ctx, k, p[0], p[1], cell, e); });
      (o.flag || []).forEach(function (k) { var p = mid(k), f = Math.max(14, Math.min(26, cell * .7)), fx = p[0] + cell * .22, fy = p[1] - cell * .02; rule(ctx, fx, fy, fx, fy - f, INK, 1.8); t.shape(ctx, [[fx, fy - f], [fx + f * .72, fy - f * .76], [fx, fy - f * .5]], '#c62f2f', '#fff', .8); });
      return { x: x0 + off, y: y0 + off, cell: cell, mid: mid };
    };
    var stamp = function (ctx, x, y, w, h, img, look, top, low) {
      ctx.fillStyle = look.deep; ctx.fillRect(x, y, w, h);
      var i, a = Math.round(w / 6.4), b = Math.round(h / 6.4);
      for (i = 0; i <= a; i++) { disc(ctx, x + i * w / a, y, 2, '#fff'); disc(ctx, x + i * w / a, y + h, 2, '#fff'); }
      for (i = 0; i <= b; i++) { disc(ctx, x, y + i * h / b, 2, '#fff'); disc(ctx, x + w, y + i * h / b, 2, '#fff'); }
      ctx.fillStyle = look.soft; ctx.fillRect(x + 6, y + 6, w - 12, h - 12);
      T(ctx, top, x + w / 2, y + 16, { f: 'N', s: 6.6, c: look.ink, a: 'c', max: w - 16, up: 1, t: .06 });
      pic(ctx, img, x + 9, y + 20, w - 18, h - 42); T(ctx, low, x + w / 2, y + h - 10, { f: 'D', s: 11, c: look.deep, a: 'c', max: w - 16 });
    };
    // One sheet that becomes an envelope for the letter folded twice.
    var envelope = function (ctx, W, H, L, A, bx) {
      var w = 438, h = 322, x = (W - w) / 2, y0 = 18, flap = 92, y = y0 + flap, tab = 46, c = L.town.c, look = L.who.look, gray = '#9aa1ad', who = bx.child || 'The builder';
      // The cutting line, then the folds.
      t.shape(ctx, [[x + 34, y0], [x + w - 34, y0], [x + w, y], [x + w + tab, y + 16], [x + w + tab, y + h - 16], [x + w, y + h], [x + w, y + 2 * h], [x, y + 2 * h], [x, y + h], [x - tab, y + h - 16], [x - tab, y + 16], [x, y]], '#fffdf7', gray, .9);
      [[x, y, x + w, y], [x, y + h, x + w, y + h], [x, y, x, y + h], [x + w, y, x + w, y + h]].forEach(function (q) { rule(ctx, q[0], q[1], q[2], q[3], gray, .8, [4, 3]); });
      // The front.
      strip(ctx, x + 18, y + h - 28, w - 36, L.who.world);
      stamp(ctx, x + w - 92, y + 20, 72, 88, A.im(L.stamp || L.town.c.top.code), c.look, L.town.called, 'No. ' + L.n);
      var px = x + w - 132, py = y + 64, ink = '#4b5563';
      disc(ctx, px, py, 31, null, ink, 1.3); disc(ctx, px, py, 20, null, ink, .8); t.round(ctx, L.town.called.toUpperCase(), px, py, 23.2, { f: 'N', s: 7, c: ink, t: .08, arc: 2.9 }); T(ctx, 'Letter', px, py - 1, { f: 'N', s: 6.4, c: ink, a: 'c' }); T(ctx, L.n, px, py + 11, { f: 'D', s: 12, c: ink, a: 'c' });
      [-13, -4, 5, 14].forEach(function (d) { ctx.strokeStyle = ink; ctx.lineWidth = 1; ctx.beginPath(); ctx.moveTo(px - 33, py + d); ctx.bezierCurveTo(px - 46, py + d - 7, px - 52, py + d + 7, px - 64, py + d); ctx.bezierCurveTo(px - 76, py + d - 7, px - 82, py + d + 7, px - 94, py + d); ctx.stroke(); });
      T(ctx, 'To', x + 40, y + 154, { f: 'I', s: 13, c: GRAY }); T(ctx, who, x + 40, y + 194, { f: 'H', s: 38, c: look.ink, max: w - 80 });
      T(ctx, 'Builder of ' + (L.town.called === 'My City' ? 'the city' : L.town.called), x + 40, y + 220, { s: 16, max: w - 80 }); T(ctx, ON[L.n], x + 40, y + 250, { f: 'I', s: 13, c: look.accent, max: w - 80 });
      foot(ctx, W, H, 'Cut along the solid line. Fold in the side flaps and glue them. Fold the back up, put the letter in, and close it.');
      // The back and the flap stand on their heads here, and the right way up once they are folded.
      ctx.save(); ctx.translate(x + w, y + 2 * h); ctx.rotate(Math.PI);
      T(ctx, 'From', w / 2, 128, { f: 'I', s: 12.5, c: GRAY, a: 'c' }); T(ctx, L.from || L.who.name, w / 2, 160, { f: 'H', s: 27, c: look.deep, a: 'c', max: w - 60 });
      T(ctx, (L.home ? 'Square ' + L.home.sq + ', ' : '') + L.town.called, w / 2, 182, { s: 13.5, a: 'c', max: w - 60 });
      if (L.home) pic(ctx, A.im(L.home.code), w / 2 - 46, 196, 92, 84);
      ctx.restore();
      ctx.save(); ctx.translate(x + w, y); ctx.rotate(Math.PI); T(ctx, 'City Mail', w / 2, 46, { f: 'D', s: 21, c: look.deep, a: 'c' }); strip(ctx, 60, 60, w - 120, L.who.world); ctx.restore();
      [[x - tab / 2, 1], [x + w + tab / 2, -1]].forEach(function (q) { ctx.save(); ctx.translate(q[0], y + h / 2); ctx.rotate(-q[1] * Math.PI / 2); T(ctx, 'glue here', 0, 3, { f: 'N', s: 8, c: gray, a: 'c' }); ctx.restore(); });
    };
    var foot = function (ctx, W, H, text) { T(ctx, text, W / 2, H - 14, { f: 'N', s: 9, c: GRAY, a: 'c', max: W - 60 }); };

    // The second sheet of letter 1: the card, and the map to find the house on.
    var card1 = function (ctx, W, H, L, A, bx, o) {
      var m = 34, w = W - 2 * m, h = 346, y = m + h + 24, size = H - y - 40, tx = m + size + 22, tw = W - m - tx, rows = ASK1(L.town).map(function (r) { return [r[1], r[2], 1]; });
      card(ctx, m, m, w, h, 'My answers for ' + L.who.name, L.who, rows, 'This is me. I drew it myself, so that you know me when you see me.', o.free ? '' : 'Grown-ups: type these on your City Mail page.');
      map(ctx, m, y, size, L.town, A, { flag: [L.home.k] });
      T(ctx, 'Find our house', tx, y + 32, { f: 'D', s: 21, c: L.who.look.ink, max: tw });
      var yy = para(ctx, 'It is on square ' + L.home.sq + '. Go to the letter ' + L.home.sq.charAt(0) + ' at the top, then down to the number ' + L.home.sq.slice(1) + '. I put up a flag for you.', tx, y + 56, tw, { s: 12.6, lead: 17.4 });
      yy = para(ctx, 'Keep this map. Other people in the city will write to you, too, and you will need it.', tx, yy + 8, tw, { s: 12.6, lead: 17.4 });
      pic(ctx, A.im(L.home.code), tx + 6, yy + 2, tw - 12, Math.max(0, Math.min(120, y + size - yy - 10)));
      if (o.free) foot(ctx, W, H, 'Grown-ups: letter 2 answers this card. See atlasofcities.org/city-mail/');
    };

    // ---------- Everything of one letter, ready to draw ----------
    var more = {};      // the other letters: {n: {compose(box) → L, sheets: [[id, name, draw(ctx, W, H, L, A, box, o)], ...]}}
    more[1] = { compose: first, sheets: [['card', 'Answer card and map', card1]] };
    var kept = {};
    var open = function (bx, n, o) {
      o = o || {};
      var L, W = o.paper === 'A4' ? 595 : 612, H = o.paper === 'A4' ? 842 : 792, tn, im = {}, A, key;
      try { L = more[n].compose(bx); } catch (e) { return Promise.reject(e); }
      L.n = n; tn = L.town; key = art.encode(tn.st, '');
      var made = [['letter', 'The letter', more[n].page || letter]].concat(more[n].sheets, [['envelope', 'The envelope', envelope]]);
      var out = function () { return { letter: L, town: tn, A: A, parts: made.filter(function (p) { return !o.parts || o.parts.indexOf(p[0]) >= 0; }).map(function (p) { return { id: p[0], name: p[1], pages: [{ w: W, h: H, draw: function (ctx) { p[2](ctx, W, H, L, A, bx, o); } }] }; }) }; };
      var faces = Object.keys(bx.cast).map(function (k) { return bx.cast[k]; });
      if (!o.print && kept.key === key && faces.every(function (f) { return kept.A.face(f); })) { A = kept.A; return Promise.resolve(out()); }
      A = { im: function (k) { return im[k]; }, face: function (k) { return im[k]; }, sky: { egypt: '#fbe7c0', roman: '#d8e8f2', medieval: '#d9eaf0', modern: '#d3e7f7', green: '#d6eee3', future: '#f6cfb8', heaven: '#dfe9fb' }[tn.c.world] };
      var size = function (src) { return o.print ? art.grand(src) : src.replace('-240.webp', '-480.webp').replace(/((?:people|worker)-\d)-256/, '$1-512'); };
      var codes = tn.c.all.map(function (q) { return q.code; }).concat(faces).filter(function (k, i, a) { return a.indexOf(k) === i; });
      return Promise.all([kit.ready(), art.paint(tn.st, o.print ? Math.round(2400 * o.print) : 1500, o.print ? 2 : 1, false, true), art.plan(tn.st, o.print ? Math.round(1500 * o.print) : 900, o.print ? 2 : 1)].concat(codes.map(function (q) {
        var src = P[q].src;
        return art.loadImg(size(src)).then(function (i) { return i || art.loadImg(src); }).then(function (i) { im[q] = i; });
      }))).then(function (got) { A.day = got[1]; A.plan = got[2]; A.plan.canvas.solid = true; if (!o.print) kept = { key: key, A: A }; return out(); });
    };

    return { town: town, cast: cast, person: person, homeOf: homeOf, steps: steps, back: back, yours: yours, ask1: ASK1, open: open, letters: more, kit: kit, hash: hash, SOUNDS: SOUNDS,
      pens: { strip: strip, flow: flow, photo: photo, letter: letter, card: card, map: map, stamp: stamp, envelope: envelope, cut: cut, ring: ring, foot: foot, GRAY: GRAY, PALE: PALE } };
  };
  window.CityMail.PEOPLE = PEOPLE;
  // The cities in this browser, the last one changed first (City Builder keeps them), and what a city link calls its city.
  window.CityMail.mine = function () {
    var get = function (k) { try { return JSON.parse(localStorage.getItem(k)); } catch (e) { return null; } }, full = function (x) { return typeof x === 'string' && /[;.+][grkmefh][a-z]/.test(x); };
    var list = get('atlas.cities'), one = get('atlas.city');
    list = (Array.isArray(list) ? list : []).map(function (x) { return x && x.code; }).filter(full);
    return list.length || !full(one) ? list : [one];
  };
  window.CityMail.calledIn = function (code) { var m = /&name=([^&]*)/.exec(code); try { return m ? decodeURIComponent(m[1]) : ''; } catch (e) { return ''; } };
})();
