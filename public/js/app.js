/* Bank Mini Sekolah — interaksi & animasi (GSAP) */
(function () {
  'use strict';

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var hasG = function () { return typeof window.gsap !== 'undefined' && !reduce; };
  var root = document.documentElement;
  var rp = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
  var esc = function (t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; };

  /* Angka ringkas: 12.540.000 -> {int:'12', dec:',54 jt'} */
  function pecah(n) {
    var a = Math.abs(n), s = n < 0 ? '-' : '';
    if (a >= 1e9) return { i: s + Math.floor(a / 1e9).toLocaleString('id-ID'), d: ',' + (a / 1e9).toFixed(2).split('.')[1] + ' M' };
    if (a >= 1e6) return { i: s + Math.floor(a / 1e6).toLocaleString('id-ID'), d: ',' + (a / 1e6).toFixed(2).split('.')[1] + ' jt' };
    return { i: s + Math.round(a).toLocaleString('id-ID'), d: '' };
  }
  /* Angka penuh dengan ribuan terakhir dibuat pudar: 12.540.000 -> '12.540' + '.000' */
  function pecahPenuh(n) {
    var s = Math.round(n).toLocaleString('id-ID'), k = s.lastIndexOf('.');
    return k > 0 ? { i: s.slice(0, k), d: s.slice(k) } : { i: s, d: '' };
  }
  window.BMS = { rp: rp, hasG: hasG, pecah: pecah, pecahPenuh: pecahPenuh, esc: esc };

  /* ---------- Tema ---------- */
  function themeIcons() {
    var dark = root.getAttribute('data-bs-theme') === 'dark';
    $$('[data-theme-toggle] i.bi').forEach(function (i) { i.className = dark ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill'; });
  }
  function setTheme(t) {
    root.setAttribute('data-bs-theme', t);
    try { localStorage.setItem('bms-theme', t); } catch (e) {}
    themeIcons();
    document.dispatchEvent(new CustomEvent('themechange', { detail: t }));
  }
  $$('[data-theme-toggle]').forEach(function (b) {
    b.addEventListener('click', function (e) {
      e.preventDefault();
      setTheme(root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark');
    });
  });
  themeIcons();

  /* ---------- Sidebar ---------- */
  var sb = $('.side'), bd = $('.sidebar-backdrop');
  function toggleSidebar(open) {
    if (!sb) return;
    sb.classList.toggle('open', open);
    if (bd) bd.classList.toggle('show', open);
  }
  $$('[data-sidebar-toggle]').forEach(function (b) {
    b.addEventListener('click', function () { toggleSidebar(!sb.classList.contains('open')); });
  });
  if (bd) bd.addEventListener('click', function () { toggleSidebar(false); });

  $$('[data-compact-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var on = root.getAttribute('data-compact') === '1';
      root.setAttribute('data-compact', on ? '0' : '1');
      try { localStorage.setItem('bms-compact', on ? '0' : '1'); } catch (e) {}
    });
  });

  /* Grup menu yang bisa dilipat */
  $$('[data-grp]').forEach(function (h) {
    var body = document.getElementById(h.dataset.grp);
    if (!body) return;
    h.addEventListener('click', function () {
      var tutup = !h.classList.contains('closed');
      h.classList.toggle('closed', tutup);
      if (hasG()) {
        if (tutup) gsap.to(body, { height: 0, opacity: 0, duration: 0.3, ease: 'power2.inOut' });
        else gsap.fromTo(body, { height: 0, opacity: 0 }, { height: 'auto', opacity: 1, duration: 0.35, ease: 'power2.out' });
      } else {
        body.style.display = tutup ? 'none' : '';
      }
    });
  });

  /* ---------- Pencarian cepat di sidebar ---------- */
  $$('[data-spotlight]').forEach(function (form) {
    var input = $('input', form), list = $('.spot-list', form), timer = null;
    function tampil(items) {
      list.innerHTML = items.length ? items.map(function (n) {
        return '<a class="spot-item" href="' + form.dataset.show + '/' + n.id + '">' +
          '<span class="ava" style="--h:' + n.hue + ';width:34px;height:34px;font-size:.7rem">' + esc(n.inisial) + '</span>' +
          '<span><b>' + esc(n.nama_siswa) + '</b><small>' + esc(n.rekening) + ' · ' + esc(n.kelas) + ' ' + esc(n.jurusan) + '</small></span></a>';
      }).join('') : '<div class="spot-empty">Tidak ada nasabah yang cocok</div>';
      list.style.display = 'block';
    }
    input.addEventListener('input', function () {
      clearTimeout(timer);
      var q = input.value.trim();
      if (!q) { list.style.display = 'none'; return; }
      timer = setTimeout(function () {
        fetch(form.dataset.url + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })
          .then(function (r) { return r.json(); }).then(tampil).catch(function () {});
      }, 180);
    });
    document.addEventListener('click', function (e) { if (!form.contains(e.target)) list.style.display = 'none'; });
    input.addEventListener('keydown', function (e) { if (e.key === 'Escape') { list.style.display = 'none'; input.blur(); } });
  });

  /* ---------- Salam & tanggal sesuai jam perangkat ---------- */
  $$('[data-greet]').forEach(function (el) {
    var h = new Date().getHours();
    el.textContent = h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 18 ? 'Selamat sore' : 'Selamat malam';
  });
  $$('[data-today]').forEach(function (el) {
    el.textContent = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  });

  /* ---------- Angka berjalan ---------- */
  function renderAngka(el, n) {
    var pre = el.dataset.prefix || '', suf = el.dataset.suffix || '';
    if (el.dataset.compact) {
      var p = pecah(n);
      el.innerHTML = (el.dataset.cur ? '<span class="cur">' + el.dataset.cur + '</span>' : '') + p.i + (p.d ? '<span class="dec">' + p.d + '</span>' : '') + suf;
    } else {
      el.textContent = pre + Math.round(n).toLocaleString('id-ID') + suf;
    }
  }
  function countUp(el) {
    var end = +el.dataset.count || 0;
    if (!hasG()) { renderAngka(el, end); return; }
    var o = { v: 0 };
    gsap.to(o, { v: end, duration: 1.5, delay: 0.3, ease: 'power3.out', onUpdate: function () { renderAngka(el, o.v); } });
  }
  window.BMS.countUp = countUp;

  /* ---------- Animasi masuk ---------- */
  function intro() {
    if (!hasG()) { $$('[data-count]').forEach(countUp); return; }
    gsap.from('.shell', { y: 26, opacity: 0, duration: 0.8, ease: 'power3.out', clearProps: 'transform,opacity' });
    gsap.from('.side .brand, .side .nav-i, .side .search-box, .side .upgrade', { x: -18, opacity: 0, duration: 0.5, stagger: 0.04, delay: 0.1, ease: 'power2.out', clearProps: 'transform,opacity' });
    gsap.from('.pill', { y: -14, opacity: 0, duration: 0.5, stagger: 0.07, delay: 0.15, ease: 'power2.out', clearProps: 'transform,opacity' });
    gsap.from('.anim', { y: 26, opacity: 0, duration: 0.75, stagger: 0.09, delay: 0.2, ease: 'power3.out', clearProps: 'transform,opacity' });
    gsap.from('.table-x tbody tr', { y: 14, opacity: 0, duration: 0.45, stagger: 0.035, delay: 0.4, ease: 'power2.out', clearProps: 'transform,opacity' });
    gsap.from('.tx-item', { x: -16, opacity: 0, duration: 0.5, stagger: 0.07, delay: 0.6, ease: 'power2.out', clearProps: 'transform,opacity' });
    $$('[data-count]').forEach(countUp);
    $$('[data-bar]').forEach(function (b) {
      gsap.fromTo(b, { width: 0 }, { width: b.dataset.bar + '%', duration: 1.2, delay: 0.5, ease: 'power3.out' });
    });
  }

  /* ---------- Awan bergerak mengikuti kursor ---------- */
  function initParallax() {
    if (!hasG()) return;
    var clouds = $$('.sky .cloud'), sun = $('.sky .sun');
    var gerak = function (e) {
      var t = e.touches ? e.touches[0] : e;
      var x = t.clientX / window.innerWidth - 0.5, y = t.clientY / window.innerHeight - 0.5;
      clouds.forEach(function (c, i) {
        gsap.to(c, { x: -x * (22 + i * 14), y: -y * (10 + i * 6), duration: 1.6, ease: 'power2.out', overwrite: 'auto' });
      });
      if (sun) gsap.to(sun, { x: x * 30, y: y * 20, duration: 2, ease: 'power2.out', overwrite: 'auto' });
    };
    window.addEventListener('mousemove', gerak);
    window.addEventListener('touchmove', gerak, { passive: true });
  }

  /* ---------- Efek miring kartu & tombol magnet ---------- */
  function initTilt() {
    if (!hasG()) return;
    $$('.tilt').forEach(function (el) {
      el.addEventListener('mousemove', function (e) {
        var r = el.getBoundingClientRect();
        var x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
        gsap.to(el, { rotateY: x * 8, rotateX: -y * 8, y: -4, transformPerspective: 800, duration: 0.4, ease: 'power2.out' });
      });
      el.addEventListener('mouseleave', function () {
        gsap.to(el, { rotateX: 0, rotateY: 0, y: 0, duration: 0.7, ease: 'elastic.out(1,0.6)' });
      });
    });
    $$('.magnetic').forEach(function (el) {
      el.addEventListener('mousemove', function (e) {
        var r = el.getBoundingClientRect();
        gsap.to(el, { x: (e.clientX - r.left - r.width / 2) * 0.22, y: (e.clientY - r.top - r.height / 2) * 0.3, duration: 0.3, ease: 'power2.out' });
      });
      el.addEventListener('mouseleave', function () { gsap.to(el, { x: 0, y: 0, duration: 0.6, ease: 'elastic.out(1,0.5)' }); });
    });
  }

  /* ---------- Tooltip ringan: elemen dengan data-tip ---------- */
  var tip = document.createElement('div');
  tip.className = 'tip';
  document.body.appendChild(tip);
  document.addEventListener('mouseover', function (e) {
    var t = e.target.closest && e.target.closest('[data-tip]');
    if (!t) return;
    tip.textContent = t.dataset.tip;
    tip.classList.add('show');
    if (window.matchMedia && window.matchMedia('(hover: none)').matches) {
      clearTimeout(tip._t);
      tip._t = setTimeout(function () { tip.classList.remove('show'); }, 2400);
    }
  });
  document.addEventListener('mousemove', function (e) {
    if (!tip.classList.contains('show')) return;
    var w = tip.offsetWidth, x = Math.min(e.clientX + 14, window.innerWidth - w - 10);
    tip.style.left = Math.max(8, x) + 'px';
    tip.style.top = (e.clientY - 42) + 'px';
  });
  document.addEventListener('mouseout', function (e) {
    var t = e.target.closest && e.target.closest('[data-tip]');
    if (t && !(e.relatedTarget && t.contains(e.relatedTarget))) tip.classList.remove('show');
  });

  /* ---------- Ripple ---------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.btn, .btn-pill');
    if (!b || reduce) return;
    var r = b.getBoundingClientRect(), d = Math.max(r.width, r.height);
    var s = document.createElement('span');
    s.className = 'ripple';
    s.style.cssText = 'width:' + d + 'px;height:' + d + 'px;left:' + (e.clientX - r.left - d / 2) + 'px;top:' + (e.clientY - r.top - d / 2) + 'px';
    if (getComputedStyle(b).position === 'static') b.style.position = 'relative';
    b.style.overflow = 'hidden';
    b.appendChild(s);
    setTimeout(function () { s.remove(); }, 650);
  });

  /* ---------- Transisi antar halaman ---------- */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a || !hasG() || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
    var href = a.getAttribute('href');
    if (a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-no-transition') ||
        !href || href.charAt(0) === '#' || href.indexOf('javascript') === 0) return;
    var u = new URL(a.href, location.href);
    if (u.origin !== location.origin) return;
    e.preventDefault();
    gsap.to('.content', { opacity: 0, y: -10, duration: 0.18, ease: 'power1.in', onComplete: function () { location.href = a.href; } });
  });
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    if (hasG()) gsap.set('.content', { clearProps: 'all' });
    $$('button.is-loading').forEach(function (b) {
      b.classList.remove('is-loading'); b.disabled = false;
      var sp = $('.spinner-border', b); if (sp) sp.remove();
    });
  });

  /* ---------- Toast ---------- */
  function hideToast(el) {
    if (!el.isConnected) return;
    if (hasG()) gsap.to(el, { x: 60, opacity: 0, duration: 0.3, onComplete: function () { el.remove(); } });
    else el.remove();
  }
  function showToast(el) {
    if (hasG()) gsap.fromTo(el, { x: 70, opacity: 0 }, { x: 0, opacity: 1, duration: 0.55, ease: 'back.out(1.7)' });
    setTimeout(function () { hideToast(el); }, 5200);
    el.addEventListener('click', function () { hideToast(el); });
  }
  $$('[data-toast]').forEach(showToast);
  window.BMS.toast = function (msg, type) {
    var el = document.createElement('div');
    el.className = 'toast-x ' + (type || 'success');
    el.innerHTML = '<i class="bi ' + (type === 'error' ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill') + '"></i><span></span>';
    $('span', el).textContent = msg;
    $('#toastWrap').appendChild(el);
    showToast(el);
  };

  /* ---------- Konfirmasi (modal) ---------- */
  var mEl = $('#confirmModal'), pending = null;
  if (mEl && window.bootstrap) {
    var modal = new bootstrap.Modal(mEl);
    document.addEventListener('submit', function (e) {
      var f = e.target;
      if (!f.matches || !f.matches('[data-confirm]') || f.dataset.ok === '1') return;
      e.preventDefault();
      pending = f;
      $('#confirmText').textContent = f.dataset.confirm;
      $('#confirmTitle').textContent = f.dataset.title || 'Konfirmasi';
      modal.show();
    });
    $('#confirmYes').addEventListener('click', function () {
      if (!pending) return;
      pending.dataset.ok = '1';
      modal.hide();
      if (pending.requestSubmit) pending.requestSubmit(); else pending.submit();
    });
  }

  /* ---------- Input rupiah & nominal cepat ---------- */
  $$('[data-rupiah]').forEach(function (i) {
    var fmt = function () { var d = i.value.replace(/\D/g, ''); i.value = d ? (+d).toLocaleString('id-ID') : ''; };
    i.addEventListener('input', fmt);
    fmt();
  });
  $$('[data-nominal]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = $(b.dataset.target);
      if (!i) return;
      i.value = (+b.dataset.nominal).toLocaleString('id-ID');
      i.dispatchEvent(new Event('input', { bubbles: true }));
      i.focus();
    });
  });

  /* ---------- Submit: loading ---------- */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (e.defaultPrevented || !f.matches) return;
    $$('[data-rupiah]', f).forEach(function (i) { i.value = i.value.replace(/\D/g, ''); });
    if ((f.method || 'get').toLowerCase() === 'get') return;
    var b = $('button[type=submit]:not([data-no-loading])', f);
    if (b && !b.classList.contains('is-loading')) {
      b.classList.add('is-loading');
      b.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-2"></span>');
      setTimeout(function () { b.disabled = true; }, 0);
    }
  });

  /* ---------- Filter otomatis, salin, pintasan ---------- */
  $$('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () {
      var f = el.closest('form');
      if (f.requestSubmit) f.requestSubmit(); else f.submit();
    });
  });
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-copy]');
    if (!c) return;
    var teks = c.dataset.copy;
    var selesai = function () { window.BMS.toast('No. rekening ' + (c.dataset.label || teks) + ' disalin'); };
    if (navigator.clipboard) navigator.clipboard.writeText(teks).then(selesai); else selesai();
  });
  document.addEventListener('keydown', function (e) {
    var tag = (e.target.tagName || '').toLowerCase();
    var mengetik = tag === 'input' || tag === 'textarea' || tag === 'select';
    var cari = $$('[data-search]'), s = cari[cari.length - 1];
    if (((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') || (e.key === '/' && !mengetik)) {
      e.preventDefault();
      if (root.getAttribute('data-compact') === '1') { var side = $('.side input[data-search]'); root.setAttribute('data-compact', '0'); s = side || s; }
      if (s) s.focus();
    }
  });

  /* ---------- Ganti akun (modal) ---------- */
  $$('[data-switch]').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('[data-switch]').forEach(function (x) { x.classList.toggle('sel', x === b); });
      $('#switchEmail').value = b.dataset.switch;
      $('#switchNama').textContent = b.dataset.nama;
      var area = $('#switchPass');
      area.style.display = 'block';
      if (hasG()) gsap.from(area, { y: 10, opacity: 0, duration: 0.3 });
      setTimeout(function () { $('#switchPass input').focus(); }, 60);
    });
  });
  $$('[data-fill-login]').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('[data-fill-login]').forEach(function (x) { x.classList.toggle('sel', x === b); });
      $('#loginEmail').value = b.dataset.fillLogin;
      $('#loginPass').value = '';
      $('#loginPass').focus();
    });
  });

  function start() { intro(); initTilt(); initParallax(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
