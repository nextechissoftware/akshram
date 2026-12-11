/* Static rule-based chatbot — no external API. Knowledge comes from #cbData (services, FAQs, process, contact). */
(function () {
  'use strict';
  const dataEl = document.getElementById('cbData');
  if (!dataEl) return;
  let D; try { D = JSON.parse(dataEl.textContent); } catch (e) { return; }
  const $ = id => document.getElementById(id);
  const panel = $('cbPanel'), launch = $('cbLaunch'), body = $('cbBody'), chipsEl = $('cbChips'), form = $('cbForm'), input = $('cbInput');
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const link = (url, text, ext) => `<a href="${esc(url)}"${ext ? ' target="_blank" rel="noopener"' : ''}>${esc(text)}</a>`;
  const list = arr => '<ul>' + arr.map(x => `<li>${esc(x)}</li>`).join('') + '</ul>';

  /* ---------- language helpers (English + common Hinglish words) ---------- */
  const SYN = {
    fee: ['fee', 'fees', 'charge', 'charges', 'cost', 'price', 'pricing', 'paisa', 'paise', 'kharcha', 'rate', 'budget', 'payment'],
    time: ['time', 'timeline', 'duration', 'long', 'months', 'month', 'din', 'days', 'kab', 'samay', 'mahine', 'mahina', 'jaldi', 'fast', 'deadline'],
    docs: ['document', 'documents', 'docs', 'paper', 'papers', 'kagaz', 'kagaj', 'dastavej', 'certificate', 'certificates', 'checklist', 'requirement', 'requirements', 'required', 'chahiye', 'zaruri', 'jaruri', 'eligibility', 'eligible', 'criteria', 'norms'],
    contact: ['contact', 'phone', 'number', 'call', 'mobile', 'email', 'mail', 'address', 'office', 'location', 'kahan', 'kaha', 'sampark', 'reach', 'visit', 'whatsapp', 'timing', 'timings', 'hours'],
    process: ['process', 'procedure', 'steps', 'step', 'how', 'kaise', 'tarika', 'apply', 'application', 'start', 'shuru', 'begin', 'journey', 'works'],
    services: ['service', 'services', 'help', 'offer', 'provide', 'kya', 'sewa', 'seva', 'kaam', 'work', 'support', 'options', 'madad'],
    callback: ['callback', 'consultation', 'consult', 'expert', 'human', 'agent', 'person', 'talk', 'baat', 'meeting', 'appointment', 'book', 'representative', 'someone'],
    ready: ['ready', 'readiness', 'score', 'checker', 'check', 'tayyar', 'taiyar', 'prepared'],
    land: ['land', 'zameen', 'jameen', 'area', 'acre', 'plot', 'building', 'campus', 'infrastructure'],
    reject: ['reject', 'rejected', 'rejection', 'deficiency', 'failed', 'refused', 'reapply'],
    guarantee: ['guarantee', 'guaranteed', 'sure', 'pakka', 'confirm', 'assured', '100'],
    update: ['update', 'updates', 'news', 'circular', 'circulars', 'notice', 'latest'],
    greet: ['hi', 'hello', 'hey', 'namaste', 'namaskar', 'hii', 'hlo', 'helo', 'morning', 'evening', 'salaam'],
    thanks: ['thanks', 'thank', 'thankyou', 'dhanyavad', 'dhanyawad', 'shukriya', 'thx', 'great', 'nice', 'ok', 'okay', 'theek', 'thik'],
    bye: ['bye', 'goodbye', 'alvida', 'tata']
  };
  const STOP = new Set('a an the is are was am i we you your our my me do does did can could will would should of for to in on at and or with about ka ki ke ko hai hain ho hu mujhe hume hame mera meri apna apni se par pe bhi toh to na nahi nhi ye yeh wo woh ek please plz batao bataye bataiye tell know want need chahta chahte'.split(' '));
  const norm = s => s.toLowerCase().replace(/[^a-z0-9ऀ-ॿ\s]/g, ' ').replace(/\s+/g, ' ').trim();
  const tokens = s => norm(s).split(' ').filter(w => w && !STOP.has(w));
  const stem = w => w.length > 4 ? w.replace(/(ing|ion|ions|es|s)$/, '') : w;
  const has = (toks, key) => toks.some(t => SYN[key].includes(t));

  /* ---------- matching against services + FAQs ---------- */
  const svcIndex = D.services.map(s => ({ s, words: new Set(tokens(s.t + ' ' + s.b).map(stem)) }));
  const faqIndex = D.faqs.map(f => ({ f, words: new Set(tokens(f.q).map(stem)), all: new Set(tokens(f.q + ' ' + f.a).map(stem)) }));
  const GENERIC = new Set(['cbse', 'affiliat', 'school', 'board', 'new', 'certificate', 'certificat', 'all', 'up', 'set', 'state']);
  function bestService(toks) {
    const st = toks.map(stem); let best = null, score = 0;
    svcIndex.forEach(x => {
      let sc = 0; st.forEach(t => { if (x.words.has(t)) sc += GENERIC.has(t) ? 0 : 2; });
      if (st.includes('icse') || st.includes('isc') || st.includes('cisce')) { if (/cisce|icse/i.test(x.s.t + x.s.b)) sc += 3; }
      if (st.includes('noc') && /noc/i.test(x.s.t)) sc += 3;
      if ((st.includes('essentiality') || st.includes('essentialit')) && /noc/i.test(x.s.t)) sc += 3;
      if (sc > score) { score = sc; best = x.s; }
    });
    return score >= 2 ? best : null;
  }
  function bestFaq(toks, min) {
    const st = toks.map(stem); let best = null, score = 0;
    faqIndex.forEach(x => {
      let sc = 0; st.forEach(t => { if (x.words.has(t)) sc += GENERIC.has(t) ? .5 : 2; else if (x.all.has(t) && !GENERIC.has(t)) sc += .4; });
      sc = sc / Math.sqrt(Math.max(3, x.words.size));
      if (sc > score) { score = sc; best = x.f; }
    });
    return score >= min ? best : null;
  }

  /* ---------- answers ---------- */
  const CH = { main: ['Services', 'How does it work?', 'Documents needed', 'Time & fees', 'Talk to an expert'], after: ['Talk to an expert', 'Check my readiness', 'Contact details'] };
  const svcCard = s => `<b>${esc(s.t)}</b> <span class="cb-tag">${esc(s.b)}</span><br>${esc(s.s)}` + (s.d.length ? list(s.d) : '') + `<span class="cb-meta"><i class="bi bi-clock"></i> Typical timeline: ${esc(s.tl)}</span>` + link(s.u, 'Open full details →');
  const A = {
    greet: () => [D.welcome, CH.main],
    services: () => ['Here is what we help schools with:' + '<div class="cb-list">' + D.services.map((s, i) => `<button type="button" data-say="${esc(s.t)}"><span>${i + 1}</span>${esc(s.t)}<small>${esc(s.tl)}</small></button>`).join('') + '</div>Tap any service to know more.', ['Talk to an expert']],
    process: () => ['Our affiliation journey has ' + D.process.length + ' steps:<ol>' + D.process.map(p => `<li><b>${esc(p[0])}</b> — ${esc(p[1])}</li>`).join('') + '</ol>', ['Documents needed', 'Time & fees', 'Talk to an expert']],
    docs: () => ['A school is usually application-ready when it has:' + list(D.docs) + 'Exact requirements depend on the board, level and your state. Try the ' + link(D.urls.checker, 'readiness checker') + ' for an instant score.', ['Check my readiness', 'Talk to an expert']],
    time: () => ['Typical timelines (once documents are ready):' + list(D.services.slice(0, 6).map(s => s.t + ' — ' + s.tl)) + 'Actual time depends on the application window, State NOC and inspection scheduling.', ['Fees', 'Talk to an expert']],
    fee: () => { const f = D.faqs.find(x => /charge|fee|cost/i.test(x.q)); return [(f ? esc(f.a) : 'Fees depend on the service, board, level and how ready the school already is.') + '<br><br>The first consultation is <b>free</b> — share your number and a consultant will give you a written, fixed-scope quote.', ['Talk to an expert', 'Services']]; },
    contact: () => [`<b>${esc(D.org)}</b><br><i class="bi bi-telephone"></i> ${link('tel:' + D.phone.replace(/[^0-9+]/g, ''), D.phone)}<br><i class="bi bi-envelope"></i> ${link('mailto:' + D.email, D.email)}<br><i class="bi bi-geo-alt"></i> ${esc(D.address)}<br><i class="bi bi-clock"></i> ${esc(D.timings)}<br><br>${link(D.whatsapp, 'Chat on WhatsApp →', true)}`, ['Talk to an expert', 'Services']],
    ready: () => ['Use our free ' + link(D.urls.checker, 'Readiness Checker') + ' — tick what your school already has and get a score out of 100 in seconds. You can then send the score to us for a free gap analysis.', ['Documents needed', 'Talk to an expert']],
    update: () => ['Latest circulars and deadline reminders are on our ' + link(D.urls.updates, 'Board Updates page') + '.', CH.after],
    thanks: () => ['Happy to help! Anything else you would like to know?', CH.main],
    bye: () => ['Thank you for visiting ' + esc(D.org) + '. All the best for your school! 🙏', ['Talk to an expert']],
    fallback: () => ['I am a simple assistant, so I may not have understood that. I can help with these topics — or connect you to a consultant who can answer anything.', CH.main]
  };

  /* ---------- UI ---------- */
  let lead = null, lastTopic = '', started = false;
  const scroll = () => { body.scrollTop = body.scrollHeight; };
  function addMsg(html, who) {
    const m = document.createElement('div'); m.className = 'cb-msg ' + who;
    if (who === 'user') m.textContent = html; else m.innerHTML = html;
    body.appendChild(m); scroll(); return m;
  }
  function setChips(arr) {
    chipsEl.innerHTML = '';
    (arr || []).forEach(c => { const b = document.createElement('button'); b.type = 'button'; b.textContent = c; b.dataset.say = c; chipsEl.appendChild(b); });
  }
  function botSay(html, chips, delay) {
    setChips([]);
    const t = document.createElement('div'); t.className = 'cb-msg bot cb-typing'; t.innerHTML = '<i></i><i></i><i></i>'; body.appendChild(t); scroll();
    setTimeout(() => { t.remove(); const m = addMsg(html, 'bot'); setChips(chips); body.scrollTop = Math.max(0, m.offsetTop - body.offsetTop - 10); }, delay == null ? 450 + Math.min(700, html.length * 2) : delay);
  }
  const reply = key => { const r = A[key](); botSay(r[0], r[1]); };

  function startLead() { lead = { step: 'name' }; botSay('Sure — a senior consultant will call you back. May I know your <b>name</b>?', ['Cancel']); }
  async function handleLead(text) {
    if (/^(cancel|stop|nahi|no|exit)$/i.test(text.trim())) { lead = null; return botSay('No problem — cancelled. What else can I help with?', CH.main); }
    if (lead.step === 'name') {
      if (text.trim().length < 2 || /\d{5,}/.test(text)) return botSay('Please type your name.', ['Cancel']);
      lead.name = text.trim().slice(0, 120); lead.step = 'phone';
      return botSay('Thank you, ' + esc(lead.name.split(' ')[0]) + '. Your <b>mobile number</b>?', ['Cancel']);
    }
    const phone = text.replace(/[^0-9+]/g, '');
    if (phone.replace(/\D/g, '').length < 10 || phone.length > 15) return botSay('That does not look like a valid mobile number. Please type a 10-digit number.', ['Cancel']);
    const fd = new FormData(); fd.append('_csrf', D.csrf); fd.append('name', lead.name); fd.append('phone', phone); fd.append('topic', lastTopic);
    const l = lead; lead = null;
    try {
      const r = await fetch(D.urls.lead, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const d = await r.json();
      if (d.ok) botSay('✅ Done, ' + esc(l.name.split(' ')[0]) + '! Your request is registered' + (d.ref ? ' (Ref <b>' + esc(d.ref) + '</b>)' : '') + '. Our consultant will call you within one working day.', ['Services', 'Contact details']);
      else botSay(esc(d.message) + ' You can also reach us directly: ' + link('tel:' + D.phone.replace(/[^0-9+]/g, ''), D.phone), CH.after);
    } catch (e) { botSay('I could not save that right now. Please call us on ' + link('tel:' + D.phone.replace(/[^0-9+]/g, ''), D.phone) + ' or use the ' + link(D.urls.contact, 'contact form') + '.', CH.after); }
  }

  function answer(text) {
    const toks = tokens(text), n = norm(text);
    if (!toks.length && !n) return reply('fallback');
    // exact chip phrases
    const chip = { 'services': 'services', 'how does it work': 'process', 'documents needed': 'docs', 'time fees': 'time', 'fees': 'fee', 'contact details': 'contact', 'check my readiness': 'ready' }[n];
    if (n === 'talk to an expert') return startLead();
    if (chip) return reply(chip);
    lastTopic = text.slice(0, 300);
    if (has(toks, 'callback')) return startLead();
    const svc = bestService(toks);
    if (svc && !has(toks, 'fee') && !(has(toks, 'time') && toks.length <= 2)) return botSay(svcCard(svc), ['Talk to an expert', 'Documents needed', 'Services']);
    const sayFaq = f => botSay('<b>' + esc(f.q) + '</b><br>' + esc(f.a).replace(/\n/g, '<br>'), CH.after);
    const strong = bestFaq(toks, 1.6);
    if (strong) return sayFaq(strong);
    if (has(toks, 'fee')) return reply('fee');
    if (has(toks, 'docs') || has(toks, 'land')) return reply('docs');
    if (has(toks, 'time')) return reply('time');
    if (has(toks, 'process')) return reply('process');
    if (has(toks, 'contact')) return reply('contact');
    if (has(toks, 'ready')) return reply('ready');
    if (has(toks, 'update')) return reply('update');
    if (svc) return botSay(svcCard(svc), ['Talk to an expert', 'Services']);
    if (has(toks, 'services')) return reply('services');
    const weak = bestFaq(toks, 1.1);
    if (weak) return sayFaq(weak);
    if (has(toks, 'greet')) return reply('greet');
    if (has(toks, 'thanks')) return reply('thanks');
    if (has(toks, 'bye')) return reply('bye');
    reply('fallback');
  }

  function send(text) {
    text = (text || '').trim(); if (!text) return;
    addMsg(text, 'user'); input.value = '';
    if (lead) handleLead(text); else answer(text);
  }
  function open(v) {
    panel.classList.toggle('open', v); launch.classList.toggle('open', v);
    panel.setAttribute('aria-hidden', v ? 'false' : 'true'); launch.setAttribute('aria-expanded', v ? 'true' : 'false');
    if (v) { if (!started) { started = true; botSay(D.welcome, CH.main, 350); } if (window.matchMedia('(hover:hover)').matches) setTimeout(() => input.focus(), 250); }
  }
  launch.addEventListener('click', () => open(!panel.classList.contains('open')));
  $('cbClose').addEventListener('click', () => open(false));
  $('cbReset').addEventListener('click', () => { body.innerHTML = ''; lead = null; lastTopic = ''; botSay(D.welcome, CH.main, 250); });
  form.addEventListener('submit', e => { e.preventDefault(); send(input.value); });
  panel.addEventListener('click', e => { const b = e.target.closest('[data-say]'); if (b) send(b.dataset.say); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && panel.classList.contains('open')) open(false); });
  // keep page from scrolling (Lenis) while the pointer is inside the chat
  panel.setAttribute('data-lenis-prevent', '');
  window.hefChat = { open: () => open(true), send };
})();
