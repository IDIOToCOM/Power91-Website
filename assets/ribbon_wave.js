class RibbonWave extends HTMLElement {
    connectedCallback() {
        this.disconnectedCallback();

        const root = this.shadowRoot || this.attachShadow({ mode: 'open' });
        // y = centre line and w = thickness, as fractions of height, at evenly spaced x
        const ribbons = [
            { id: 'navy', side: '#000a22', edge: '#D9B86C', period: 13, phase: 1.1, amp: .012,
                y: [.76, .81, .79, .75, .73], w: [.060, .080, .055, .070, .085],
                stops: ['#001F54', '#0A3F91', '#001436', '#12529F', '#001F54'] },
            { id: 'white', side: '#AEB6C6', edge: '#FFFFFF', period: 11, phase: 4.1, amp: .012,
                y: [.82, .90, .91, .88, .82], w: [.055, .075, .060, .085, .070],
                stops: ['#FFFFFF', '#E6EAF2', '#FFFFFF', '#D8DEE9', '#FFFFFF'] },
            { id: 'blue', side: '#000F2E', edge: '#E8CE8A', period: 9, phase: 2.0, amp: .015,
                y: [.86, .94, .88, .84, .76], w: [.065, .045, .030, .060, .045],
                stops: ['#0044AA', '#2A72D4', '#001F54', '#1260C4', '#001F54'] },
            { id: 'red', side: '#4E0000', edge: '#F3D796', period: 7.5, phase: 0, amp: .018,
                y: [.73, .82, .92, .82, .70], w: [.030, .006, .050, .075, .055],
                stops: ['#E10600', '#FF3B30', '#8B0000', '#E10600', '#6E0000'] },
            { id: 'front', side: '#AEB6C6', edge: '#FFFFFF', period: 8.5, phase: 5.3, amp: .014,
                y: [.97, .99, .96, .98, .93], w: [.060, .080, .065, .085, .090],
                stops: ['#FFFFFF', '#E6EAF2', '#FFFFFF', '#D8DEE9', '#FFFFFF'] },
        ];
        const micPath = 'M994,1123L995,1124L991,1127L990,1126ZM299,943L309,958L309,946ZM309,826L292,850L276,883L252,875L290,930L300,907L309,893ZM1161,763L1168,776L1175,799L1179,824L1178,845L1172,804L1164,775L1160,766ZM1139,739L1142,743L1147,756L1156,786L1162,816L1165,843L1165,873L1163,891L1159,911L1152,932L1139,957L1123,976L1080,1018L1010,1078L1009,1076L1045,1034L1083,983L1114,935L1123,916L1128,900L1132,876L1132,839L1124,793L1110,752ZM1048,736L1053,746L1062,773L1069,803L1073,832L1073,877L1069,902L1064,920L1053,945L1042,963L1005,1012L959,1060L915,1097L914,1095L931,1065L1006,959L1022,933L1032,912L1040,878L1041,841L1035,800L1029,777L1019,749ZM989,734L992,738L1005,777L1011,804L1015,837L1014,880L1011,898L1003,925L985,959L963,990L945,1012L902,1057L881,1076L858,1094L857,1092L936,976L965,929L974,909L979,891L982,872L982,833L979,811L973,784L960,748ZM1101,733L1108,749L1116,775L1122,802L1126,833L1125,880L1121,902L1114,924L1105,943L1085,974L1054,1013L1029,1040L1004,1064L967,1094L966,1092L971,1079L999,1043L1037,989L1077,926L1085,908L1089,895L1093,872L1093,830L1088,798L1082,775L1072,746L1074,744ZM1012,618L1012,649L976,652L943,657L887,671L833,692L807,705L778,722L734,753L692,789L659,822L620,867L617,866L595,847L602,837L633,802L691,746L737,710L788,678L838,654L867,643L900,633L935,625L966,620L1010,616ZM292,598L310,623L310,625L273,653L237,689L219,713L208,732L201,750L198,754L168,743L182,711L195,690L212,668L252,628ZM959,552L961,582L960,584L932,586L896,591L841,604L806,616L778,628L747,644L719,661L680,689L648,716L612,751L567,802L542,782L557,763L585,732L635,684L683,646L739,611L790,587L851,567L906,556L942,552ZM251,536L270,562L234,590L202,621L175,657L158,692L129,682L129,677L143,647L159,622L170,608L205,572L234,548ZM213,475L229,497L231,502L198,527L177,546L161,563L136,597L120,631L92,622L90,620L91,615L104,587L115,569L130,549L146,531L170,508ZM183,413L197,432L201,440L161,471L131,501L106,535L90,569L61,559L61,553L74,525L100,487L115,470L140,446L167,424ZM786,308L786,340L764,341L720,347L663,361L637,370L604,384L553,412L514,439L470,476L429,517L394,558L369,538L370,535L404,496L449,451L467,435L512,400L565,367L595,352L626,339L676,323L737,311L776,307ZM751,243L753,273L751,275L727,276L684,282L648,290L621,298L575,316L543,332L516,348L475,377L437,409L392,454L359,492L356,491L334,472L350,452L383,416L425,376L450,355L481,332L526,304L573,281L633,260L661,253L700,246L738,242ZM710,175L710,207L679,209L644,214L587,228L553,240L530,250L480,277L434,309L396,341L351,386L317,425L293,405L293,403L325,366L358,332L384,308L433,269L487,235L521,218L550,206L600,190L661,178L701,174ZM665,126L665,157L602,164L577,169L537,180L486,200L431,230L382,265L343,299L302,341L273,375L270,374L248,355L261,338L287,309L343,255L393,216L443,185L491,162L523,150L553,141L612,129L663,124ZM486,57L490,56L500,59L502,61L494,66ZM581,30L585,29L618,38L603,49L601,49L590,37ZM550,45L542,51L529,52L517,44L498,37L478,33L452,31L392,32L362,35L343,39L342,37L346,35L372,30L414,24L472,21L498,23L518,27L536,34ZM395,8L369,14L341,26L322,39L287,69L168,188L26,343L12,379L4,411L0,445L2,478L9,503L17,519L173,757L247,867L260,840L271,822L290,797L309,777L309,724L288,744L271,765L257,787L244,815L215,805L215,800L230,768L252,736L291,695L309,680L310,661L315,642L323,625L335,608L357,588L382,575L406,569L436,570L491,513L524,484L558,458L609,426L661,401L724,380L755,373L793,367L826,364L833,365L835,393L834,397L795,400L763,405L728,413L690,425L658,438L617,459L578,484L555,501L511,539L471,580L496,598L508,612L510,612L538,583L561,562L609,524L658,493L689,477L719,464L753,452L790,442L827,435L871,430L885,431L886,462L823,469L764,483L711,503L688,514L653,534L622,555L589,581L558,609L526,642L532,671L532,695L554,670L582,642L617,611L648,587L676,568L718,544L765,523L818,506L879,494L919,490L927,491L929,513L928,523L874,528L838,535L808,543L776,554L750,565L720,580L693,596L661,618L625,647L581,689L535,741L532,739L532,1217L557,1228L609,1243L661,1252L707,1256L764,1256L798,1253L838,1245L862,1236L862,1247L854,1302L841,1359L839,1361L538,1430L531,1423L522,1404L512,1368L502,1312L494,1245L494,673L492,662L489,653L478,634L466,622L457,616L437,608L409,607L394,611L382,617L366,630L357,642L352,652L347,670L347,1363L352,1382L362,1399L363,1408L369,1429L377,1448L386,1464L403,1487L423,1507L442,1521L608,1482L615,1482L615,1797L745,1798L745,1452L747,1450L909,1413L910,1400L926,1307L936,1204L953,1164L961,1156L999,1124L1053,1075L1120,1009L1157,967L1175,942L1185,923L1192,903L1198,870L1198,822L1193,787L1186,758L1182,748L1181,740L1129,665L1101,651L1082,645L1049,638L1051,620L1053,615L1075,618L1101,625L1091,610L1080,604L1054,594L1013,585L1015,564L1017,561L1041,565L1064,572L1050,551L1038,544L1014,535L973,526L977,502L996,505L1023,512L1011,495L985,482L963,475L934,470L931,468L933,450L935,445L956,448L983,455L963,426L936,416L898,408L902,384L938,391L928,376L918,370L893,361L855,353L859,329L883,333L901,338L888,319L856,304L836,298L811,294L807,292L809,273L811,269L833,272L860,280L849,264L841,259L810,247L785,241L774,240L770,238L773,217L775,215L796,218L821,225L799,195L782,189L745,181L749,157L776,162L718,84L708,74L693,66L686,53L675,41L656,28L636,19L610,11L571,4L538,1L498,0L480,2L445,2Z';

        root.innerHTML = `
      <style>
        :host {
          display: block;
          position: relative;
          width: 100%;
          height: 100%;
          overflow: hidden;
          background: radial-gradient(120% 90% at 40% 20%, #fff, #F8F9FA 55%, #E9ECF3);
        }
        .mic {
          position: absolute;
          left: 26%;
          top: 18%;
          width: 100%;
          height: 94%;
          pointer-events: none;
        }
        canvas {
          position: absolute;
          left: 0;
          bottom: 0;
          display: block;
          width: 100%;
          filter: drop-shadow(0 -14px 14px rgba(20, 33, 61, .36));
        }
      </style>
      <svg class="mic" viewBox="0 0 1200 1799" preserveAspectRatio="xMidYMax meet" aria-hidden="true">
        <path fill="#373435" opacity=".5" fill-rule="evenodd" d="${micPath}"/>
      </svg>
      <canvas aria-hidden="true"></canvas>`;

        const canvas = root.querySelector('canvas');
        const mic = root.querySelector('.mic');
        const ctx = canvas.getContext('2d', { alpha: true });
        const still = matchMedia('(prefers-reduced-motion: reduce)');
        const bandRatio = .55;
        const refW = 1440;
        const refH = 900;
        let W = 0;
        let H = 0;
        let bandTop = 0;
        let bandH = 0;
        let frameW = 0;
        let frameH = 0;
        let frameX = 0;
        let frameY = 0;
        let sizeScale = 1;
        let shapeScale = 1;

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
                        + r.amp * 2.1 * shapeScale * Math.sin(a - d * x * 11);
                    const w = Math.max(.003, sample(r.w, x)) * 2.4 * shapeScale * (1 + .12 * Math.sin(a - d * x * 5));
                    const px = frameX + x * (frameW + 40) - 20;
                    top.push([px, frameY + (y - w / 2) * frameH]);
                    bottom.push([px, frameY + (y + w / 2) * frameH]);
                    const depth = (5 + 7 * Math.abs(Math.sin(a - d * x * 6))) * sizeScale;
                    side.push([px, frameY + (y + w / 2) * frameH + depth]);
                    const gloss = .5 + .5 * Math.sin(a - d * x * 9);
                    shineA.push([px, frameY + (y - w * .32) * frameH]);
                    shineB.push([px, frameY + (y - w * .32 + w * .3 * gloss) * frameH]);
                }

                const fill = ctx.createLinearGradient(frameX, frameY, frameX + frameW, frameY + frameH * .25);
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
                ctx.lineWidth = Math.max(1.4, 2.5 * sizeScale);
                ctx.stroke();
            });
        };

        const fit = () => {
            W = this.clientWidth;
            H = this.clientHeight;
            const portrait = H > W;
            if (portrait) {
                const widthScale = W / refW;
                const layoutH = refH * widthScale;
                frameW = W;
                frameH = H;
                frameX = 0;
                frameY = 0;
                sizeScale = widthScale;
                shapeScale = Math.min(.62, (layoutH / H) * 1.7);
                bandH = Math.max(1, Math.ceil(H * bandRatio));
            } else {
                frameW = W;
                frameH = H;
                frameX = 0;
                frameY = 0;
                sizeScale = Math.max(.4, Math.min(1, W / 980));
                shapeScale = sizeScale;
                bandH = Math.max(1, Math.ceil(H * bandRatio));
            }
            bandTop = H - bandH;
            mic.style.left = `${frameX + frameW * .26}px`;
            mic.style.top = `${frameY + frameH * .18}px`;
            mic.style.width = `${frameW}px`;
            mic.style.height = `${frameH * .94}px`;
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
