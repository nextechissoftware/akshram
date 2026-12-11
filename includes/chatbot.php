<?php
/* Static (rule-based) chatbot — no API key. Answers come from Services, FAQs, process steps and contact settings. */
$__bot = [
    'name' => setting('bot_name', 'Vidya'),
    'welcome' => setting('bot_welcome', 'Namaste! I am the ' . setting('short_name') . ' assistant. Ask me about CBSE / CISCE affiliation, documents, timelines or fees.'),
    'org' => setting('name'),
    'phone' => setting('phone'), 'email' => setting('email'), 'timings' => setting('timings'),
    'address' => setting('address') . ', ' . setting('city') . ', ' . setting('state') . ' ' . setting('pincode'),
    'whatsapp' => wa_link(setting('whatsapp', setting('phone')), 'Hello, I need guidance on school affiliation.'),
    'urls' => ['contact' => base_url('contact.php#consult'), 'services' => base_url('services.php'), 'checker' => base_url('index.php#checker'), 'updates' => base_url('updates.php'), 'lead' => base_url('chatbot-lead.php')],
    'services' => array_map(function ($s) { return ['t' => $s['title'], 'b' => $s['board'], 's' => $s['summary'], 'tl' => $s['timeline'], 'u' => base_url('service.php?s=' . $s['slug']), 'd' => array_slice(array_values(array_filter(array_map('trim', explode("\n", (string)$s['deliverables'])))), 0, 4)]; }, db_all('SELECT * FROM services WHERE is_active=1 ORDER BY sort_order, id')),
    'faqs' => array_map(function ($f) { return ['q' => $f['question'], 'a' => $f['answer']]; }, db_all('SELECT question, answer FROM faqs ORDER BY sort_order, id')),
    'process' => array_map(function ($p) { return [$p[1], $p[2]]; }, site_list('process')),
    'docs' => array_map(function ($r) { return $r[0]; }, site_list('readiness')),
    'csrf' => csrf_token(),
];
?>
<button class="cb-launch" id="cbLaunch" type="button" aria-label="Open chat assistant" aria-expanded="false"><i class="bi bi-chat-dots-fill"></i><i class="bi bi-x-lg"></i><span class="cb-ping"></span></button>
<section class="cb-panel" id="cbPanel" role="dialog" aria-label="Chat assistant" aria-hidden="true">
  <header class="cb-head">
    <span class="cb-av"><i class="bi bi-mortarboard-fill"></i></span>
    <div><strong><?= e($__bot['name']) ?></strong><small><i></i> Affiliation assistant · instant answers</small></div>
    <button type="button" class="cb-reset" id="cbReset" title="Start over" aria-label="Start over"><i class="bi bi-arrow-counterclockwise"></i></button>
    <button type="button" class="cb-close" id="cbClose" aria-label="Close chat"><i class="bi bi-dash-lg"></i></button>
  </header>
  <div class="cb-body" id="cbBody" aria-live="polite"></div>
  <div class="cb-chips" id="cbChips"></div>
  <form class="cb-form" id="cbForm" autocomplete="off">
    <input id="cbInput" type="text" maxlength="300" placeholder="Type your question…" aria-label="Your message">
    <button aria-label="Send"><i class="bi bi-send-fill"></i></button>
  </form>
  <div class="cb-foot">Automated assistant · general guidance only, not official board advice</div>
</section>
<script type="application/json" id="cbData"><?= json_encode($__bot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
