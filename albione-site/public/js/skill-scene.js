/*
 * Animated top-down diagrams of skills. The data comes from tools/skill_scenes.py:
 * metres and seconds, the caster stands at 0,0 and aims along the x axis.
 */
(() => {
    const STEP = 1 / 60;
    const RAD = Math.PI / 180;
    const REST = 0.9;
    const calm = matchMedia('(prefers-reduced-motion: reduce)');

    const at = (keys, t) => {
        if (t <= keys[0][0]) return keys[0][1];
        for (let i = 1; i < keys.length; i++) {
            const [t1, v1] = keys[i];
            const [t0, v0] = keys[i - 1];
            if (t < t1) return v0 + (v1 - v0) * (t - t0) / (t1 - t0 || 1);
        }
        return keys[keys.length - 1][1];
    };
    const ease = (p) => 1 - (1 - Math.min(1, Math.max(0, p))) ** 3;

    class Scene {
        constructor(data) {
            this.data = data;
            this.events = data.ev;
            this.reach = data.to === 'self' ? 0 : data.to === 'ground' ? data.range : Math.max(3, data.range);
            this.planMoves();
            this.runs = this.events.filter((e) => e.t === 'area').flatMap((event) => Array.from({ length: event.n || 1 }, (_, i) => {
                const start = event.s + i * (event.i || 0);
                return { event, start, end: start + event.d, from: this.origin(event, start) };
            }));
            this.end = Math.max(0.6, this.runs.reduce((max, run) => Math.max(max, run.end), 0), ...this.events.map((e) => (e.s || 0) + (e.d || 0.3) + ((e.n || 1) - 1) * (e.i || 0)));
            this.placeDummies();
            this.simulate();
            this.flash = Math.min(0.35, ...this.events.map((e) => (e.i ? e.i * 0.7 : 1)));
            this.end = Math.min(this.end, 9) + REST;
            this.measure();
        }

        /* Where the caster is over time */
        planMoves() {
            let x = 0;
            this.moves = [];
            for (const e of this.events) {
                if (!['dash', 'blink', 'back', 'walk'].includes(e.t)) continue;
                const goal = e.t === 'back' ? x - e.m : e.t === 'walk' ? x + e.m : Math.max(x, this.reach - (this.data.to === 'ground' ? 0 : 1.6));
                this.moves.push({ s: e.s, d: e.t === 'blink' ? 0.001 : Math.max(0.12, e.d), from: x, to: goal, blink: e.t === 'blink', walk: e.t === 'walk' });
                x = goal;
            }
        }

        caster(t) {
            return this.moves.reduce((x, m) => (t < m.s ? x : m.from + (m.to - m.from) * Math.min(1, (t - m.s) / m.d)), 0);
        }

        origin(event, t) {
            return event.at === 'caster' ? this.caster(t) : this.reach;
        }

        /* Position and direction of an area at a moment */
        frame(run, t) {
            const local = t - run.start;
            let x = run.event.follow ? this.origin(run.event, t) : run.from;
            let y = 0;
            let turn = 0;
            for (const [angle, distance] of run.event.off || []) {
                turn += angle * RAD;
                x += Math.cos(turn) * at(distance, local);
                y += Math.sin(turn) * at(distance, local);
            }
            const s = run.event.sh;
            const size = s.k === 'circle' ? { r: at(s.r, local) }
                : s.k === 'arc' ? { a: at(s.a, local) * RAD, ri: at(s.ri, local), ro: at(s.ro, local) }
                    : { w: at(s.w, local), h: at(s.h, local) };
            return { x, y, turn, k: s.k, ...size };
        }

        covers(f, px, py, margin = 0) {
            const dx = px - f.x;
            const dy = py - f.y;
            const lx = dx * Math.cos(f.turn) + dy * Math.sin(f.turn);
            const ly = dy * Math.cos(f.turn) - dx * Math.sin(f.turn);
            if (f.k === 'rect') return Math.abs(lx) <= f.h / 2 - margin && Math.abs(ly) <= f.w / 2 - margin;
            const r = Math.hypot(lx, ly);
            if (f.k === 'circle') return r <= f.r - margin;
            return r >= f.ri + margin && r <= f.ro - margin && Math.abs(Math.atan2(ly, lx)) <= f.a / 2;
        }

        points(f) {
            if (f.k === 'rect') return [[-1, -1], [1, -1], [1, 1], [-1, 1]].map(([a, b]) => this.place(f, a * f.h / 2, b * f.w / 2));
            const span = f.k === 'circle' ? Math.PI : f.a / 2;
            const radius = f.k === 'circle' ? f.r : f.ro;
            return Array.from({ length: 13 }, (_, i) => -span + (i / 12) * span * 2).map((a) => this.place(f, Math.cos(a) * radius, Math.sin(a) * radius));
        }

        place(f, lx, ly) {
            return [f.x + lx * Math.cos(f.turn) - ly * Math.sin(f.turn), f.y + lx * Math.sin(f.turn) + ly * Math.cos(f.turn)];
        }

        samples(run) {
            return Array.from({ length: 9 }, (_, i) => this.frame(run, run.start + (run.end - run.start) * i / 8.01));
        }

        /* Put a few enemies or allies where the skill reaches them */
        placeDummies() {
            this.dummies = [];
            const add = (x, y, kind) => this.dummies.push({ x, y, kind, hits: [] });
            const single = this.events.some((e) => ['hit', 'chain', 'shot'].includes(e.t)) || ['harm', 'help'].includes(this.data.to);
            if (single && this.data.to !== 'self' && this.data.to !== 'ground') add(this.reach, 0, this.data.to);

            const chain = this.events.find((e) => e.t === 'chain');
            if (chain) {
                for (let i = 1; i < Math.min(5, chain.n); i++) add(this.reach + chain.r * 0.45 * i, chain.r * 0.4 * (i % 2 ? -1 : 1), this.data.to === 'help' ? 'help' : 'harm');
            }

            for (const [kind, most] of [['harm', 4], ['help', 3]]) {
                const frames = this.runs.filter((run) => run.event.w === kind).slice(0, 12).flatMap((run) => this.samples(run));
                const spots = [];
                const margin = frames.some((f) => (f.r ?? f.ro ?? f.w / 2) - (f.ri || 0) > 1.6) ? 0.6 : 0.1;
                const reach = frames.flatMap((f) => this.points(f));
                const span = (axis) => [Math.min, Math.max].map((pick) => Math.round(pick(...reach.map((p) => p[axis]))));
                const [[x0, x1], [y0, y1]] = reach.length ? [span(0), span(1)] : [[1, 0], [1, 0]];
                const step = (x1 - x0) * (y1 - y0) > 200 ? 1 : 0.5;
                for (let x = x0; x <= x1; x += step) {
                    for (let y = y0; y <= y1; y += step) {
                        if (frames.some((f) => this.covers(f, x, y, margin))) spots.push([x, y, Math.abs(Math.sin(x * 12.9898 + y * 78.233) * 43758.5453) % 1]);
                    }
                }
                spots.sort((a, b) => a[2] - b[2]);
                const path = [0, this.caster(99)];
                for (const gap of [4, 2.6]) {
                    for (const [x, y] of spots) {
                        if (this.dummies.filter((d) => d.kind === kind).length >= most) break;
                        if (path.every((p) => Math.hypot(x - p, y) > 1.6) && this.dummies.every((d) => Math.hypot(x - d.x, y - d.y) > gap)) add(x, y, kind);
                    }
                }
            }
        }

        hit(dummy, t, x = this.caster(t)) {
            dummy.hits.push({ t, x });
        }

        simulate() {
            const burst = this.events.find((e) => e.t === 'burst');
            this.bursts = [];
            for (const run of this.runs) {
                for (let t = run.start; t < run.end; t += STEP) {
                    const f = this.frame(run, t);
                    const fresh = this.dummies.filter((d) => d.kind === run.event.w && !d.hits.some((h) => h.run === run) && this.covers(f, d.x, d.y));
                    for (const dummy of fresh) dummy.hits.push({ t, x: f.x, run });
                    if (fresh.length && burst && burst.w === run.event.w) {
                        run.end = t + 0.02;
                        this.bursts.push({ t, x: fresh[0].x, y: fresh[0].y, r: burst.r, w: burst.w });
                        for (const d of this.dummies) if (d !== fresh[0] && d.kind === burst.w && Math.hypot(d.x - fresh[0].x, d.y - fresh[0].y) <= burst.r) this.hit(d, t + 0.1, fresh[0].x);
                        break;
                    }
                }
            }
            for (const e of this.events) {
                if (e.t === 'hit' && this.dummies[0]) for (let i = 0; i < (e.n || 1); i++) this.hit(this.dummies[0], e.s + (e.d || 0) + i * (e.i || 0));
                if (e.t === 'chain') this.dummies.slice(0, e.n).forEach((d, i) => this.hit(d, e.s + i * e.i));
            }
            for (const d of this.dummies) d.hits.sort((a, b) => a.t - b.t);
            if (this.bursts.length) this.end = Math.max(this.end, ...this.bursts.map((b) => b.t + 0.5));
            const first = Math.min(...this.dummies.flatMap((d) => d.hits.map((h) => h.t)));
            this.poster = Number.isFinite(first) ? first + 0.1 : Math.min(this.end, (this.runs[0]?.start ?? this.events[0].s) + 0.2);
        }

        /* Enemies fly away or get dragged after the first hit */
        dummyAt(dummy, t) {
            const { push = 0, pull = 0 } = this.data.fx;
            const first = dummy.hits[0];
            if (dummy.kind !== 'harm' || !first || t < first.t || (push < 1 && !('pull' in this.data.fx))) return [dummy.x, dummy.y];
            const dx = dummy.x - first.x || 0.001;
            const length = Math.hypot(dx, dummy.y);
            const shift = push >= 1 ? Math.min(push, 8) : -Math.max(0, Math.min(length - 2, pull || length));
            const p = ease((t - first.t) / 0.35) * shift / length;
            return [dummy.x + dx * p, dummy.y + dummy.y * p];
        }

        measure() {
            const box = [[-1, -1], [1, 1], [this.reach, 0], [this.caster(99), 0]];
            for (const run of this.runs) for (const f of this.samples(run)) box.push(...this.points(f));
            for (const b of this.bursts) box.push([b.x - b.r, b.y - b.r], [b.x + b.r, b.y + b.r]);
            for (const d of this.dummies) box.push([d.x, d.y], this.dummyAt(d, 99));
            const xs = box.map((p) => p[0]);
            const ys = box.map((p) => p[1]);
            this.box = { x: (Math.min(...xs) + Math.max(...xs)) / 2, y: (Math.min(...ys) + Math.max(...ys)) / 2, w: Math.max(...xs) - Math.min(...xs) + 3, h: Math.max(...ys) - Math.min(...ys) + 3 };
        }

        draw(ctx, width, height, t, color) {
            const scale = Math.min(width / this.box.w, height / this.box.h, width / 16);
            const X = (x) => width / 2 + (x - this.box.x) * scale;
            const Y = (y) => height / 2 + (y - this.box.y) * scale;
            const dot = Math.max(5, Math.min(9, scale * 0.6));
            const circle = (x, y, r) => { ctx.beginPath(); ctx.arc(x, y, Math.max(0, r), 0, Math.PI * 2); };
            ctx.clearRect(0, 0, width, height);
            ctx.lineWidth = 1;

            // Grid, one cell is 5 metres
            ctx.strokeStyle = color.line;
            ctx.beginPath();
            const left = this.box.x - width / 2 / scale;
            const top = this.box.y - height / 2 / scale;
            for (let x = Math.ceil(left / 5) * 5; X(x) < width; x += 5) { ctx.moveTo(X(x), 0); ctx.lineTo(X(x), height); }
            for (let y = Math.ceil(top / 5) * 5; Y(y) < height; y += 5) { ctx.moveTo(0, Y(y)); ctx.lineTo(width, Y(y)); }
            ctx.stroke();

            const trace = (f) => {
                ctx.save();
                ctx.translate(X(f.x), Y(f.y));
                ctx.rotate(f.turn);
                ctx.beginPath();
                if (f.k === 'rect') ctx.rect(-f.h / 2 * scale, -f.w / 2 * scale, Math.max(0, f.h * scale), Math.max(0, f.w * scale));
                else if (f.k === 'circle') ctx.arc(0, 0, Math.max(0, f.r * scale), 0, Math.PI * 2);
                else if (f.a > Math.PI * 1.98) {
                    ctx.arc(0, 0, Math.max(0, f.ro * scale), 0, Math.PI * 2);
                    ctx.closePath();
                    if (f.ri > 0) { ctx.moveTo(f.ri * scale, 0); ctx.arc(0, 0, f.ri * scale, Math.PI * 2, 0, true); }
                } else {
                    ctx.arc(0, 0, Math.max(0, f.ro * scale), -f.a / 2, f.a / 2);
                    if (f.ri > 0) ctx.arc(0, 0, f.ri * scale, f.a / 2, -f.a / 2, true);
                    else ctx.lineTo(0, 0);
                    ctx.closePath();
                }
                ctx.restore();
            };

            // Outline of what is coming while the skill is being cast
            const first = this.runs[0];
            if (first && t < first.start && first.start > 0.3) {
                ctx.setLineDash([4, 4]);
                ctx.strokeStyle = color[first.event.w];
                ctx.globalAlpha = 0.6;
                for (const run of this.runs.filter((r) => r.start === first.start)) {
                    trace(this.frame(run, run.start));
                    ctx.stroke();
                }
                ctx.setLineDash([]);
                ctx.globalAlpha = 1;
            }

            for (const run of this.runs) {
                const fade = 0.25;
                if (t < run.start || t > run.end + fade) continue;
                const alpha = Math.min(1, (t - run.start) / 0.08) * (t > run.end ? 1 - (t - run.end) / fade : 1);
                trace(this.frame(run, Math.min(t, run.end)));
                ctx.fillStyle = ctx.strokeStyle = color[run.event.w];
                ctx.globalAlpha = alpha * 0.22;
                ctx.fill();
                ctx.globalAlpha = alpha * 0.9;
                ctx.lineWidth = 1.5;
                ctx.stroke();
                ctx.globalAlpha = 1;
            }

            for (const b of this.bursts) {
                const p = (t - b.t) / 0.45;
                if (p < 0 || p > 1) continue;
                circle(X(b.x), Y(b.y), b.r * scale * ease(p * 1.6));
                ctx.fillStyle = ctx.strokeStyle = color[b.w];
                ctx.globalAlpha = (1 - p) * 0.35;
                ctx.fill();
                ctx.globalAlpha = 1 - p;
                ctx.stroke();
                ctx.globalAlpha = 1;
            }

            const cx = this.caster(t);
            for (const e of this.events) {
                const count = e.n || 1;
                if (e.t === 'shot') {
                    for (let i = 0; i < count; i++) {
                        const p = (t - e.s - i * (e.i || 0)) / Math.max(0.12, e.d);
                        if (p < 0 || p > 1) continue;
                        const x = this.reach * p;
                        ctx.strokeStyle = color.text;
                        ctx.lineWidth = 3;
                        ctx.lineCap = 'round';
                        ctx.beginPath();
                        ctx.moveTo(X(Math.max(0, x - 1.4)), Y(0));
                        ctx.lineTo(X(x), Y(0));
                        ctx.stroke();
                    }
                }
                if (e.t === 'hit' && this.dummies[0] && !this.events.some((o) => o.t === 'shot' || o.t === 'dash')) {
                    for (let i = 0; i < count; i++) {
                        const p = (t - e.s - i * (e.i || 0)) / 0.3;
                        if (p < 0 || p > 1) continue;
                        const [dx, dy] = this.dummyAt(this.dummies[0], t);
                        ctx.strokeStyle = color[this.dummies[0].kind];
                        ctx.globalAlpha = 1 - p;
                        ctx.lineWidth = 2;
                        ctx.beginPath();
                        ctx.moveTo(X(cx), Y(0));
                        ctx.lineTo(X(dx), Y(dy));
                        ctx.stroke();
                        ctx.globalAlpha = 1;
                    }
                }
                if (e.t === 'chain') {
                    const line = [[cx, 0], ...this.dummies.slice(0, e.n).map((d) => [d.x, d.y])];
                    for (let i = 1; i < line.length; i++) {
                        const p = (t - e.s - (i - 1) * e.i) / 0.7;
                        if (p < 0 || p > 1) continue;
                        ctx.strokeStyle = color.harm;
                        ctx.globalAlpha = 1 - p;
                        ctx.lineWidth = 2;
                        ctx.beginPath();
                        ctx.moveTo(X(line[i - 1][0]), Y(line[i - 1][1]));
                        ctx.lineTo(X(line[i][0]), Y(line[i][1]));
                        ctx.stroke();
                        ctx.globalAlpha = 1;
                    }
                }
                if (e.t === 'self') {
                    for (const delay of [0, 0.35]) {
                        const p = (t - e.s - delay) / 0.8;
                        if (p < 0 || p > 1) continue;
                        circle(X(cx), Y(0), dot + ease(p) * scale * 2.2);
                        ctx.strokeStyle = color.help;
                        ctx.globalAlpha = 1 - p;
                        ctx.lineWidth = 2;
                        ctx.stroke();
                        ctx.globalAlpha = 1;
                    }
                }
            }
            ctx.lineWidth = 1.5;

            const { stun = 0, root = 0 } = this.data.fx;
            const held = Math.max(stun, root);
            for (const d of this.dummies) {
                const [x, y] = this.dummyAt(d, t);
                const last = d.hits.filter((h) => h.t <= t).pop();
                const flash = last ? Math.max(0, 1 - (t - last.t) / this.flash) : 0;
                circle(X(x), Y(y), dot + flash * 3);
                ctx.fillStyle = flash > 0.4 ? color.text : color[d.kind === 'harm' ? 'enemy' : 'help'];
                ctx.fill();
                if (d.kind === 'harm' && held && d.hits[0] && t >= d.hits[0].t && t < d.hits[0].t + held) {
                    ctx.setLineDash([3, 3]);
                    ctx.strokeStyle = color.text;
                    circle(X(x), Y(y), dot + 5);
                    ctx.stroke();
                    ctx.setLineDash([]);
                }
            }

            // Caster: trail of a dash, body, cast progress
            const move = this.moves.find((m) => !m.walk && t >= m.s && t < m.s + m.d + 0.3);
            if (move) {
                ctx.strokeStyle = color.text;
                ctx.globalAlpha = 0.35 * (1 - Math.max(0, t - move.s - move.d) / 0.3);
                ctx.lineWidth = move.blink ? 1 : dot;
                if (move.blink) ctx.setLineDash([2, 6]);
                ctx.beginPath();
                ctx.moveTo(X(move.from), Y(0));
                ctx.lineTo(X(cx), Y(0));
                ctx.stroke();
                ctx.setLineDash([]);
                ctx.globalAlpha = 1;
            }
            circle(X(cx), Y(0), dot);
            ctx.fillStyle = color.text;
            ctx.fill();
            ctx.lineWidth = 2;
            ctx.strokeStyle = color.page;
            circle(X(cx), Y(0), dot * 0.45);
            ctx.stroke();
            if (this.data.cast > 0.1 && t < this.data.cast) {
                ctx.strokeStyle = color.text;
                ctx.beginPath();
                ctx.arc(X(cx), Y(0), dot + 5, -Math.PI / 2, -Math.PI / 2 + Math.PI * 2 * t / this.data.cast);
                ctx.stroke();
            }
        }
    }

    function findGif(root, button, addresses) {
        const say = (state) => root.querySelectorAll('[data-gif-state]').forEach((line) => { line.hidden = line.dataset.gifState !== state; });
        const attempt = (index) => {
            if (index >= addresses.length) return say('missing');
            const gif = new Image();
            let shown = false;
            // The size is known long before a heavy GIF has arrived, so it can play while it loads
            const show = () => {
                if (shown || !gif.naturalWidth) return;
                shown = true;
                clearInterval(wait);
                button.before(gif);
                root.classList.add('has-gif');
                say('found');
            };
            const wait = setInterval(show, 150);
            gif.className = 'scene__gif';
            gif.alt = root.dataset.name;
            gif.onload = show;
            gif.onerror = () => {
                clearInterval(wait);
                if (!shown) attempt(index + 1);
            };
            gif.src = addresses[index];
        };
        say('loading');
        attempt(0);
    }

    function mount(root) {
        const button = root.querySelector('button');
        const canvas = root.querySelector('canvas');
        const ctx = canvas.getContext('2d');
        const css = getComputedStyle(root);
        const color = Object.fromEntries(Object.entries({ line: '--line', page: '--page', text: '--text', harm: '--ember', help: '--ally', enemy: '--bad' }).map(([k, v]) => [k, css.getPropertyValue(v).trim()]));
        const scene = new Scene(JSON.parse(root.dataset.scene));
        let playing = !calm.matches;
        let visible = false;
        let time = playing ? 0 : scene.poster;
        let before = 0;
        let frame = 0;

        const paint = () => {
            const ratio = Math.min(2, devicePixelRatio || 1);
            const { clientWidth: w, clientHeight: h } = canvas;
            if (!w) return;
            if (canvas.width !== Math.round(w * ratio) || canvas.height !== Math.round(h * ratio)) {
                canvas.width = Math.round(w * ratio);
                canvas.height = Math.round(h * ratio);
            }
            ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
            scene.draw(ctx, w, h, time, color);
        };
        const tick = (now) => {
            time += Math.min(0.05, (now - before) / 1000);
            before = now;
            if (time > scene.end) time = 0;
            paint();
            frame = requestAnimationFrame(tick);
        };
        const update = () => {
            cancelAnimationFrame(frame);
            root.classList.toggle('is-paused', !playing);
            button.setAttribute('aria-label', playing ? root.dataset.pause : root.dataset.play);
            if (playing && visible) {
                before = performance.now();
                frame = requestAnimationFrame(tick);
            } else paint();
        };

        button.addEventListener('click', () => { playing = !playing; update(); });
        new ResizeObserver(() => { if (!playing) paint(); }).observe(canvas);

        // The wiki has a GIF for some skills: show it next to the diagram
        if (root.dataset.gifs && !calm.matches) findGif(root, button, JSON.parse(root.dataset.gifs));

        return (now) => { visible = now; update(); };
    }

    document.addEventListener('DOMContentLoaded', () => {
        const ready = new Map();
        const watcher = new IntersectionObserver((entries) => entries.forEach(({ target, isIntersecting }) => {
            if (isIntersecting && !ready.has(target)) ready.set(target, mount(target));
            ready.get(target)?.(isIntersecting);
        }));
        document.querySelectorAll('[data-scene]').forEach((root) => watcher.observe(root));
    });

    window.SkillScene = Scene;
})();
