  </div>
  <footer class="admin-foot"><span>© <?= date('Y') ?> <?= e(setting('name')) ?></span><span>Admin Console · press <kbd>Ctrl</kbd>/<kbd>⌘</kbd> + <kbd>K</kbd> to jump anywhere</span></footer>
</div>
<div class="side-backdrop" onclick="document.body.classList.remove('side-open')"></div>

<div class="palette" id="palette" aria-hidden="true">
  <div class="pl-box" role="dialog" aria-label="Quick jump">
    <div class="pl-input"><i class="bi bi-search"></i><input id="plInput" placeholder="Jump to a page… (e.g. notices, settings)" autocomplete="off"><kbd>Esc</kbd></div>
    <div class="pl-list" id="plList"></div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
  // confirm dialogs
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) { if (!confirm(el.dataset.confirm)) e.preventDefault(); });
  });
  // image previews
  document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var img = document.getElementById(inp.dataset.preview);
      if (img && inp.files[0] && inp.files[0].type.indexOf('image') === 0) { img.src = URL.createObjectURL(inp.files[0]); img.classList.remove('d-none'); var ic = img.parentElement.querySelector('.bi-image'); if (ic) ic.remove(); }
    });
  });
  // icon previews
  document.querySelectorAll('[data-icon-input]').forEach(function (inp) {
    var prev = document.getElementById(inp.dataset.iconInput);
    inp.addEventListener('input', function () { prev.className = 'bi ' + inp.value; });
  });
  // animated counters
  document.querySelectorAll('[data-count]').forEach(function (el) {
    var t = +el.dataset.count || 0, s = performance.now();
    (function step(n) { var p = Math.min((n - s) / 1100, 1); el.textContent = Math.round(t * (1 - Math.pow(1 - p, 3))).toLocaleString('en-IN'); if (p < 1) requestAnimationFrame(step); })(s);
  });
  // auto-dismiss success alerts
  setTimeout(function () { document.querySelectorAll('.content > .alert-success').forEach(function (a) { a.classList.remove('show'); setTimeout(function () { a.remove(); }, 300); }); }, 6000);

  // theme + collapse
  window.admToggleTheme = function () {
    var r = document.documentElement, t = r.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    r.setAttribute('data-bs-theme', t); try { localStorage.setItem('adm-theme', t); } catch (e) {}
  };
  window.admToggleCollapse = function () {
    var c = document.documentElement.classList.toggle('side-collapsed'); try { localStorage.setItem('adm-collapsed', c ? '1' : '0'); } catch (e) {}
  };

  // command palette
  var data = []; try { data = JSON.parse(document.getElementById('admPaletteData').textContent); } catch (e) {}
  var pal = document.getElementById('palette'), input = document.getElementById('plInput'), list = document.getElementById('plList'), sel = 0, shown = [];
  function render() {
    var q = input.value.trim().toLowerCase();
    shown = data.filter(function (d) { return !q || (d.t + ' ' + d.g).toLowerCase().indexOf(q) > -1; });
    if (sel >= shown.length) sel = 0;
    list.innerHTML = shown.length ? shown.map(function (d, i) {
      return '<a href="' + d.u + '" class="pl-item' + (i === sel ? ' on' : '') + '"><i class="bi ' + d.i + '"></i><span>' + d.t.replace(/</g, '&lt;') + '</span><small>' + d.g + '</small></a>';
    }).join('') : '<div class="pl-empty">No matching page</div>';
  }
  window.admPalette = function (open) {
    pal.classList.toggle('open', open); pal.setAttribute('aria-hidden', open ? 'false' : 'true');
    if (open) { input.value = ''; sel = 0; render(); setTimeout(function () { input.focus(); }, 30); }
  };
  input.addEventListener('input', function () { sel = 0; render(); });
  input.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown') { sel = Math.min(sel + 1, shown.length - 1); render(); e.preventDefault(); }
    if (e.key === 'ArrowUp') { sel = Math.max(sel - 1, 0); render(); e.preventDefault(); }
    if (e.key === 'Enter' && shown[sel]) { location.href = shown[sel].u; }
  });
  pal.addEventListener('click', function (e) { if (e.target === pal) admPalette(false); });
  document.addEventListener('keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); admPalette(!pal.classList.contains('open')); }
    if (e.key === 'Escape' && pal.classList.contains('open')) admPalette(false);
  });
})();
</script>
</body>
</html>
