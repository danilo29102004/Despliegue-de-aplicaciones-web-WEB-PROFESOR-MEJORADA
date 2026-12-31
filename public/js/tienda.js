// La tienda funciona sin este archivo: solo añade el trazado animado, la prueba de color y la transición a la ficha.
(() => {
    'use strict';
    const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Trazado del lazo de ocho ---------- */

    const NS = 'http://www.w3.org/2000/svg';
    const make = (tag, attributes, parent) => {
        const node = document.createElementNS(NS, tag);
        for (const name in attributes) node.setAttribute(name, attributes[name]);
        parent.append(node);
        return node;
    };
    const path = (points, close = true) => 'M' + points.map(p => p[0].toFixed(2) + ' ' + p[1].toFixed(2)).join('L') + (close ? 'Z' : '');

    const polygon = (cx, cy, sides, side, turn) => {
        const radius = side / (2 * Math.sin(Math.PI / sides));
        return Array.from({ length: sides }, (_, i) => [
            cx + radius * Math.cos(turn + 2 * Math.PI * i / sides),
            cy + radius * Math.sin(turn + 2 * Math.PI * i / sides),
        ]);
    };

    // Desde el centro de cada lado sale una línea a cada mano; donde se encuentra con la del lado siguiente, hay una punta.
    const star = (points) => {
        const angle = 67.5 * Math.PI / 180;
        const n = points.length;
        const middle = points.map((p, i) => [(p[0] + points[(i + 1) % n][0]) / 2, (p[1] + points[(i + 1) % n][1]) / 2]);
        const heading = points.map((p, i) => Math.atan2(points[(i + 1) % n][1] - p[1], points[(i + 1) % n][0] - p[0]));
        return middle.flatMap((m, i) => {
            const j = (i + 1) % n;
            const a = heading[i] + angle, b = heading[j] + Math.PI - angle;
            const d = Math.cos(a) * Math.sin(b) - Math.sin(a) * Math.cos(b);
            const t = ((middle[j][0] - m[0]) * Math.sin(b) - (middle[j][1] - m[1]) * Math.cos(b)) / d;
            return [m, [m[0] + t * Math.cos(a), m[1] + t * Math.sin(a)]];
        });
    };

    const clamp = (x) => Math.min(1, Math.max(0, x));
    const between = (x, from, to) => clamp((x - from) / (to - from));
    const smooth = (x) => x * x * (3 - 2 * x);

    function drawTrace(section, signal) {
        const art = section.querySelector('.trace-art');
        const items = [...section.querySelectorAll('li')];
        const side = 100, step = side * (1 + Math.SQRT2), reach = 3;
        const svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('role', 'img');
        svg.setAttribute('aria-label', 'Trazado del lazo de ocho');
        svg.setAttribute('preserveAspectRatio', 'xMidYMid slice');
        const colour = make('g', {}, svg), grid = make('g', { fill: 'none', stroke: '#7fa39b', 'stroke-width': 1.6 }, svg);
        const rays = make('g', { fill: 'none', stroke: '#f1e9d6', 'stroke-width': 3, 'stroke-linecap': 'round' }, svg);
        const ribbon = make('g', { fill: 'none', 'stroke-linejoin': 'miter' }, svg);
        make('rect', { x: -2000, y: -2000, width: 4000, height: 4000, fill: '#2f7069' }, colour);

        const tiles = [];
        for (let r = -reach; r <= reach; r++) {
            for (let c = -reach; c <= reach; c++) {
                tiles.push([8, c * step, r * step, polygon(c * step, r * step, 8, side, Math.PI / 8)]);
                tiles.push([4, (c + .5) * step, (r + .5) * step, polygon((c + .5) * step, (r + .5) * step, 4, side, 0)]);
            }
        }
        const farthest = Math.hypot(reach + .5, reach + .5) * step;
        const parts = tiles.map(([sides, x, y, points]) => {
            const shape = star(points), distance = Math.hypot(x, y) / farthest;
            const edge = make('path', { d: path(points), pathLength: 1, 'stroke-dasharray': 1 }, grid);
            const lines = [];
            for (let i = 0; i < shape.length; i += 2) {
                const tip = shape[i + 1], next = shape[(i + 2) % shape.length];
                lines.push(make('path', { d: path([shape[i], tip], false), pathLength: 1, 'stroke-dasharray': 1 }, rays));
                lines.push(make('path', { d: path([next, tip], false), pathLength: 1, 'stroke-dasharray': 1 }, rays));
            }
            const fill = make('path', { d: path(shape), fill: sides === 8 ? '#16302f' : '#c9973b' }, colour);
            const band = make('g', {}, ribbon);
            make('path', { d: path(shape), stroke: '#efe6d3', 'stroke-width': 17 }, band);
            make('path', { d: path(shape), stroke: '#16302f', 'stroke-width': 2.6 }, band);
            return { distance, edge, lines, fill, band };
        });

        const show = (p) => {
            // Se ve la red, se acerca a un octógono para trazar la estrella y se aleja con el mosaico entero.
            const size = 1050 - 690 * smooth(between(p, .16, .3)) + 870 * smooth(between(p, .52, .97));
            svg.setAttribute('viewBox', [-size / 2, -size / 2, size, size].join(' '));
            const gridTime = between(p, -.06, .16), rayTime = between(p, .26, .47), colourTime = between(p, .64, .9);
            for (const part of parts) {
                const delay = part.distance;
                part.edge.style.strokeDashoffset = 1 - smooth(clamp(gridTime * 2.2 - delay * 1.2));
                const ray = smooth(clamp(rayTime * 2.2 - delay * 1.2));
                for (const line of part.lines) {
                    line.style.strokeDashoffset = 1 - ray;
                    line.style.opacity = ray > 0 ? 1 : 0;
                }
                const lit = clamp(colourTime * 3 - delay * 2);
                part.fill.style.opacity = lit;
                part.band.style.opacity = lit;
            }
            colour.firstChild.style.opacity = smooth(between(p, .72, .9));
            grid.style.opacity = 1 - .65 * between(p, .46, .56) - .35 * colourTime;
            rays.style.opacity = 1 - between(colourTime, .7, 1);
            const active = p < .24 ? 0 : p < .45 ? 1 : p < .64 ? 2 : 3;
            items.forEach((item, i) => item.classList.toggle('on', i === active));
        };

        art.replaceChildren(svg);
        section.classList.add('live');
        let waiting = false;
        const update = () => {
            waiting = false;
            const box = section.getBoundingClientRect();
            if (box.bottom < -100 || box.top > innerHeight + 100) return;
            show(clamp(-box.top / (box.height - innerHeight)));
        };
        const ask = () => { if (!waiting) { waiting = true; requestAnimationFrame(update); } };
        addEventListener('scroll', ask, { passive: true, signal });
        addEventListener('resize', ask, { signal });
        show(0);
        update();
    }

    let stop = null;
    function startTrace() {
        stop?.abort();
        const trace = document.querySelector('.trace');
        if (!trace) return;
        stop = new AbortController();
        if (!calm) drawTrace(trace, stop.signal);

        // La cabecera de la portada vuelve, ya con fondo, cuando se acaba el trazado.
        const bar = document.querySelector('.top');
        const watcher = new IntersectionObserver(([entry]) => {
            bar.classList.toggle('back', !entry.isIntersecting && entry.boundingClientRect.top < 0);
        });
        watcher.observe(trace);
        stop.signal.addEventListener('abort', () => watcher.disconnect());
    }
    startTrace();

    /* ---------- Color de la pared ---------- */

    const stage = document.querySelector('.stage'), swatches = document.querySelector('.swatches');
    if (stage && swatches && stage.querySelector('.framed')) {
        swatches.hidden = false;
        const paint = (value) => {
            const input = [...swatches.querySelectorAll('input')].find(i => i.value === value);
            if (!input) return;
            input.checked = true;
            stage.dataset.wall = value;
        };
        try { paint(sessionStorage.getItem('pared')); } catch { /* Sin memoria: se queda el color inicial. */ }
        swatches.addEventListener('change', (event) => {
            paint(event.target.value);
            try { sessionStorage.setItem('pared', event.target.value); } catch { /* No pasa nada. */ }
        });
    }

    /* ---------- La lámina elegida crece hasta su ficha ---------- */

    document.addEventListener('click', (event) => {
        const image = event.target.closest?.('.tile a')?.querySelector('img');
        if (!image) return;
        document.querySelector('.stage img')?.style.setProperty('view-transition-name', 'none');
        image.style.viewTransitionName = 'lamina';
    });
    addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        document.querySelectorAll('.tile img').forEach(image => { image.style.viewTransitionName = ''; });
        document.querySelector('.stage img')?.style.removeProperty('view-transition-name');
    });
})();
