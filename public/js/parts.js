// Numbers on a picture, their names in a list beside it, and a quiz: find the part (the covered wagon, build/wagon.php).
// [data-quiz] holds .pq-num[data-part] in the picture, .pq-list li[data-find] in the same order, and .pq-bar with .pq-say and a button.
(() => {
  for (const box of document.querySelectorAll('[data-quiz]')) {
    const nums = [...box.querySelectorAll('.pq-num')], items = [...box.querySelectorAll('.pq-list li')];
    const bar = box.querySelector('.pq-bar'), say = box.querySelector('.pq-say'), btn = bar && bar.querySelector('button');
    if (!btn || !nums.length || nums.length !== items.length) continue;
    const hello = say.textContent, name = i => items[i].dataset.find;
    let left = null, last = -1, missed = false, first = 0;   // left: what is still to find, in a mixed order; null: no quiz

    const tell = (...bits) => say.replaceChildren(...bits.map(b => {
      if (typeof b === 'string') return b;
      const el = document.createElement('b');
      el.textContent = b[0];
      return el;
    }));
    const label = () => nums.forEach((n, i) => n.setAttribute('aria-label', `Number ${i + 1}` + (left && !items[i].classList.contains('got') ? '' : ', ' + items[i].querySelector('b').textContent)));
    const clear = () => [...nums, ...items].forEach(el => el.classList.remove('got', 'lit', 'no'));
    const light = i => { [...nums, ...items].forEach(el => el.classList.remove('lit')); if (i >= 0) { nums[i].classList.add('lit'); items[i].classList.add('lit'); } };

    function start() {
      clear();
      left = nums.map((_, i) => i);
      for (let i = left.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [left[i], left[j]] = [left[j], left[i]]; }
      if (left[0] === last) left.push(left.shift());
      last = left[0]; missed = false; first = 0;
      box.classList.add('asking');
      btn.textContent = 'Stop';
      tell('Find ', [name(left[0])], '.');
      label();
    }
    function stop(text) {
      left = null;
      box.classList.remove('asking');
      if (text) { btn.textContent = 'Once more'; tell([text]); } else { btn.textContent = 'Quiz me'; clear(); tell(hello); }
      label();
    }
    function pick(i) {
      if (!left) {
        light(i);
        tell([items[i].querySelector('b').textContent], ' ' + items[i].querySelector('span').textContent);
        return;
      }
      if (items[i].classList.contains('got')) return tell('You have that one. Find ', [name(left[0])], '.');
      if (i !== left[0]) {
        missed = true;
        nums[i].classList.remove('no');
        nums[i].getBoundingClientRect();   // so that it shakes again
        nums[i].classList.add('no');
        return tell(('many' in items[i].dataset ? 'Those are ' : 'That is ') + name(i) + '. Find ', [name(left[0])], '.');
      }
      nums[i].classList.add('got'); items[i].classList.add('got');
      if (!missed) first++;
      missed = false;
      left.shift();
      if (!left.length) return stop(first === nums.length ? `All ${first} on the first try!` : `You found all ${nums.length}, ${first} on the first try.`);
      tell('Yes! Now find ', [name(left[0])], '.');
      label();
    }

    nums.forEach((n, i) => {
      n.setAttribute('role', 'button');
      n.setAttribute('tabindex', '0');
      n.addEventListener('click', () => pick(i));
      n.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(i); } });
      for (const el of [n, items[i]]) {
        el.addEventListener('pointerenter', e => { if (!left && e.pointerType === 'mouse') light(i); });
        el.addEventListener('pointerleave', e => { if (!left && e.pointerType === 'mouse') light(-1); });
      }
    });
    btn.addEventListener('click', () => left ? stop('') : start());
    label();
    bar.hidden = false;
  }
})();
