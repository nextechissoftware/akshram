<?php
require_once __DIR__ . '/includes/bootstrap.php';
$PAGE = ['key' => 'home', 'title' => 'Home'];
$services = db_all('SELECT * FROM services WHERE is_active=1 ORDER BY sort_order, id');
$tms = db_all('SELECT * FROM testimonials WHERE is_active=1 ORDER BY id');
$updates = db_all('SELECT * FROM updates WHERE is_active=1 ORDER BY publish_date DESC LIMIT 3');
$faqs = db_all('SELECT * FROM faqs ORDER BY sort_order, id');
$words = site_list('hero_words');
$process = site_list('process');
$boards = site_list('boards');
$captions = [['It starts as a plan.', 'Land, society and a clear feasibility check — the blueprint of your school.'], ['Documents give it walls.', 'Every certificate verified and filed, so nothing comes back as a deficiency.'], ['Inspection lights it up.', 'Labs, library, records and staff — ready before the committee arrives.'], ['Affiliation raises the flag.', 'Your school, recognised — and kept compliant year after year.']];
$alone = [['bi-question-circle', 'Guesswork about norms and bye-laws'], ['bi-envelope-exclamation', 'Deficiency letters and re-filing'], ['bi-emoji-dizzy', 'Inspection-day surprises'], ['bi-calendar-x', 'Missed windows and deadlines'], ['bi-hourglass-bottom', 'Months — sometimes years — lost']];
$withus = [['bi-clipboard2-check', 'Clear eligibility and land audit'], ['bi-folder-check', 'A complete, verified document file'], ['bi-search-heart', 'Mock inspection before the real one'], ['bi-bell', 'Deadline tracking and reminders'], ['bi-graph-up-arrow', 'A predictable, step-by-step timeline']];
include ROOT . '/includes/header.php';
?>
<div class="px-loader" id="pxLoader" aria-hidden="true"><div><img class="brand-mark brand-img" src="<?= asset('img/logo-badge.png') ?>" alt="" width="42" height="42"><b id="pxLoadNo">0</b></div></div>
<div class="px-grain" aria-hidden="true"></div>
<div class="px-cursor" id="pxCursor" aria-hidden="true"><span></span></div>
<nav class="fx-dots" aria-label="Sections">
  <?php foreach (['s-hero' => 'Welcome', 's-numbers' => 'Numbers', 's-services' => 'Services', 'process' => 'Journey', 's-compare' => 'Difference', 'checker' => 'Readiness', 's-stories' => 'Stories'] as $id => $l): ?><a href="#<?= $id ?>" data-dot="<?= $id ?>"><span><?= $l ?></span><i></i></a><?php endforeach; ?>
</nav>

<!-- ============ 1 · PHOTO HERO (sliced parallax) ============ -->
<section class="ph-hero" id="s-hero">
  <div class="ph-behind">
    <div class="container">
      <span class="eyebrow">Inside the journey</span>
      <h2>Schools that walked in with questions,<br>and walked out <em>affiliated.</em></h2>
      <div class="ph-stats">
        <?php foreach ([['stat_schools', '+', 'schools guided'], ['stat_success', '%', 'first-attempt success'], ['stat_states', '', 'states served'], ['stat_years', '+', 'years of experience']] as $s): ?>
        <div><b><span class="fx-count" data-target="<?= (int)setting($s[0]) ?>">0</span><?= $s[1] ?></b><small><?= e($s[2]) ?></small></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="ph-slices" aria-hidden="true"><?php for ($i = 0; $i < 6; $i++): ?><div class="ph-slice" style="--i:<?= $i ?>"><div style="background-image:url('<?= e(img_url(setting('hero_image'))) ?>')"></div></div><?php endfor; ?></div>
  <div class="ph-copy">
    <div class="container">
      <?php if (setting('hero_pill')): ?><span class="pill hero-in"><span class="dot"></span> <?= e(setting('hero_pill')) ?></span><?php endif; ?>
      <h1 class="split"><?= split_words(setting('hero_title')) ?></h1>
      <div class="rotator hero-in" aria-live="polite"><span class="rot-label">Expert help for</span><span class="rot-words"><?php foreach ($words as $i => $w): ?><b class="<?= $i ? '' : 'on' ?>"><?= e($w) ?></b><?php endforeach; ?></span></div>
      <p class="lead hero-in"><?= e(setting('hero_sub')) ?></p>
      <div class="hero-ctas hero-in"><a href="<?= base_url('contact.php#consult') ?>" class="btn-x btn-gold btn-lg magnetic"><span>Get free consultation</span><i class="bi bi-arrow-up-right"></i></a><a href="#checker" class="btn-x ph-btn-glass btn-lg"><i class="bi bi-ui-checks"></i><span>Check readiness</span></a></div>
    </div>
  </div>
  <div class="ph-scroll hero-in"><span></span>Scroll</div>
</section>

<!-- ============ 1b · PARALLAX COLLAGE ============ -->
<section class="sec ph-collage-sec">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-5">
        <span class="eyebrow">On the ground</span>
        <h2 class="title reveal-up">Real campuses. Real inspections. Real <em>results.</em></h2>
        <p class="muted reveal-up"><?= e(setting('mission')) ?></p>
        <div class="ph-mini reveal-up"><div><i class="bi bi-geo-alt"></i><b><?= e(setting('stat_states')) ?></b> states</div><div><i class="bi bi-buildings"></i><b><?= e(setting('stat_schools')) ?>+</b> schools</div></div>
        <a href="<?= base_url('about.php') ?>" class="link-x reveal-up">Meet the team <i class="bi bi-arrow-right"></i></a>
      </div>
      <div class="col-lg-7">
        <div class="ph-collage">
          <?php foreach ([['class2', 'students1', 'library2'], ['campus2', 'lab1', 'seminar'], ['graduation', 'class3', 'lecture1']] as $ci => $col): ?>
          <div class="ph-ccol" data-cspeed="<?= [-110, 90, -60][$ci] ?>"><?php foreach ($col as $im): ?><div class="ph-cimg"><img src="<?= asset('img/' . $im . '.jpg') ?>" alt="" loading="lazy"></div><?php endforeach; ?></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ 2 · VELOCITY MARQUEE ============ -->
<section class="px-marquee" aria-hidden="true">
  <div class="px-mrow" data-dir="1"><div><?php for ($r = 0; $r < 3; $r++) foreach ($boards as $b): ?><span><?= e($b) ?></span><i class="bi bi-asterisk"></i><?php endforeach; ?></div></div>
  <div class="px-mrow alt" data-dir="-1"><div><?php for ($r = 0; $r < 3; $r++) foreach (array_reverse($boards) as $b): ?><span><?= e($b) ?></span><i class="bi bi-asterisk"></i><?php endforeach; ?></div></div>
</section>

<!-- ============ 3 · ODOMETER NUMBERS ============ -->
<section class="sec px-numbers" id="s-numbers">
  <div class="container">
    <div class="row g-5 align-items-end mb-5">
      <div class="col-lg-7"><span class="eyebrow">Why schools trust us</span><h2 class="title reveal-up">Affiliation is a <em>process,</em> not a gamble. We make it predictable.</h2></div>
      <div class="col-lg-5"><p class="muted reveal-up"><?= e(setting('about_short')) ?></p></div>
    </div>
    <div class="px-odo-row">
      <?php foreach ([['stat_schools', '+', 'Schools guided to affiliation'], ['stat_success', '%', 'First-attempt success rate'], ['stat_states', '', 'States with active clients'], ['stat_years', '+', 'Years of experience']] as $s): ?>
      <div class="px-odo-cell"><div class="px-odo" data-target="<?= (int)setting($s[0]) ?>" data-suffix="<?= $s[1] ?>"><?= (int)setting($s[0]) . $s[1] ?></div><span><?= e($s[2]) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ 3b · PARALLAX BAND ============ -->
<section class="ph-band">
  <div class="ph-band-img" style="background-image:url('<?= asset('img/auditorium.jpg') ?>')"></div>
  <div class="container"><div class="ph-band-card reveal-up"><i class="bi bi-quote"></i><p>The day the affiliation letter arrives, a school stops being a plan and becomes an <em>institution.</em></p><span>— <?= e(setting('founder_name')) ?>, <?= e(setting('founder_role')) ?></span></div></div>
</section>

<!-- ============ 4 · SERVICES: 3D RING ============ -->
<section class="px-ring-sec" id="s-services">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-5">
        <span class="eyebrow">Services</span>
        <h2 class="title">Everything to get — and stay — <em>affiliated</em></h2>
        <div class="px-info" id="pxInfo">
          <?php foreach ($services as $i => $s): ?>
          <div class="px-info-item <?= $i ? '' : 'on' ?>">
            <div class="d-flex gap-2 align-items-center mb-2"><span class="px-info-no"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span><span class="sk-board"><?= e($s['board']) ?></span><span class="sk-time"><i class="bi bi-clock"></i> <?= e($s['timeline']) ?></span></div>
            <h3><?= e($s['title']) ?></h3><p><?= e($s['summary']) ?></p>
            <ul><?php foreach (array_slice(array_filter(array_map('trim', explode("\n", (string)$s['deliverables']))), 0, 3) as $d): ?><li><i class="bi bi-check2"></i><?= e($d) ?></li><?php endforeach; ?></ul>
            <a class="btn-x btn-dark" href="<?= e(base_url('service.php?s=' . $s['slug'])) ?>"><span>View service</span><i class="bi bi-arrow-up-right"></i></a>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="px-ring-bar"><i id="pxRingBar"></i></div>
      </div>
      <div class="col-lg-7">
        <div class="px-ring-stage"><div class="px-ring" id="pxRing" style="--n:<?= count($services) ?>">
          <?php foreach ($services as $i => $s): ?>
          <a class="px-rcard" style="--i:<?= $i ?>" href="<?= e(base_url('service.php?s=' . $s['slug'])) ?>" data-cursor="Open">
            <div class="px-rimg" style="background-image:url('<?= e(img_url($s['image'])) ?>')"></div>
            <div class="px-rb"><span class="px-ric"><i class="bi <?= e($s['icon']) ?>"></i></span><strong><?= e($s['title']) ?></strong><small><?= e($s['timeline']) ?></small><p><?= e(excerpt($s['summary'], 90)) ?></p></div>
          </a>
          <?php endforeach; ?>
        </div></div>
      </div>
    </div>
  </div>
</section>

<!-- ============ 5 · JOURNEY PATH ============ -->
<section class="sec px-journey" id="process">
  <div class="container">
    <div class="text-center mb-5"><span class="eyebrow center">How it works</span><h2 class="title reveal-up">Follow the road from <em>idea</em> to affiliation letter</h2></div>
    <div class="px-road" id="pxRoad">
      <svg class="px-road-svg" aria-hidden="true"><path class="px-road-bg"/><path class="px-road-fg"/></svg>
      <div class="px-marker" id="pxMarker"><i class="bi bi-mortarboard-fill"></i></div>
      <?php foreach ($process as $i => $p): ?>
      <div class="px-stop <?= $i % 2 ? 'right' : 'left' ?>"><span class="px-node"><?= $i + 1 ?></span><div class="px-stop-card"><span class="tl-ic"><i class="bi <?= e($p[0]) ?>"></i></span><small>Step 0<?= $i + 1 ?></small><h3><?= e($p[1]) ?></h3><p><?= e($p[2]) ?></p></div></div>
      <?php endforeach; ?>
      <div class="px-finish"><i class="bi bi-flag-fill"></i> Affiliated</div>
    </div>
  </div>
</section>

<!-- ============ 6 · COMPARE SLIDER ============ -->
<section class="sec sec-soft px-compare-sec" id="s-compare">
  <div class="container">
    <div class="text-center mb-5"><span class="eyebrow center">The difference</span><h2 class="title reveal-up">On your own <em>vs</em> with us</h2><p class="muted reveal-up">Drag the handle to compare.</p></div>
    <div class="px-compare reveal-up" id="pxCompare" style="--pos:50%">
      <div class="px-side px-alone"><h3><i class="bi bi-cloud-drizzle"></i> On your own</h3><ul><?php foreach ($alone as $a): ?><li><i class="bi <?= $a[0] ?>"></i><?= e($a[1]) ?></li><?php endforeach; ?></ul></div>
      <div class="px-side px-withus"><h3><i class="bi bi-sun"></i> With <?= e(setting('short_name')) ?></h3><ul><?php foreach ($withus as $a): ?><li><i class="bi <?= $a[0] ?>"></i><?= e($a[1]) ?></li><?php endforeach; ?></ul></div>
      <div class="px-handle" aria-hidden="true"><span><i class="bi bi-chevron-left"></i><i class="bi bi-chevron-right"></i></span></div>
      <input type="range" min="0" max="100" value="50" aria-label="Compare: on your own versus with us" id="pxRange">
    </div>
  </div>
</section>

<!-- ============ READINESS CHECKER ============ -->
<section class="sec" id="checker">
  <div class="container">
    <div class="checker-box">
      <div class="row g-5 align-items-center">
        <div class="col-lg-7">
          <span class="eyebrow">Free tool</span>
          <h2 class="title reveal-up">How ready is your school for <em>affiliation?</em></h2>
          <p class="muted reveal-up">Tick what your school already has. Get an instant readiness score — then send it to us for a free gap analysis.</p>
          <div class="check-list-x">
            <?php foreach (site_list('readiness') as $r): ?>
            <label class="chk reveal-up"><input type="checkbox" data-w="<?= (int)$r[1] ?>"><span class="box"><i class="bi bi-check-lg"></i></span><span><?= e($r[0]) ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="score-card reveal-up">
            <div class="score-ring"><svg viewBox="0 0 120 120"><circle cx="60" cy="60" r="52" class="bg"/><circle cx="60" cy="60" r="52" class="fg" id="scoreArc"/></svg><div><b id="scoreVal">0</b><small>% ready</small></div></div>
            <h3 id="scoreTitle">Let's find out</h3>
            <p id="scoreText">Start ticking the items on the left.</p>
            <a href="<?= base_url('contact.php#consult') ?>" id="scoreCta" class="btn-x btn-dark w-100 justify-content-center"><span>Get my free gap analysis</span><i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ 8 · TESTIMONIAL WALL ============ -->
<section class="sec sec-soft px-wall-sec" id="s-stories">
  <div class="container">
    <div class="text-center mb-5"><span class="eyebrow center">Success stories</span><h2 class="title reveal-up">School leaders who <em>made it</em></h2></div>
    <div class="px-wall">
      <?php $cols = [[], [], []]; $all = array_merge($tms, $tms, $tms); foreach ($all as $i => $t) $cols[$i % 3][] = $t; foreach ($cols as $ci => $col): ?>
      <div class="px-wcol" data-wspeed="<?= [-90, 70, -50][$ci] ?>">
        <?php foreach ($col as $t): ?>
        <figure class="tm-card"><i class="bi bi-quote tm-q"></i><blockquote><?= e($t['message']) ?></blockquote><figcaption><?php if ($t['photo']): ?><img src="<?= e(img_url($t['photo'])) ?>" alt="" loading="lazy"><?php else: ?><span class="ini"><?= e(initials($t['name'])) ?></span><?php endif; ?><div><strong><?= e($t['name']) ?></strong><small><?= e($t['role']) ?>, <?= e($t['school']) ?></small></div></figcaption></figure>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ UPDATES + FAQ ============ -->
<section class="sec">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-5">
        <span class="eyebrow">Board updates</span>
        <h2 class="title reveal-up">Stay ahead of <em>deadlines</em></h2>
        <div class="upd-list">
          <?php foreach ($updates as $u): ?>
          <a class="upd reveal-up" href="<?= base_url('updates.php#u' . $u['id']) ?>"><span class="upd-cat"><?= e($u['category']) ?></span><strong><?= e($u['title']) ?></strong><small><?= fmt_date($u['publish_date']) ?></small><i class="bi bi-arrow-up-right"></i></a>
          <?php endforeach; ?>
        </div>
        <a href="<?= base_url('updates.php') ?>" class="link-x mt-3 d-inline-flex">All updates <i class="bi bi-arrow-right"></i></a>
      </div>
      <div class="col-lg-7">
        <span class="eyebrow">FAQ</span>
        <h2 class="title reveal-up">Questions founders <em>ask us</em></h2>
        <div class="accordion faq" id="faq">
          <?php foreach ($faqs as $i => $f): ?>
          <div class="accordion-item reveal-up"><h3 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#f<?= $f['id'] ?>"><?= e($f['question']) ?></button></h3>
            <div id="f<?= $f['id'] ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faq"><div class="accordion-body"><?= nl2br(e($f['answer'])) ?></div></div></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<!-- ============ 10 · BIG FILL CTA ============ -->
<section class="px-final">
  <div class="container text-center">
    <p class="px-fill" id="pxFill">Let's get your<br>school affiliated.</p>
    <a href="<?= base_url('contact.php#consult') ?>" class="btn-x btn-gold btn-lg magnetic"><span>Book a free consultation</span><i class="bi bi-arrow-up-right"></i></a>
    <button type="button" class="btn-x btn-line btn-lg ms-2" onclick="window.hefChat&&hefChat.open()"><i class="bi bi-chat-dots"></i><span>Ask the assistant</span></button>
  </div>
</section>
<?php include ROOT . '/includes/footer.php';
