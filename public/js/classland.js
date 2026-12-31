// Where the cities of a class stand on one map, and the land around them. Used by the class map (classmap.js) and the Class
// Atlas Kit (classatlas.js).
// ClassLand(trees, loadImg). trees: the addresses of two tree pictures; loadImg: how to load one (citypaint.js).
//   plan(n, W, H, least, most, only)  where n cities stand on W x H; only: so many side by side in the first row, no other number
//   paint(ctx, plan, dark, used)      draws the land of a plan → a promise, for when the trees stand, too
window.ClassLand = function (trees, loadImg) {
  'use strict';
  // ---------- Where the cities stand ----------
  // The plots lie like the squares of a city: diamonds, twice as wide as high, in rows of k and k - 1 side by side. P is half
  // the width of a plot. Above the first row is room for tall buildings (HEAD), below the last one for its signs (FOOT).
  var HEAD = .4, FOOT = .24;
  var tall = function (rows) { return HEAD + (rows + 1) / 2 + FOOT; };
  // n cities on W x H pixels: as big as they go, but P never under least (then the map gets longer) or over most.
  // The answer: k, rows, P, ox and oy (where the first plot starts), W, H, and at: a place for each city, [half plots from the
  // left, row]. The middle of a plot is at ox + at[0] * P, oy + (.5 + at[1] / 2) * P.
  var plan = function (n, W, H, least, most, only) {
    var best = null, k, r, left, rows, room, P, good;
    n = Math.max(n, 1);
    for (k = only || 1; k <= (only || 16); k++) {
      for (rows = 0, left = n; left > 0; rows++) left -= k - rows % 2;
      if (k > 1 && rows === 1 && left < 0 && !only) break;      // one row that is not full: fewer side by side are better
      room = H / tall(rows);
      P = Math.min(W / (2 * k), Math.max(room, least), most);
      good = P * (.7 + .3 * 2 * k * P / W);      // big cities, and a full map
      if (!best || good > best.good) best = { k: k, rows: rows, P: room < least ? Math.min(W / (2 * k), most) : P, good: good };
    }
    best.ox = (W - 2 * best.k * best.P) / 2;
    best.oy = HEAD * best.P;
    best.W = W;
    best.H = tall(best.rows) * best.P;
    best.at = [];      // [half plots from the left, row]; a last row that is not full stands in the middle
    for (r = 0, left = n; left > 0; r++) {
      var len = best.k - r % 2, from = left < len ? Math.floor((len - left) / 2) : 0;
      for (var c = from; c < len && left > 0; c++, left--) best.at.push([2 * c + 1 + r % 2, r]);
    }
    return best;
  };

  // ---------- The land: roads between the plots, and fields, woods and lakes where no city stands ----------
  var LAND = {
    day: { grass: '#c4dba0', edge: '#eadfc2', road: '#b3a78f', line: '#f7f1df', wood: '#a9ca82', fields: ['#e3d489', '#cfdc8f', '#d9c491'], rows: 'rgba(120,96,30,.2)', water: '#8ecbe2', shore: '#efe4c3', wave: 'rgba(255,255,255,.75)' },
    night: { grass: '#24374d', edge: '#4a5470', road: '#39435f', line: '#626d8c', wood: '#1d3145', fields: ['#3a445b', '#2e4056', '#373d55'], rows: 'rgba(0,0,0,.2)', water: '#1b3a63', shore: '#46506c', wave: 'rgba(190,215,255,.3)' }
  };
  // A tree in the dark
  var dim = function (img) {
    var cv = document.createElement('canvas'), ctx = cv.getContext('2d');
    cv.width = img.naturalWidth; cv.height = img.naturalHeight;
    ctx.drawImage(img, 0, 0);
    ctx.globalCompositeOperation = 'source-atop';
    ctx.fillStyle = 'rgba(14,26,62,.62)';
    ctx.fillRect(0, 0, cv.width, cv.height);
    return cv;
  };
  // Draws the land of a plan, one unit of ctx for one pixel of the plan. used: how many of its plots have a city.
  var paint = function (ctx, p, dark, used) {
    var L = LAND[dark ? 'night' : 'day'], P = p.P, W = p.W, H = p.H, taken = {}, wood = [], x, y, r, m, j;      // wood: [x, y, which picture, how wide]
    ctx.fillStyle = L.grass;
    ctx.fillRect(0, 0, W, H);
    p.at.slice(0, used).forEach(function (a) { taken[a[0] + ',' + a[1]] = true; });
    // The roads: the lines through the corners of the plots, in both ways of the map
    ctx.beginPath();
    for (m = -Math.ceil((p.oy + W) / P) - 2; m * P < H + W; m++) {
      y = p.oy + P / 2 + m * P;
      ctx.moveTo(0, y + p.ox / 2); ctx.lineTo(W, y + p.ox / 2 - W / 2);
      ctx.moveTo(0, y - p.ox / 2); ctx.lineTo(W, y - p.ox / 2 + W / 2);
    }
    [[L.edge, .14], [L.road, .094], [L.line, .01, [P * .06, P * .0518]]].forEach(function (s) { ctx.strokeStyle = s[0]; ctx.lineWidth = s[1] * P; ctx.setLineDash(s[2] || []); ctx.stroke(); });
    ctx.setLineDash([]);
    if (dark) for (j = -1; (y = p.oy + j * P / 2) < H + P; j++) for (m = -2 * Math.ceil(p.ox / P / 2) - (j & 1 ? 0 : 1); (x = p.ox + m * P) < W + P; m += 2) {      // street lights where roads cross
      var g = ctx.createRadialGradient(0, 0, 0, 0, 0, P * .34);
      g.addColorStop(0, 'rgba(255,214,140,.55)'); g.addColorStop(1, 'rgba(255,214,140,0)');
      ctx.save(); ctx.translate(x, y); ctx.scale(1, .5); ctx.fillStyle = g; ctx.beginPath(); ctx.arc(0, 0, P * .34, 0, 7); ctx.fill(); ctx.restore();
    }
    // The free plots. at(a, b): a point of the plot, from -1 to 1 along its two ways
    var at = function (a, b) { return [x + (a - b) * P * .44, y + (a + b) * P * .22]; };
    var plot = function (color) {
      ctx.beginPath();
      [[-1, -1], [1, -1], [1, 1], [-1, 1]].forEach(function (c) { var q = at(c[0], c[1]); ctx.lineTo(q[0], q[1]); });
      ctx.closePath();
      ctx.fillStyle = color;
      ctx.fill();
    };
    for (r = -2; (y = p.oy + P / 2 + r * P / 2) - P / 2 < H; r++) for (m = -2 * Math.ceil(p.ox / P / 2) - 2 + (r & 1 ? 0 : 1); (x = p.ox + m * P) < W + P; m += 2) {
      if (x < -P || taken[m + ',' + r]) continue;
      var h = Math.abs(((m + 40) * 73856093 ^ (r + 9) * 19349663) % 997), kind = h % 10;
      if (kind < 2) {
        ctx.fillStyle = L.water; ctx.strokeStyle = L.shore; ctx.lineWidth = P * .035;
        ctx.beginPath(); ctx.ellipse(x, y, P * .6, P * .27, 0, 0, 7); ctx.fill(); ctx.stroke();
        ctx.strokeStyle = L.wave; ctx.lineWidth = P * .014;
        [[-.32, -.08], [.06, .02], [-.16, .12]].forEach(function (w) {
          var wx = x + w[0] * P, wy = y + w[1] * P;
          ctx.beginPath(); ctx.moveTo(wx, wy); ctx.quadraticCurveTo(wx + .06 * P, wy - .035 * P, wx + .12 * P, wy); ctx.quadraticCurveTo(wx + .18 * P, wy + .035 * P, wx + .24 * P, wy); ctx.stroke();
        });
        wood.push([x - P * .68, y + P * .02, 0, .24], [x - P * .55, y - P * .14, 1, .2], [x + P * .7, y + P * .04, 1, .23]);
      } else if (kind < 5) {
        plot(L.fields[h % 3]);
        ctx.save(); ctx.clip(); ctx.beginPath();
        for (j = -.9; j < 1; j += .2) { var q = h & 4 ? at(j, -1) : at(-1, j), z = h & 4 ? at(j, 1) : at(1, j); ctx.moveTo(q[0], q[1]); ctx.lineTo(z[0], z[1]); }
        ctx.strokeStyle = L.rows; ctx.lineWidth = P * .035; ctx.stroke(); ctx.restore();
        if (h & 8) wood.push(at(-.7, .88).concat(1, .22), at(-.35, .92).concat(0, .19));
      } else {
        plot(L.wood);
        for (j = 0; j < (kind < 8 ? 13 : 7); j++) {      // spread out evenly, but not in rows
          var a = (h * .137 + j * .7549) % 1 * 1.76 - .88, b = (h * .211 + j * .5698) % 1 * 1.76 - .88;
          if (a + b > -1.1) wood.push(at(a, b).concat((j + h) % 3 ? 0 : 1, .19 + (h + j * 5) % 7 * .013));
        }
      }
    }
    return Promise.all(trees.map(function (t) { return loadImg(t); })).then(function (im) {
      if (dark) im = im.map(function (i) { return i && dim(i); });
      wood.sort(function (a, b) { return a[1] - b[1]; }).forEach(function (t) {
        var img = im[t[2]], w = P * t[3], h = img ? w * (img.naturalHeight || img.height) / (img.naturalWidth || img.width) : 0;
        // A tree stands whole on the map or not at all.
        if (img && t[0] - w / 2 > 2 && t[0] + w / 2 < W - 2 && t[1] - h > 2 && t[1] + h * .08 < H - 2) ctx.drawImage(img, t[0] - w / 2, t[1] - h * .92, w, h);
      });
    });
  };
  return { HEAD: HEAD, FOOT: FOOT, tall: tall, plan: plan, paint: paint };
};
