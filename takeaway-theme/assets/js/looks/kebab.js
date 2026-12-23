/* Ember: the doner turns on its spit; a tap whirls it, throwing meat, salad and sauce before the next dish lands. */
(() => {
	'use strict';
	const hero = document.querySelector('.hh--shave');
	if (!hero) return;
	const spit = hero.querySelector('.emb__spit'), canvas = hero.querySelector('.emb__gl'), fx = hero.querySelector('.emb__fx');
	const dishes = [...hero.querySelectorAll('.emb__dish')], bread = hero.querySelector('.emb__bread'), fall = hero.querySelector('.emb__fall');
	const picks = [...hero.querySelectorAll('.emb__pick')], go = hero.querySelector('.emb__go'), say = hero.querySelector('.emb__box [aria-live]');
	const calm = matchMedia('(prefers-reduced-motion: reduce)');
	const TOP = .107, SPAN = .829, TAU = Math.PI * 2;
	let rot = 0, last = 0, boost = 0, cutU = 0, cutV = 0, cutA = 0, seen = true, gl = null, draw = null;

	/* The turning doner: three photographed doners unwrapped into one texture, drawn back onto a cylinder. */
	const start = () => {
		if (calm.matches || !canvas || gl) return;
		gl = canvas.getContext('webgl', { premultipliedAlpha: true, alpha: true, antialias: true });
		if (!gl) return;
		const sh = (t, s) => { const o = gl.createShader(t); gl.shaderSource(o, s); gl.compileShader(o); return o; };
		const p = gl.createProgram();
		gl.attachShader(p, sh(gl.VERTEX_SHADER, 'attribute vec2 a;varying vec2 q;void main(){q=vec2(a.x*.5+.5,.5-a.y*.5);gl_Position=vec4(a,0.,1.);}'));
		gl.attachShader(p, sh(gl.FRAGMENT_SHADER, `precision mediump float;uniform sampler2D T,S;uniform float r,cu,cv,ca;varying vec2 q;
void main(){float v=(q.y-${TOP})/${SPAN};if(v<0.||v>1.)discard;vec2 e=texture2D(S,vec2(v,.5)).rg;float c=(e.x+e.y)*.5,w=(e.y-e.x)*.485;float s=(q.x-c)/w;
float g=sign(s);float b=dot(texture2D(T,vec2(fract((r+g*1.45)/6.2832),v*.94),4.).rgb,vec3(.333))-.42;float k=abs(s)/(1.+b*.07);if(k>1.)discard;
float th=asin(clamp(s/(1.+b*.07),-1.,1.));float u=fract((th+r)/6.2832);vec3 col=texture2D(T,vec2(u,v*.94+.01)).rgb;
float d=abs(fract(u-cu+.5)-.5);float m=smoothstep(.05,.022,d)*smoothstep(cv,cv-.04,v)*ca;col=mix(col,col*vec3(1.2,1.1,1.)+.035,m*.75);
col*=mix(1.04,.64,smoothstep(-.3,.95,s))*(1.-.4*pow(k,7.));float al=smoothstep(1.,.975,k);gl_FragColor=vec4(col*al,al);}`));
		gl.linkProgram(p);
		if (!gl.getProgramParameter(p, gl.LINK_STATUS)) { gl = null; return; }
		gl.useProgram(p);
		gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
		gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);
		const at = gl.getAttribLocation(p, 'a'); gl.enableVertexAttribArray(at); gl.vertexAttribPointer(at, 2, gl.FLOAT, false, 0, 0);
		const U = n => gl.getUniformLocation(p, n);
		const tex = (unit, src, repeat, mip) => new Promise((ok, no) => {
			const im = new Image(); im.crossOrigin = 'anonymous';
			im.onload = () => {
				const t = gl.createTexture(); gl.activeTexture(gl.TEXTURE0 + unit); gl.bindTexture(gl.TEXTURE_2D, t);
				gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, im);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, repeat ? gl.REPEAT : gl.CLAMP_TO_EDGE);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, mip ? gl.LINEAR_MIPMAP_LINEAR : gl.LINEAR);
				if (mip) gl.generateMipmap(gl.TEXTURE_2D);
				ok();
			};
			im.onerror = no; im.src = src;
		});
		Promise.all([tex(0, spit.dataset.meat, true, true), tex(1, spit.dataset.shape, false, false)]).then(() => {
			gl.uniform1i(U('T'), 0); gl.uniform1i(U('S'), 1);
			const fit = () => { const b = canvas.getBoundingClientRect(), z = Math.min(devicePixelRatio || 1, 2); canvas.width = Math.round(b.width * z); canvas.height = Math.round(b.height * z); gl.viewport(0, 0, canvas.width, canvas.height); };
			fit(); new ResizeObserver(fit).observe(canvas);
			draw = t => {
				const dt = Math.min(.05, (t - (last || t)) / 1000); last = t;
				if (seen && !document.hidden) {
					rot = (rot + dt * TAU * (1 / 18 + boost * 2.4)) % TAU; boost = Math.max(0, boost - dt * 1.1); cutA = Math.max(0, cutA - dt / 14);
					gl.clearColor(0, 0, 0, 0); gl.clear(gl.COLOR_BUFFER_BIT);
					gl.uniform1f(U('r'), rot); gl.uniform1f(U('cu'), cutU); gl.uniform1f(U('cv'), cutV); gl.uniform1f(U('ca'), cutA);
					gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
				}
				if (gl && !calm.matches) requestAnimationFrame(draw); else stop();
			};
			hero.classList.add('is-gl'); requestAnimationFrame(draw);
		}).catch(() => { gl = null; });
	};
	const stop = () => { hero.classList.remove('is-gl'); gl = null; };
	new IntersectionObserver(e => { seen = e[0].isIntersecting; }).observe(spit);
	calm.addEventListener('change', () => (calm.matches ? stop() : start()));
	start();

	/* Serving: whirl, burst, then the next dish lands */
	const ds = spit.dataset, kinds = [[ds.bits, 17], [ds.salad, 25], [ds.garlic, 0], [ds.chilli, 0]];
	let now = 0, busy = false;
	const show = (n, land) => {
		dishes.forEach((d, i) => { d.classList.toggle('is-on', i === n); d.inert = i !== n; d.classList.remove('is-landing'); });
		if (land) { void dishes[n].offsetWidth; dishes[n].classList.add('is-landing'); }
		picks.forEach((p, i) => p.setAttribute('aria-pressed', i === n));
		if (say) say.textContent = picks[n] ? picks[n].textContent.replace(/(\D)(£)/, '$1, $2') : '';
		now = n;
	};
	const burst = () => {
		const box = fx.getBoundingClientRect(), sp = spit.getBoundingClientRect(), ct = hero.querySelector('.emb__counter').getBoundingClientRect();
		const W = box.width, k = Math.max(.55, Math.min(1.25, W / 1440)), parts = [];
		const floorTop = ct.top - box.top, fl = Math.min(box.height - 20, floorTop + 30);
		for (let i = 0; i < 38; i++) {
			const t = i < 13 ? 0 : i < 28 ? 1 : i < 33 ? 2 : 3, [src, cells] = kinds[t], el = document.createElement('i');
			const size = (t > 1 ? 70 + Math.random() * 50 : 52 + Math.random() * 34) * k;
			el.className = 'emb__bit' + (t > 1 ? ' emb__bit--splat' : '');
			el.style.cssText = `width:${size}px;height:${size}px;background-image:url("${src}");` + (cells ? `background-size:${cells * 100}% 100%;background-position-x:${(Math.floor(Math.random() * cells) / (cells - 1)) * 100}%` : '');
			fx.append(el);
			const side = Math.random() < .5 ? -1 : 1, x = sp.left - box.left + sp.width * (.5 + side * .3), y = sp.top - box.top + sp.height * (.15 + Math.random() * .6);
			parts.push({ el, t, size, x, y, vx: side * (300 + Math.random() * 1100) * k, vy: -(450 + Math.random() * 950) * k, r: Math.random() * 360, vr: (Math.random() - .5) * 1400, floor: fl + Math.random() * (box.height - fl - 10), hits: 0, sx: 1, sy: 1 });
		}
		let t0 = 0;
		const step = t => {
			const dt = Math.min(.033, (t - (t0 || t)) / 1000), age = t0 ? (t - start) / 1000 : 0; t0 = t;
			for (const p of parts) {
				if (p.hits < 3) {
					p.vy += 2600 * k * dt; p.x += p.vx * dt; p.y += p.vy * dt; p.r += p.vr * dt;
					if (p.x < p.size / 2 || p.x > W - p.size / 2) { p.vx *= -.6; p.x = Math.max(p.size / 2, Math.min(W - p.size / 2, p.x)); }
					if (p.y > p.floor && p.vy > 0) {
						p.y = p.floor; p.hits++;
						if (p.t > 1) { p.hits = 3; p.sx = 1.35; p.sy = .62; p.vr = 0; }
						else { p.vy *= -.48; p.vx *= .62; p.vr *= .5; if (Math.abs(p.vy) < 120) p.hits = 3; }
					}
				}
				const o = age > 1.05 ? Math.max(0, 1 - (age - 1.05) / .3) : 1;
				p.el.style.transform = `translate(${p.x - p.size / 2}px,${p.y - p.size / 2}px) rotate(${p.r}deg) scale(${p.sx},${p.sy})`;
				p.el.style.opacity = o;
			}
			if (age < 1.4) requestAnimationFrame(step); else parts.forEach(p => p.el.remove());
		};
		const start = performance.now(); requestAnimationFrame(step);
	};
	const serve = (n, fun) => {
		if (busy) return;
		if (!fun || calm.matches) { show(n, !calm.matches); return; }
		busy = true; hero.classList.add('is-spinning'); boost = 1;
		dishes[now].classList.add('is-away');
		burst();
		setTimeout(() => { dishes.forEach(d => d.classList.remove('is-away')); show(n, true); }, 950);
		setTimeout(() => { hero.classList.remove('is-spinning'); busy = false; }, 1250);
	};
	picks.forEach((p, i) => p.addEventListener('click', () => { if (i !== now) serve(i, false); }));
	const next = () => serve((now + 1) % dishes.length, true);
	if (go) go.addEventListener('click', next);
	spit.addEventListener('click', next);
})();
