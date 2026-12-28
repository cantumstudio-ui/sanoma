(() => {
    const box = document.querySelector('.slides');
    const slides = box?.querySelectorAll('.slide');
    if (!slides || slides.length < 2) return;
    let at = 0, timer = null;
    // dir 1: the next photo comes in from the right; -1: from the left.
    const show = (n, dir = 1) => {
        const old = slides[at];
        at = (n + slides.length) % slides.length;
        old.classList.remove('on');
        slides[at].classList.add('on');
        if (old === slides[at] || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const timing = { duration: 800, easing: 'cubic-bezier(.65, 0, .35, 1)' };
        const shown = { opacity: 1, visibility: 'visible' };
        old.animate([{ ...shown, transform: 'none' }, { ...shown, transform: `translateX(${-100 * dir}%)` }], timing);
        slides[at].animate([{ transform: `translateX(${100 * dir}%)` }, { transform: 'none' }], timing);
    };
    const run = (on) => {
        clearInterval(timer);
        timer = on ? setInterval(() => show(at + 1), box.dataset.seconds * 1000) : null;
    };
    // Swipe on phones. On the home page it listens everywhere because the logo and text lie over the photos.
    const area = box.closest('.cover-screen') ? document : box;
    let from = null;
    area.addEventListener('touchstart', (ev) => { from = ev.touches[0]; }, { passive: true });
    area.addEventListener('touchend', (ev) => {
        if (!from) return;
        const dx = ev.changedTouches[0].clientX - from.clientX;
        const dy = ev.changedTouches[0].clientY - from.clientY;
        from = null;
        if (Math.abs(dx) < 50 || Math.abs(dx) < Math.abs(dy)) return;
        const dir = dx < 0 ? 1 : -1;
        show(at + dir, dir);
        // Keep playing, with a full turn for the photo just swiped to.
        if (timer) run(true);
    }, { passive: true });
    run(!matchMedia('(prefers-reduced-motion: reduce)').matches);
})();
