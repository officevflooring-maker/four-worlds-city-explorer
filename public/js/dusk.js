// Day and night, for every moon button: on the home page (life.js), on the world maps (night.js) and in the City Builder
// (builder.js). They share one setting, atlas.night. Dusk(stage, press): stage is the part of the page that gets dark, and
// press says which things on it can be pressed.
window.Dusk = function (stage, press) {
  'use strict';
  var KEY = 'atlas.night', page = document.documentElement, header = document.querySelector('.site-header');
  var calm = matchMedia('(prefers-reduced-motion: reduce)'), fading = null, missed = null;
  // While the day fades, the stage is only a picture that nobody can press. So a press ends the fade, and a click that fell
  // through it goes to the button that lies there. (When a finger lifts, the browser looks again by itself.)
  document.addEventListener('pointerdown', function () { missed = fading; if (fading) fading.skipTransition(); }, true);
  document.addEventListener('click', function (e) {
    var fade = missed;
    missed = null;
    if (fade && e.target.contains(stage)) fade.finished.then(function () {
      var at = document.elementFromPoint(e.clientX, e.clientY), b = at && at.closest(header && header.contains(at) ? 'a, button' : press);
      if (b && (stage.contains(b) || header && header.contains(b))) b.click();
    });
  }, true);
  return {
    kept: function () { try { return JSON.parse(localStorage.getItem(KEY)) === true; } catch (e) { return false; } },
    keep: function (on) { try { localStorage.setItem(KEY, JSON.stringify(on)); } catch (e) {} },
    // Day fades into night, or night into day. change() makes the difference on the page; now: at once, without a fade.
    fade: function (change, now) {
      if (fading || now || calm.matches || !document.startViewTransition) {
        if (fading) fading.skipTransition();
        change();
        return;
      }
      page.classList.add('dusk');
      // Only the stage fades. If the page is scrolled, the header stays on top of it.
      page.classList.toggle('dusk-under', !!header && stage.getBoundingClientRect().top < header.getBoundingClientRect().bottom - 1);
      fading = document.startViewTransition(change);
      fading.ready.catch(function () {});
      fading.finished.then(function () { fading = null; page.classList.remove('dusk', 'dusk-under'); });
    }
  };
};
