(function () {
  'use strict';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const hasGsap = !!(window.gsap && window.ScrollTrigger);
  const root = document.documentElement;

  /* ---------- theme toggle (circular reveal from the button) ---------- */
  const setTheme = t => {
    root.setAttribute('data-theme', t); root.setAttribute('data-bs-theme', t);
    try { localStorage.setItem('hef-theme', t); } catch (e) { }
    const m = $('meta[name=theme-color]'); if (m) m.content = t === 'dark' ? '#0d1412' : '#fbfaf7';
  };
  $$('.theme-toggle').forEach(btn => btn.addEventListener('click', () => {
    const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    if (!document.startViewTransition || reduce) return setTheme(next);
    const r = btn.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height / 2;
    const end = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
    document.startViewTransition(() => setTheme(next)).ready.then(() => {
      root.animate({ clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${end}px at ${x}px ${y}px)`] },
        { duration: 650, easing: 'cubic-bezier(.4,0,.2,1)', pseudoElement: '::view-transition-new(root)' });
    });
  }));

  /* ---------- smooth scroll ---------- */
  let lenis = null;
  if (window.Lenis && !reduce) {
    lenis = new Lenis({ duration: 1.15, smoothWheel: true });
    if (hasGsap) { lenis.on('scroll', ScrollTrigger.update); gsap.ticker.add(t => lenis.raf(t * 1000)); gsap.ticker.lagSmoothing(0); }
    else { const raf = t => { lenis.raf(t); requestAnimationFrame(raf); }; requestAnimationFrame(raf); }
  }
  $$('a[href^="#"]').forEach(a => a.addEventListener('click', e => {
    const el = document.getElementById(a.getAttribute('href').slice(1));
    if (!el) return;
    e.preventDefault();
    // pinned sections sit inside a pin-spacer: scroll to the spacer's top
    const target = el.parentElement && el.parentElement.classList.contains('pin-spacer') ? el.parentElement : el;
    const y = target.getBoundingClientRect().top + window.scrollY;
    if (lenis) lenis.scrollTo(y, { duration: 1.4 }); else window.scrollTo({ top: y, behavior: reduce ? 'auto' : 'smooth' });
  }));

  /* ---------- header + progress ---------- */
  const header = $('.site-header'), bar = $('.scroll-progress i');
  let lastY = 0;
  const onScroll = () => {
    const y = window.scrollY, h = root.scrollHeight - innerHeight;
    header.classList.toggle('solid', y > 40);
    header.classList.toggle('hide', y > 500 && y > lastY && !document.body.classList.contains('menu-open'));
    lastY = y;
    if (bar) bar.style.transform = 'scaleX(' + (h > 0 ? y / h : 0) + ')';
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* ---------- magnetic buttons ---------- */
  if (!reduce) $$('.magnetic').forEach(b => {
    b.addEventListener('pointermove', e => { const r = b.getBoundingClientRect(); b.style.transform = `translate(${(e.clientX - r.left - r.width / 2) * .15}px, ${(e.clientY - r.top - r.height / 2) * .3}px)`; });
    b.addEventListener('pointerleave', () => b.style.transform = '');
  });

  /* ---------- counters ---------- */
  const runCounter = el => {
    if (el.dataset.done) return; el.dataset.done = 1;
    const t = +el.dataset.target || 0, d = 1600, s = performance.now();
    const step = n => { const p = Math.min((n - s) / d, 1); el.textContent = Math.round(t * (1 - Math.pow(1 - p, 4))); if (p < 1) requestAnimationFrame(step); };
    requestAnimationFrame(step);
  };
  const io = new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) { runCounter(en.target); io.unobserve(en.target); } }), { threshold: .5 });
  $$('.counter').forEach(c => io.observe(c));

  /* ---------- rotating word ---------- */
  const words = $$('.rot-words b');
  if (words.length > 1) {
    let i = 0; const box = $('.rot-words');
    const fit = () => { box.style.minWidth = Math.max(...words.map(b => b.offsetWidth)) + 'px'; };
    fit(); window.addEventListener('resize', fit);
    setInterval(() => {
      const cur = words[i]; i = (i + 1) % words.length; const nxt = words[i];
      cur.classList.remove('on'); cur.classList.add('out');
      nxt.classList.remove('out'); nxt.style.transition = 'none'; nxt.style.transform = 'translateY(110%)';
      void nxt.offsetWidth; nxt.style.transition = ''; nxt.style.transform = ''; nxt.classList.add('on');
      setTimeout(() => cur.classList.remove('out'), 700);
    }, 2400);
  }

  /* ---------- loader ---------- */
  const loader = $('#pxLoader'), loadNo = $('#pxLoadNo');
  let introStart = () => { };
  const endLoader = () => { if (loader) loader.classList.add('done'); introStart(); };
  if (loader && !reduce) {
    const s = performance.now(), dur = 950;
    (function tick(n) { const p = Math.min((n - s) / dur, 1); loadNo.textContent = Math.round(p * 100); if (p < 1) requestAnimationFrame(tick); else setTimeout(endLoader, 150); })(s);
  } else if (loader) loader.classList.add('done');

  /* ---------- cursor ring ---------- */
  const cur = $('#pxCursor');
  if (cur && window.matchMedia('(hover:hover) and (min-width: 992px)').matches && !reduce) {
    let x = innerWidth / 2, y = innerHeight / 2, cx = x, cy = y; const lab = $('span', cur);
    window.addEventListener('pointermove', e => { x = e.clientX; y = e.clientY; cur.classList.add('show'); }, { passive: true });
    document.addEventListener('pointerover', e => {
      const l = e.target.closest('[data-cursor]'), a = e.target.closest('a,button,label,input[type=range]');
      cur.classList.toggle('label', !!l); cur.classList.toggle('big', !l && !!a); if (l) lab.textContent = l.dataset.cursor;
    });
    (function loop() { cx += (x - cx) * .2; cy += (y - cy) * .2; cur.style.transform = `translate(${cx}px,${cy}px)`; requestAnimationFrame(loop); })();
  }

  /* ---------- odometers ---------- */
  $$('.px-odo').forEach(el => {
    const t = String(+el.dataset.target || 0), sfx = el.dataset.suffix || '';
    el.setAttribute('aria-label', t + sfx);
    el.innerHTML = t.split('').map(d => `<span class="od" aria-hidden="true"><span data-d="${d}">${[0, 1, 2, 3, 4, 5, 6, 7, 8, 9].map(n => '<b>' + n + '</b>').join('')}</span></span>`).join('') + (sfx ? `<span class="sfx" aria-hidden="true">${sfx}</span>` : '');
    const roll = () => $$('.od>span', el).forEach((c, i) => { c.style.transitionDelay = (i * .12) + 's'; c.style.transform = `translateY(-${c.dataset.d * 10}%)`; });
    if (reduce) return roll();
    new IntersectionObserver((es, o) => es.forEach(en => { if (en.isIntersecting) { roll(); o.disconnect(); } }), { threshold: .6 }).observe(el);
  });

  /* ---------- compare slider ---------- */
  const cmp = $('#pxCompare'), range = $('#pxRange');
  if (cmp && range) range.addEventListener('input', () => cmp.style.setProperty('--pos', range.value + '%'));

  /* ---------- journey road geometry ---------- */
  const road = $('#pxRoad'), marker = $('#pxMarker');
  let roadLen = 0, roadFg = null, stopsY = [];
  function buildRoad() {
    if (!road) return;
    const r = road.getBoundingClientRect(), W = r.width, H = r.height, mobile = innerWidth < 768;
    const pts = [[mobile ? 24 : W / 2, 0]];
    $$('.px-node', road).forEach(n => { const b = n.getBoundingClientRect(); pts.push([b.left - r.left + b.width / 2, b.top - r.top + b.height / 2]); });
    pts.push([mobile ? 24 : W / 2, H - 34]);
    let d = `M${pts[0][0]},${pts[0][1]}`;
    for (let i = 1; i < pts.length; i++) { const p0 = pts[i - 1], p1 = pts[i], dy = (p1[1] - p0[1]) * .55; d += ` C${p0[0]},${p0[1] + dy} ${p1[0]},${p1[1] - dy} ${p1[0]},${p1[1]}`; }
    const bg = $('.px-road-bg', road); roadFg = $('.px-road-fg', road);
    bg.setAttribute('d', d); roadFg.setAttribute('d', d);
    roadLen = roadFg.getTotalLength(); stopsY = pts.slice(1, -1).map(p => p[1]);
    setRoad(road._p || 0);
  }
  function setRoad(p) {
    if (!roadFg || !roadLen) return; road._p = p;
    const pt = roadFg.getPointAtLength(roadLen * p);
    roadFg.style.strokeDasharray = `${roadLen * p} ${roadLen}`;
    marker.style.left = pt.x + 'px'; marker.style.top = pt.y + 'px';
    $$('.px-stop', road).forEach((s, i) => s.classList.toggle('on', pt.y >= stopsY[i] - 40));
    const fin = $('.px-finish', road); if (fin) fin.classList.toggle('on', p > .985);
  }

  const staticFallback = () => {
    buildRoad(); setRoad(1);
    const f = $('#pxFill'); if (f) f.style.setProperty('--fill', '100%');
    $$('.fx-count').forEach(runCounter);
    $$('.ph-slice').forEach(s => { s.style.display = 'none'; });
  };

  if (hasGsap && !reduce) {
    gsap.registerPlugin(ScrollTrigger);

    /* --- 1 · photo hero: layered parallax + sliced reveal --- */
    const hero = $('.ph-hero');
    if (hero) {
      const slices = $$('.ph-slice'), wrap = $('.ph-slices'), floats = $$('.ph-float');
      gsap.set('.site-header', { y: -90, opacity: 0 });
      gsap.set('.ph-hero .split .w-i', { yPercent: 115 });
      gsap.set('.ph-hero .hero-in', { y: 30, opacity: 0 });
      gsap.set(wrap, { scale: 1.28 });
      gsap.set(floats, { opacity: 0, y: 90, scale: .85 });
      introStart = () => gsap.timeline({ defaults: { ease: 'expo.out' }, delay: .2 })
        .to(wrap, { scale: 1.08, duration: 2.6, ease: 'power3.out' }, 0)
        .to('.site-header', { y: 0, opacity: 1, duration: 1 }, .1)
        .to('.ph-hero .split .w-i', { yPercent: 0, duration: 1.2, stagger: .06 }, .2)
        .to('.ph-hero .hero-in', { y: 0, opacity: 1, duration: 1, stagger: .09 }, .55)
        .to(floats, { opacity: 1, y: 0, scale: 1, duration: 1.4, stagger: .14 }, .5);
      if (!loader) introStart();

      // mouse depth — uses the separate CSS `translate` property so it never fights the scroll tweens
      if (window.matchMedia('(hover:hover)').matches) {
        let mx = 0, my = 0, cx = 0, cy = 0;
        hero.addEventListener('pointermove', e => { mx = (e.clientX / innerWidth - .5) * 2; my = (e.clientY / innerHeight - .5) * 2; }, { passive: true });
        gsap.ticker.add(() => {
          cx += (mx - cx) * .06; cy += (my - cy) * .06;
          wrap.style.translate = `${(-cx * 14).toFixed(2)}px ${(-cy * 10).toFixed(2)}px`;
          floats.forEach(f => { const d = +f.dataset.depth || 1; f.style.translate = `${(cx * d * 16).toFixed(2)}px ${(cy * d * 12).toFixed(2)}px`; });
        });
      }

      const tl = gsap.timeline({ scrollTrigger: { trigger: hero, start: 'top top', end: '+=170%', pin: true, scrub: .6, anticipatePin: 1 } });
      tl.fromTo('.ph-copy', { opacity: 1, y: 0 }, { opacity: 0, y: -90, duration: .3, ease: 'power1.in', immediateRender: false }, 0)
        .to('.ph-scroll', { opacity: 0, duration: .1 }, 0);
      floats.forEach(f => { const d = +f.dataset.depth || 1; tl.fromTo(f, { y: 0, opacity: 1 }, { y: -(160 + d * 220), opacity: 0, duration: .45, ease: 'power1.in', immediateRender: false }, 0); });
      slices.forEach((s, i) => tl.to(s, { yPercent: i % 2 ? 101 : -101, duration: .6, ease: 'power2.inOut' }, .18 + i * .05));
      tl.fromTo('.ph-behind .container', { opacity: 0, scale: .92, y: 40 }, { opacity: 1, scale: 1, y: 0, duration: .45, ease: 'power2.out' }, .45)
        .call(() => $$('.fx-count').forEach(runCounter), null, .7)
        .to({}, { duration: .25 });
    }

    /* --- 1b · parallax collage + band --- */
    $$('.ph-ccol').forEach(c => gsap.fromTo(c, { y: -(+c.dataset.cspeed) }, { y: +c.dataset.cspeed, ease: 'none', scrollTrigger: { trigger: '.ph-collage', start: 'top bottom', end: 'bottom top', scrub: .5 } }));
    $$('.ph-cimg img').forEach(im => gsap.fromTo(im, { scale: 1.25 }, { scale: 1, ease: 'none', scrollTrigger: { trigger: im, start: 'top bottom', end: 'bottom top', scrub: true } }));
    if ($('.ph-band-img')) gsap.fromTo('.ph-band-img', { yPercent: -18 }, { yPercent: 18, ease: 'none', scrollTrigger: { trigger: '.ph-band', start: 'top bottom', end: 'bottom top', scrub: true } });

    /* --- 2 · velocity marquee --- */
    const rows = $$('.px-mrow');
    if (rows.length) {
      const state = rows.map(r => ({ el: r, inner: r.firstElementChild, x: 0, dir: +r.dataset.dir || 1, w: 0 }));
      const measure = () => state.forEach(s => { s.w = s.inner.scrollWidth / 3; });
      measure(); window.addEventListener('resize', measure);
      let vel = 0;
      ScrollTrigger.create({ onUpdate: s => { vel = s.getVelocity(); } });
      gsap.ticker.add(() => {
        vel *= .92; const v = gsap.utils.clamp(-60, 60, vel / 55);
        state.forEach(s => {
          s.x -= (1.1 + Math.abs(v)) * s.dir * (v < 0 ? -1 : 1);
          if (s.w) { if (s.x <= -s.w) s.x += s.w; if (s.x > 0) s.x -= s.w; }
          s.inner.style.transform = `translateX(${s.x}px) skewX(${gsap.utils.clamp(-14, 14, -v * .5 * s.dir)}deg)`;
        });
      });
    }

    const mm = gsap.matchMedia();
    /* --- 4 · 3D ring (desktop) --- */
    mm.add('(min-width: 992px)', () => {
      const ring = $('#pxRing'); if (!ring) return;
      const cards = $$('.px-rcard', ring), infos = $$('.px-info-item'), n = cards.length, step = 360 / n, rbar = $('#pxRingBar');
      let active = -1;
      const setActive = i => { if (i === active) return; active = i; cards.forEach((c, k) => c.classList.toggle('on', k === i)); infos.forEach((c, k) => c.classList.toggle('on', k === i)); };
      setActive(0);
      const st = { r: 0 };
      gsap.to(st, { r: (n - 1) * step, ease: 'none', scrollTrigger: { trigger: '.px-ring-sec', start: 'top top', end: '+=' + (n * 55) + '%', pin: true, scrub: .7,
        snap: { snapTo: 1 / (n - 1), duration: { min: .2, max: .5 }, delay: .15, ease: 'power1.inOut', directional: false, inertia: false },
        onUpdate: s => { if (rbar) rbar.style.transform = 'scaleX(' + s.progress + ')'; } },
        onUpdate: () => { ring.style.setProperty('--rot', (-st.r).toFixed(2) + 'deg'); setActive(Math.round(st.r / step)); } });
      gsap.from('.px-ring-stage', { opacity: 0, scale: .8, duration: 1.2, ease: 'expo.out', scrollTrigger: { trigger: '.px-ring-sec', start: 'top 70%', once: true } });
      return () => ring.style.removeProperty('--rot');
    });

    /* --- 5 · journey road --- */
    if (road) {
      buildRoad();
      ScrollTrigger.create({ trigger: road, start: 'top 62%', end: 'bottom 70%', scrub: .5, onUpdate: s => setRoad(s.progress), onRefresh: () => buildRoad() });
      window.addEventListener('resize', () => { clearTimeout(road._t); road._t = setTimeout(buildRoad, 200); });
    }

    /* --- 6 · compare nudge --- */
    if (cmp) {
      const o = { v: 50 };
      ScrollTrigger.create({ trigger: cmp, start: 'top 65%', once: true, onEnter: () => gsap.timeline({ onUpdate: () => { cmp.style.setProperty('--pos', o.v + '%'); range.value = o.v; } }).to(o, { v: 24, duration: .9, ease: 'power2.inOut' }).to(o, { v: 76, duration: 1.1, ease: 'power2.inOut' }).to(o, { v: 50, duration: .8, ease: 'power2.inOut' }) });
    }

    /* --- 8 · testimonial wall --- */
    mm.add('(min-width: 992px)', () => {
      $$('.px-wcol').forEach(c => gsap.fromTo(c, { y: -(+c.dataset.wspeed) }, { y: +c.dataset.wspeed * 2.2, ease: 'none', scrollTrigger: { trigger: '.px-wall', start: 'top bottom', end: 'bottom top', scrub: .6 } }));
    });

    /* --- 10 · fill CTA --- */
    const fill = $('#pxFill');
    if (fill) { const f = { v: 0 }; gsap.to(f, { v: 100, ease: 'none', scrollTrigger: { trigger: fill, start: 'top 85%', end: 'top 30%', scrub: .5 }, onUpdate: () => fill.style.setProperty('--fill', f.v.toFixed(1) + '%') }); }

    // inner pages + generic reveals
    if (!hero) { gsap.from('.site-header', { y: -80, opacity: 0, duration: 1, ease: 'expo.out' }); }
    gsap.from('.p-hero .split .w-i', { yPercent: 115, duration: 1.1, stagger: .05, ease: 'expo.out', delay: .1 });
    gsap.from('.p-hero .reveal-up, .p-hero .crumb', { y: 30, opacity: 0, duration: 1, delay: .4 });
    gsap.set('.sec .reveal-up', { y: 50, opacity: 0 });
    gsap.set('.reveal-card', { y: 70, opacity: 0 });
    ScrollTrigger.batch('.sec .reveal-up', { start: 'top 90%', once: true, onEnter: els => gsap.to(els, { y: 0, opacity: 1, duration: 1, ease: 'power3.out', stagger: .08, overwrite: true }) });
    ScrollTrigger.batch('.reveal-card', { start: 'top 92%', once: true, onEnter: els => gsap.to(els, { y: 0, opacity: 1, duration: 1, ease: 'power3.out', stagger: .08, overwrite: true }) });
    $$('[data-speed]').forEach(el => gsap.to(el, { y: () => +el.dataset.speed * 400, ease: 'none', scrollTrigger: { trigger: el.closest('section'), start: 'top bottom', end: 'bottom top', scrub: true } }));
    $$('.fx-dots a').forEach(a => { const el = document.getElementById(a.dataset.dot); if (el) ScrollTrigger.create({ trigger: el, start: 'top 55%', end: 'bottom 55%', onToggle: s => a.classList.toggle('on', s.isActive) }); });
    window.addEventListener('load', () => ScrollTrigger.refresh());
  } else {
    staticFallback();
  }

  /* ---------- readiness checker ---------- */
  const arc = $('#scoreArc');
  if (arc) {
    const C = 2 * Math.PI * 52, boxes = $$('.chk input');
    const total = boxes.reduce((a, b) => a + (+b.dataset.w), 0);
    const val = $('#scoreVal'), title = $('#scoreTitle'), text = $('#scoreText'), cta = $('#scoreCta');
    const base = cta.getAttribute('href');
    let shown = 0;
    arc.style.strokeDasharray = C; arc.style.strokeDashoffset = C;
    boxes.forEach(b => b.addEventListener('change', () => {
      const pct = Math.round(boxes.filter(x => x.checked).reduce((a, x) => a + (+x.dataset.w), 0) / total * 100);
      arc.style.strokeDashoffset = C - C * pct / 100;
      arc.style.stroke = pct >= 80 ? '#0f766e' : pct >= 50 ? '#f2b84b' : '#e8735a';
      const from = shown, st = performance.now();
      const anim = n => { const p = Math.min((n - st) / 500, 1); val.textContent = Math.round(from + (pct - from) * p); if (p < 1) requestAnimationFrame(anim); };
      requestAnimationFrame(anim); shown = pct;
      if (pct === 0) { title.textContent = "Let's find out"; text.textContent = 'Start ticking the items on the left.'; }
      else if (pct < 50) { title.textContent = 'Early stage'; text.textContent = 'Important foundations are missing. A feasibility audit will give you a clear roadmap.'; }
      else if (pct < 80) { title.textContent = 'Good progress'; text.textContent = 'You are on your way — a few gaps need closing before you apply.'; }
      else { title.textContent = 'Almost application-ready!'; text.textContent = 'Great position. Let us verify your documents and plan the filing.'; }
      cta.setAttribute('href', base.replace('#consult', '') + '?readiness=' + pct + '#consult');
    }));
  }

  /* ---------- testimonials ---------- */
  if (window.Swiper) $$('.tms-swiper').forEach(el => new Swiper(el, {
    loop: true, speed: 800, spaceBetween: 24, autoplay: { delay: 5500, disableOnInteraction: false }, grabCursor: true,
    slidesPerView: 1, breakpoints: { 768: { slidesPerView: 2 }, 1200: { slidesPerView: 3 } },
    pagination: { el: el.querySelector('.swiper-pagination'), clickable: true }
  }));

  /* ---------- ajax forms ---------- */
  $$('.ajax-form').forEach(f => f.addEventListener('submit', async e => {
    e.preventDefault();
    const out = $('.form-result', f), btn = $('button', f);
    btn.disabled = true;
    try {
      const r = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const d = await r.json();
      out.textContent = d.message; out.style.color = d.ok ? '#0f766e' : '#c2410c';
      if (d.ok) f.reset();
    } catch (err) { out.textContent = 'Something went wrong.'; }
    btn.disabled = false;
  }));

  $$('[data-year]').forEach(el => el.textContent = new Date().getFullYear());
})();
