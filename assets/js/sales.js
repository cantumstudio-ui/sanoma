// Small SVG/HTML charts for the sales report. One series per chart, so one colour and no legend.
(() => {
    const data = JSON.parse(document.getElementById('report').textContent);
    const full = (n) => 'Rp ' + n.toLocaleString('id-ID');
    const short = (n) => {
        const one = (v) => String(Math.round(v * 10) / 10).replace('.', ',');
        if (n >= 1e6) return one(n / 1e6) + ' jt';
        return n >= 1e3 ? one(n / 1e3) + ' rb' : String(n);
    };

    const tip = document.createElement('div');
    tip.className = 'tip';
    tip.hidden = true;
    document.body.append(tip);
    const hover = (el, value, name) => {
        const show = () => {
            const strong = document.createElement('strong');
            const span = document.createElement('span');
            strong.textContent = value;
            span.textContent = name;
            tip.replaceChildren(strong, span);
            tip.hidden = false;
            const r = el.getBoundingClientRect();
            const x = Math.min(Math.max(8, r.left + r.width / 2 - tip.offsetWidth / 2), document.documentElement.clientWidth - tip.offsetWidth - 8);
            const top = r.top - tip.offsetHeight - 8;
            tip.style.left = x + 'px';
            tip.style.top = (top < 8 ? r.bottom + 8 : top) + 'px';
        };
        el.addEventListener('pointerenter', show);
        el.addEventListener('focus', show);
        el.addEventListener('pointerleave', () => { tip.hidden = true; });
        el.addEventListener('blur', () => { tip.hidden = true; });
    };
    addEventListener('scroll', () => { tip.hidden = true; }, { passive: true });

    const svg = (tag, attrs, parent) => {
        const node = document.createElementNS('http://www.w3.org/2000/svg', tag);
        for (const [k, v] of Object.entries(attrs)) node.setAttribute(k, v);
        parent?.append(node);
        return node;
    };
    const empty = (box) => {
        const p = document.createElement('p');
        p.className = 'none';
        p.textContent = 'Nothing recorded in this period.';
        box.replaceChildren(p);
    };
    // Round axis steps: 1, 2, 2.5 or 5 times a power of ten.
    const step = (max) => {
        const raw = max / 4, p = 10 ** Math.floor(Math.log10(raw));
        return Math.max(1, [1, 2, 2.5, 5, 10].find((m) => m * p >= raw) * p);
    };

    const columns = (box, rows) => {
        const max = Math.max(...rows.map((r) => r.money));
        if (!max) return empty(box);
        const W = Math.max(box.clientWidth, 240), H = 240, left = 48, top = 18, bottom = 24;
        const gap = step(max), ceil = Math.ceil(max / gap) * gap;
        const y = (v) => H - bottom - (v / ceil) * (H - bottom - top);
        const root = svg('svg', { viewBox: `0 0 ${W} ${H}`, width: W, height: H, role: 'group' });
        for (let v = 0; v <= ceil + gap / 2; v += gap) {
            svg('line', { x1: left, x2: W, y1: y(v), y2: y(v), class: v ? 'grid' : 'axis' }, root);
            svg('text', { x: left - 8, y: y(v) + 4, 'text-anchor': 'end' }, root).textContent = short(v);
        }
        const slot = (W - left) / rows.length, width = Math.max(2, Math.min(24, slot - 2));
        const every = Math.ceil(46 / slot), peak = rows.findIndex((r) => r.money === max);
        rows.forEach((r, i) => {
            const x = left + slot * i + (slot - width) / 2, v = r.money;
            const link = svg(r.href ? 'a' : 'g', r.href ? { href: r.href } : { tabindex: 0 }, root);
            link.setAttribute('aria-label', `${r.full}: ${full(v)}`);
            svg('rect', { x: left + slot * i, y: top, width: slot, height: H - bottom - top, class: 'hit' }, link);
            if (v) {
                const h = Math.max(2, H - bottom - y(v)), k = Math.min(4, width / 2, h);
                svg('path', { class: 'bar', d: `M${x} ${H - bottom}v${k - h}q0 ${-k} ${k} ${-k}h${width - 2 * k}q${k} 0 ${k} ${k}v${h - k}z` }, link);
            }
            // Only the highest column carries its number; the rest are in the tooltip and table.
            if (i === peak) svg('text', { x: Math.min(x + width / 2, W - 24), y: y(v) - 6, 'text-anchor': 'middle', class: 'peak' }, root).textContent = short(v);
            if (i % every === 0) svg('text', { x: x + width / 2, y: H - 6, 'text-anchor': 'middle' }, root).textContent = r.label;
            hover(link, full(v), r.full);
        });
        box.replaceChildren(root);
    };

    const bars = (box, rows) => {
        if (!rows.length) return empty(box);
        const max = Math.max(...rows.map((r) => r.money));
        const total = rows.reduce((sum, r) => sum + r.money, 0);
        box.replaceChildren(...[...rows].sort((a, b) => b.money - a.money).map((r) => {
            const row = document.createElement('div');
            row.className = 'hbar';
            row.tabIndex = 0;
            const name = document.createElement('span');
            name.textContent = r.label;
            const value = document.createElement('b');
            value.textContent = short(r.money);
            const track = document.createElement('i');
            const fill = document.createElement('i');
            fill.style.width = (r.money / max) * 100 + '%';
            track.append(fill);
            row.append(name, value, track);
            hover(row, full(r.money), `${r.label} · ${Math.round((r.money / total) * 100)}% of total`);
            return row;
        }));
    };

    const draw = () => {
        tip.hidden = true;
        document.querySelectorAll('[data-chart]').forEach((box) => {
            (box.dataset.kind === 'columns' ? columns : bars)(box, data[box.dataset.chart]);
        });
    };

    // Picking another date loads what was saved for it.
    const date = document.querySelector('[data-day]');
    date?.addEventListener('change', () => { if (date.value) location.href = date.dataset.day + date.value; });

    let wide = 0;
    new ResizeObserver(([entry]) => {
        if (Math.round(entry.contentRect.width) !== wide) { wide = Math.round(entry.contentRect.width); draw(); }
    }).observe(document.querySelector('.charts'));
})();
