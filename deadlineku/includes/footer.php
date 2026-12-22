</main>
<footer class="foot">DeadlineKu &copy; <?= date('Y') ?> - Catat tugas, jangan lewat deadline.</footer>
<script>
(function () {
  var btn = document.getElementById('themeToggle');
  if (!btn) return;
  var root = document.documentElement;

  function syncBtn(theme) {
    var isDark = theme === 'dark';
    btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    btn.setAttribute('aria-label', isDark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap');
    btn.setAttribute('title', isDark ? 'Mode Terang' : 'Mode Gelap');
  }

  var initial = root.getAttribute('data-theme') || 'light';
  syncBtn(initial);

  btn.addEventListener('click', function () {
    var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    try { localStorage.setItem('deadlineku_theme', next); } catch (e) {}
    syncBtn(next);
  });
})();
</script>
<script>
(function () {
  var canvas = document.getElementById('bgOrnaments');
  if (!canvas || !canvas.getContext) return;
  var ctx = canvas.getContext('2d');
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var w = 0, h = 0, dpr = 1;
  var mouse = { x: -9999, y: -9999 };
  var orbs = [];
  var particles = [];

  function initScene() {
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    w = window.innerWidth;
    h = window.innerHeight;
    canvas.width = Math.floor(w * dpr);
    canvas.height = Math.floor(h * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    orbs = [
      { x: w * 0.16, y: h * 0.24, r: Math.max(140, w * 0.16), vx: 0.18, vy: 0.12 },
      { x: w * 0.82, y: h * 0.72, r: Math.max(160, w * 0.18), vx: -0.14, vy: -0.16 },
      { x: w * 0.55, y: h * 0.18, r: Math.max(110, w * 0.12), vx: -0.1, vy: 0.14 }
    ];

    var count = w < 640 ? 22 : 38;
    particles = [];
    for (var i = 0; i < count; i++) {
      particles.push({
        x: Math.random() * w,
        y: Math.random() * h,
        r: 1.2 + Math.random() * 2.2,
        vx: (Math.random() - 0.5) * 0.38,
        vy: (Math.random() - 0.5) * 0.38,
        a: 0.25 + Math.random() * 0.5
      });
    }
  }

  function palette() {
    var dark = document.documentElement.getAttribute('data-theme') === 'dark';
    return dark
      ? {
          orbA: 'rgba(14, 165, 233, 0.14)',
          orbB: 'rgba(6, 182, 212, 0.10)',
          dot: '56, 189, 248',
          line: '56, 189, 248',
          lineAlpha: 0.14
        }
      : {
          orbA: 'rgba(56, 189, 248, 0.16)',
          orbB: 'rgba(59, 130, 246, 0.11)',
          dot: '37, 99, 235',
          line: '59, 130, 246',
          lineAlpha: 0.11
        };
  }

  function draw() {
    ctx.clearRect(0, 0, w, h);
    var p = palette();

    for (var i = 0; i < orbs.length; i++) {
      var o = orbs[i];
      if (!reduceMotion) {
        o.x += o.vx;
        o.y += o.vy;
        if (o.x < -o.r * 0.4 || o.x > w + o.r * 0.4) o.vx *= -1;
        if (o.y < -o.r * 0.4 || o.y > h + o.r * 0.4) o.vy *= -1;
      }
      var g = ctx.createRadialGradient(o.x, o.y, 0, o.x, o.y, o.r);
      g.addColorStop(0, i % 2 === 0 ? p.orbA : p.orbB);
      g.addColorStop(1, 'transparent');
      ctx.fillStyle = g;
      ctx.beginPath();
      ctx.arc(o.x, o.y, o.r, 0, Math.PI * 2);
      ctx.fill();
    }

    for (var j = 0; j < particles.length; j++) {
      var pt = particles[j];
      if (!reduceMotion) {
        pt.x += pt.vx;
        pt.y += pt.vy;
        if (pt.x < 0) pt.x = w;
        if (pt.x > w) pt.x = 0;
        if (pt.y < 0) pt.y = h;
        if (pt.y > h) pt.y = 0;
      }

      ctx.fillStyle = 'rgba(' + p.dot + ', ' + pt.a + ')';
      ctx.beginPath();
      ctx.arc(pt.x, pt.y, pt.r, 0, Math.PI * 2);
      ctx.fill();

      for (var k = j + 1; k < particles.length; k++) {
        var pt2 = particles[k];
        var dx = pt.x - pt2.x;
        var dy = pt.y - pt2.y;
        var dist = dx * dx + dy * dy;
        if (dist < 14400) {
          var alpha = (1 - Math.sqrt(dist) / 120) * p.lineAlpha;
          ctx.strokeStyle = 'rgba(' + p.line + ', ' + alpha.toFixed(3) + ')';
          ctx.lineWidth = 1;
          ctx.beginPath();
          ctx.moveTo(pt.x, pt.y);
          ctx.lineTo(pt2.x, pt2.y);
          ctx.stroke();
        }
      }

      var mdx = pt.x - mouse.x;
      var mdy = pt.y - mouse.y;
      var mdist = mdx * mdx + mdy * mdy;
      if (mdist < 22500) {
        var malpha = (1 - Math.sqrt(mdist) / 150) * (p.lineAlpha * 1.6);
        ctx.strokeStyle = 'rgba(' + p.line + ', ' + malpha.toFixed(3) + ')';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(pt.x, pt.y);
        ctx.lineTo(mouse.x, mouse.y);
        ctx.stroke();
      }
    }
  }

  var rafId = 0;
  function loop() {
    if (!document.hidden) draw();
    if (!reduceMotion) rafId = window.requestAnimationFrame(loop);
  }

  initScene();
  if (reduceMotion) {
    draw();
  } else {
    rafId = window.requestAnimationFrame(loop);
  }

  window.addEventListener('resize', function () {
    initScene();
    if (reduceMotion) draw();
  });
  window.addEventListener('mousemove', function (e) {
    mouse.x = e.clientX;
    mouse.y = e.clientY;
  }, { passive: true });
  window.addEventListener('mouseleave', function () {
    mouse.x = -9999;
    mouse.y = -9999;
  });
})();
</script>
<?php if (!empty($u)): ?>
<script>
(function () {
  var box = document.getElementById('notifBox');
  var btn = document.getElementById('notifBtn');
  var panel = document.getElementById('notifPanel');
  if (!box || !btn || !panel) return;

  function setOpen(open) {
    panel.hidden = !open;
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  btn.addEventListener('click', function (e) {
    e.stopPropagation();
    setOpen(panel.hidden);
  });

  document.addEventListener('click', function (e) {
    if (!panel.hidden && !box.contains(e.target)) {
      setOpen(false);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !panel.hidden) {
      setOpen(false);
      btn.focus();
    }
  });
})();
</script>
<?php endif; ?>
</body>
</html>
