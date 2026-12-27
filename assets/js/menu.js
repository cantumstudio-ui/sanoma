// Menu cards: swiping is native scrolling; this adds the tabs, the arrows and the current card.
(() => {
    const track = document.querySelector('.card-menu');
    const bar = document.querySelector('.deck-bar');
    if (!track || !bar) return;
    const sheets = [...track.children];
    const tabs = [...bar.querySelectorAll('[data-to]')];
    const steps = [...bar.querySelectorAll('[data-step]')];
    let at = -1;

    const middle = (el) => { const r = el.getBoundingClientRect(); return r.left + r.width / 2; };
    const mark = () => {
        const centre = middle(track);
        const next = sheets.reduce((best, s, n) => Math.abs(middle(s) - centre) < Math.abs(middle(sheets[best]) - centre) ? n : best, 0);
        if (next === at) return;
        at = next;
        sheets.forEach((s, n) => s.classList.toggle('on', n === at));
        tabs.forEach((t, n) => t.setAttribute('aria-current', n === at ? 'true' : 'false'));
        steps.forEach((b) => { b.disabled = !sheets[at + Number(b.dataset.step)]; });
    };
    const go = (n) => {
        if (!sheets[n]) return;
        const smooth = !matchMedia('(prefers-reduced-motion: reduce)').matches;
        // A card read further down starts the next one from its top.
        if (bar.parentElement.getBoundingClientRect().top < 0) bar.parentElement.scrollIntoView();
        track.scrollBy({ left: middle(sheets[n]) - middle(track), behavior: smooth ? 'smooth' : 'auto' });
    };

    tabs.forEach((t) => t.addEventListener('click', () => go(Number(t.dataset.to))));
    steps.forEach((b) => b.addEventListener('click', () => go(at + Number(b.dataset.step))));
    sheets.forEach((s, n) => s.addEventListener('click', () => { if (n !== at) go(n); }));
    track.addEventListener('keydown', (ev) => {
        const step = { ArrowLeft: -1, ArrowRight: 1 }[ev.key];
        if (!step) return;
        ev.preventDefault();
        go(at + step);
    });
    track.addEventListener('scroll', mark, { passive: true });
    bar.hidden = false;
    track.classList.add('live');
    mark();
})();
