</main>
<footer class="site-footer">
  <div class="container position-relative">
    <div class="foot-cta reveal-up">
      <div><span class="eyebrow light">Let's talk</span><h2>Planning affiliation for the next session?</h2><p>Book a free 30-minute consultation with a senior consultant.</p></div>
      <a href="<?= base_url('contact.php#consult') ?>" class="btn-x btn-gold btn-lg magnetic"><span>Book free consultation</span><i class="bi bi-arrow-up-right"></i></a>
    </div>
    <div class="row g-5 foot-cols">
      <div class="col-lg-4">
        <a class="brand light" href="<?= base_url('index.php') ?>"><img class="brand-mark brand-img" src="<?= asset('img/logo-badge.png') ?>" alt="" width="42" height="42"><span class="brand-text"><strong><?= e(setting('short_name')) ?></strong><small><?= e(setting('tagline')) ?></small></span></a>
        <p class="mt-3"><?= e(excerpt(setting('about_short'), 200)) ?></p>
        <div class="socials"><?php foreach (['facebook' => 'facebook', 'instagram' => 'instagram', 'linkedin' => 'linkedin', 'youtube' => 'youtube'] as $k => $ic): if (setting($k)): ?><a href="<?= e(setting($k)) ?>" target="_blank" rel="noopener" aria-label="<?= $k ?>"><i class="bi bi-<?= $ic ?>"></i></a><?php endif; endforeach; ?></div>
      </div>
      <div class="col-6 col-lg-2"><h4>Services</h4><ul><?php foreach (db_all('SELECT title, slug FROM services WHERE is_active=1 ORDER BY sort_order LIMIT 5') as $s): ?><li><a href="<?= e(base_url('service.php?s=' . $s['slug'])) ?>"><?= e($s['title']) ?></a></li><?php endforeach; ?></ul></div>
      <div class="col-6 col-lg-2"><h4>Company</h4><ul><li><a href="<?= base_url('about.php') ?>">About us</a></li><li><a href="<?= base_url('index.php#process') ?>">Our process</a></li><li><a href="<?= base_url('updates.php') ?>">Board updates</a></li><li><a href="<?= base_url('index.php#checker') ?>">Readiness checker</a></li><li><a href="<?= base_url('contact.php') ?>">Contact</a></li></ul></div>
      <div class="col-lg-4"><h4>Reach us</h4>
        <ul class="foot-contact"><li><i class="bi bi-geo-alt"></i><span><?= e(setting('address')) ?>, <?= e(setting('city')) ?>, <?= e(setting('state')) ?> <?= e(setting('pincode')) ?></span></li><li><i class="bi bi-telephone"></i><a href="<?= e(phone_link(setting('phone'))) ?>"><?= e(setting('phone')) ?></a></li><li><i class="bi bi-envelope"></i><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li><li><i class="bi bi-clock"></i><span><?= e(setting('timings')) ?></span></li></ul>
        <form class="news-form ajax-form" method="post" action="<?= base_url('newsletter.php') ?>"><?= csrf_field() ?><input type="email" name="email" required placeholder="Get board updates by email" aria-label="Email"><button aria-label="Subscribe"><i class="bi bi-send"></i></button><div class="form-result small w-100"></div></form>
      </div>
    </div>
    <div class="foot-bottom"><span>© <span data-year></span> <?= e(setting('name')) ?>. Independent consultancy — not affiliated with CBSE or CISCE.</span><a href="<?= base_url('admin/') ?>">Team login</a></div>
  </div>
</footer>
<?php include ROOT . '/includes/chatbot.php'; ?>
<a class="wa-fab" href="<?= e(wa_link(setting('whatsapp', setting('phone')), 'Hello, I need guidance on school affiliation.')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
<div class="scroll-progress"><i></i></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@11.1.4/swiper-bundle.min.js"></script>
<script src="<?= asset('js/site.js') . '?v=' . filemtime(ROOT . '/assets/js/site.js') ?>"></script>
<script src="<?= asset('js/chatbot.js') . '?v=' . filemtime(ROOT . '/assets/js/chatbot.js') ?>"></script>
</body>
</html>
