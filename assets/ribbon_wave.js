class RibbonWave extends HTMLElement {
    connectedCallback() {
        this.disconnectedCallback();

        const root = this.shadowRoot || this.attachShadow({ mode: 'open' });
        // y = centre line and w = thickness, as fractions of height, at evenly spaced x
        const ribbons = [
            { id: 'navy', side: '#000a22', edge: '#3A6CC4', period: 13, phase: 1.1, amp: .012,
                y: [.76, .81, .79, .75, .73], w: [.060, .080, .055, .070, .085],
                stops: ['#003080', '#001F54', '#0044AA', '#001F54'] },
            { id: 'white', side: '#AEB6C6', edge: '#FFFFFF', period: 11, phase: 4.1, amp: .012,
                y: [.82, .90, .91, .88, .82], w: [.055, .075, .060, .085, .070],
                stops: ['#FFFFFF', '#D8DEE9', '#FFFFFF', '#D8DEE9'] },
            { id: 'blue', side: '#000F2E', edge: '#4C86E0', period: 9, phase: 2.0, amp: .015,
                y: [.86, .94, .88, .84, .76], w: [.065, .045, .030, .060, .045],
                stops: ['#0044AA', '#001F54', '#0044AA', '#001F54'] },
            { id: 'red', side: '#4E0000', edge: '#FF6A60', period: 7.5, phase: 0, amp: .018,
                y: [.73, .82, .92, .82, .70], w: [.030, .006, .050, .075, .055],
                stops: ['#E10600', '#8B0000', '#E10600', '#8B0000'] },
            { id: 'front', side: '#AEB6C6', edge: '#FFFFFF', period: 8.5, phase: 5.3, amp: .014,
                y: [.97, .99, .96, .98, .93], w: [.060, .080, .065, .085, .090],
                stops: ['#FFFFFF', '#D8DEE9', '#FFFFFF', '#D8DEE9'] },
        ];

        root.innerHTML = `
      <style>
        :host { display:block; position:relative; width:100%; height:100%; background:transparent; overflow:visible; }
        canvas { position:absolute; left:0; bottom:0; display:block; width:100%; filter: drop-shadow(0 -14px 14px rgba(20, 33, 61, .36)); }
      </style>
      <canvas aria-hidden="true"></canvas>`;

        const canvas = root.querySelector('canvas');
        const ctx = canvas.getContext('2d', { alpha: true });
        const still = matchMedia('(prefers-reduced-motion: reduce)');
        const bandRatio = .55;
        let W = 0;
        let H = 0;
        let bandTop = 0;
        let bandH = 0;

        // Smooth (Catmull-Rom) interpolation through the key values
        const sample = (v, x) => {
            const n = v.length - 1;
            const i = Math.min(Math.floor(x * n), n - 1);
            const t = x * n - i;
            const a = v[Math.max(i - 1, 0)];
            const b = v[i];
            const c = v[i + 1];
            const d = v[Math.min(i + 2, n)];
            return .5 * (2 * b + (c - a) * t + (2 * a - 5 * b + 4 * c - d) * t * t + (3 * b - a - 3 * c + d) * t * t * t);
        };

        const traceArea = (one, two) => {
            ctx.beginPath();
            ctx.moveTo(one[0][0], one[0][1]);
            for (let i = 1; i < one.length; i++) {
                ctx.lineTo(one[i][0], one[i][1]);
            }
            for (let i = two.length - 1; i >= 0; i--) {
                ctx.lineTo(two[i][0], two[i][1]);
            }
            ctx.closePath();
        };

        const draw = (ms) => {
            if (!W || !H) {
                return;
            }

            const time = still.matches ? 0 : ms / 1000;
            ctx.setTransform(1, 0, 0, 1, 0, 0);
            ctx.clearRect(0, 0, W, bandH);
            ctx.setTransform(1, 0, 0, 1, 0, -bandTop);

            ribbons.forEach((r, k) => {
                const d = k % 2 ? -1 : 1;
                const top = [];
                const bottom = [];
                const side = [];
                const shineA = [];
                const shineB = [];
                const a = 2 * Math.PI * time / r.period + r.phase;
                for (let i = 0; i <= 90; i++) {
                    const x = i / 90;
                    const y = sample(r.y, x)
                        + r.amp * 2.1 * Math.sin(a - d * x * 11)
                        + r.amp * .35 * Math.sin(a * 2 - d * x * 13);
                    const w = Math.max(.003, sample(r.w, x)) * 2.4 * (1 + .12 * Math.sin(a - d * x * 5));
                    const px = x * (W + 40) - 20;
                    top.push([px, (y - w / 2) * H]);
                    bottom.push([px, (y + w / 2) * H]);
                    const depth = 5 + 7 * Math.abs(Math.sin(a - d * x * 6));
                    side.push([px, (y + w / 2) * H + depth]);
                    const gloss = .5 + .5 * Math.sin(a - d * x * 9);
                    shineA.push([px, (y - w * .32) * H]);
                    shineB.push([px, (y - w * .32 + w * .3 * gloss) * H]);
                }

                const fill = ctx.createLinearGradient(0, 0, W, H * .25);
                r.stops.forEach((color, i) => fill.addColorStop(i / (r.stops.length - 1), color));

                traceArea(bottom, side);
                ctx.fillStyle = r.side;
                ctx.fill();

                traceArea(top, bottom);
                ctx.fillStyle = fill;
                ctx.fill();

                traceArea(shineA, shineB);
                ctx.fillStyle = 'rgba(255, 255, 255, .22)';
                ctx.fill();

                ctx.beginPath();
                ctx.moveTo(top[0][0], top[0][1]);
                for (let i = 1; i < top.length; i++) {
                    ctx.lineTo(top[i][0], top[i][1]);
                }
                ctx.strokeStyle = r.edge;
                ctx.lineWidth = 1.5;
                ctx.stroke();
            });
        };

        const fit = () => {
            W = this.clientWidth;
            H = this.clientHeight;
            bandH = Math.max(1, Math.ceil(H * bandRatio));
            bandTop = H - bandH;
            canvas.style.height = `${bandH}px`;
            canvas.width = Math.max(1, Math.round(W));
            canvas.height = bandH;
            draw(performance.now());
        };

        this.resize = new ResizeObserver(fit);
        this.resize.observe(this);

        let lastDraw = 0;
        const loop = (ms) => {
            if (document.hidden) {
                this.frame = 0;
                return;
            }
            if (!still.matches && ms - lastDraw >= 15) {
                draw(ms);
                lastDraw = ms;
            }
            this.frame = requestAnimationFrame(loop);
        };

        this.onVisibility = () => {
            if (!document.hidden && !this.frame) {
                this.frame = requestAnimationFrame(loop);
            }
        };
        document.addEventListener('visibilitychange', this.onVisibility);
        this.frame = requestAnimationFrame(loop);
    }

    disconnectedCallback() {
        cancelAnimationFrame(this.frame);
        this.frame = 0;
        this.resize?.disconnect();
        if (this.onVisibility) {
            document.removeEventListener('visibilitychange', this.onVisibility);
            this.onVisibility = null;
        }
    }
}

if (!customElements.get('ribbon-wave')) {
    customElements.define('ribbon-wave', RibbonWave);
}
