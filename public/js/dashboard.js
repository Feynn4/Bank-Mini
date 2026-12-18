/* Dasbor: kartu nasabah, sparkline, arus kas (titik), pengukur, peta panas */
(function () {
  'use strict';
  var D = window.DASH;
  if (!D) return;

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var G = function () { return window.BMS && BMS.hasG(); };
  var rp = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
  var el = function (tag, cls, attrs) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (attrs) Object.keys(attrs).forEach(function (k) { e.setAttribute(k, attrs[k]); });
    return e;
  };
  var hex = function (h) { return [parseInt(h.slice(1, 3), 16), parseInt(h.slice(3, 5), 16), parseInt(h.slice(5, 7), 16)]; };
  var mix = function (a, b, t) {
    var x = hex(a), y = hex(b);
    return 'rgb(' + x.map(function (v, i) { return Math.round(v + (y[i] - v) * t); }).join(',') + ')';
  };
  var sum = function (a) { return a.reduce(function (s, v) { return s + v; }, 0); };

  /* ========== 1. Kartu nasabah: klik untuk pop-up detail ========== */
  (function () {
    var deck = $('#deck'), mEl = $('#cardModal'), stage = $('.deck-stage');
    if (stage) {
      var ukur = function () {
        var w = stage.clientWidth || 800;
        stage.style.setProperty('--k', Math.max(0.62, Math.min(1, w / 560)).toFixed(3));   // ukuran kartu
        stage.style.setProperty('--kx', Math.max(0.3, Math.min(1, w / 900)).toFixed(3));   // jarak antar kartu
      };
      ukur();
      window.addEventListener('resize', ukur);
      if (window.ResizeObserver) new ResizeObserver(ukur).observe(stage);
    }
    if (!deck || !mEl || !window.bootstrap) return;
    var modal = new bootstrap.Modal(mEl);
    var esc = BMS.esc;

    function buka(i) {
      var k = D.kartu[i]; if (!k) return;
      var c = $('#cmCard');
      c.className = 'bcard static cm-card ' + k.tier;
      $('#cmCardTier').textContent = k.tierNama + ' · #' + (i + 1);
      $('#cmCardNum').textContent = k.rekening;
      $('#cmCardName').textContent = k.nama;
      $('#cmCardSaldo').textContent = rp(k.saldo);
      $('#cmNama').textContent = k.nama;
      $('#cmMeta').innerHTML = '<span class="chip chip-kelas">Kelas ' + esc(k.kelas) + '</span>' +
        '<span class="chip chip-jur" style="--pc:' + k.warna + '">' + esc(k.jurusan) + '</span>' +
        '<span class="chip chip-tier t-' + k.tier + '">' + esc(k.tierNama) + '</span>';
      $('#cmRek').textContent = k.rekening;
      var cp = $('#cmCopy'); cp.dataset.copy = k.rekeningAsli; cp.dataset.label = k.rekening;
      $('#cmSaldo').textContent = rp(k.saldo);
      $('#cmNext').textContent = k.berikutnya
        ? rp(k.kurang) + ' lagi menuju ' + k.berikutnya
        : 'Level tertinggi sudah tercapai';
      $('#cmBar').dataset.w = k.persen;
      $('#cmBar').style.width = '0%';
      $('#cmProfil').href = k.url; $('#cmSetor').href = k.setor; $('#cmTarik').href = k.tarik;
      modal.show();
    }

    $$('.bcard', deck).forEach(function (c) {
      var i = +c.dataset.k;
      c.addEventListener('click', function () { buka(i); });
      c.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); buka(i); } });
    });

    mEl.addEventListener('shown.bs.modal', function () {
      var bar = $('#cmBar');
      if (G()) {
        gsap.from('#cmCard', { scale: 0.7, rotate: -7, duration: 0.65, ease: 'back.out(2.2)' });
        gsap.to(bar, { width: bar.dataset.w + '%', duration: 0.9, ease: 'power3.out' });
      } else { bar.style.width = bar.dataset.w + '%'; }
    });
  })();

  /* ========== 2. Sparkline kotak-kotak pada KPI ========== */
  $$('.spark').forEach(function (box) {
    var vals = JSON.parse(box.dataset.v || '[]'), labs = D.spark.label;
    var hijau = box.dataset.tone !== 'r';
    var rows = 7, max = Math.max.apply(null, vals.map(Math.abs).concat([1]));
    var terang = hijau ? '#cdeedd' : '#fbd9dc', gelap = hijau ? '#17724b' : '#e5565f';
    var cells = [];
    vals.forEach(function (v, i) {
      var level = v > 0 ? Math.max(1, Math.round(v / max * rows)) : 0;
      var col = el('div', 'sp-col');
      col.dataset.tip = (labs[i] || '') + ': ' + (box.dataset.fmt === 'num' ? v + ' nasabah' : rp(v));
      var warna = mix(terang, gelap, vals.length > 1 ? i / (vals.length - 1) : 1);
      for (var r = 0; r < Math.max(level, 1); r++) {
        var c = el('div', 'sp-cell');
        c.style.background = level === 0 ? 'rgba(120,140,135,.25)' : warna;
        col.appendChild(c); cells.push(c);
      }
      box.appendChild(col);
    });
    if (G()) gsap.from(cells, { scale: 0, opacity: 0, duration: 0.35, stagger: { each: 0.012, from: 'start' }, delay: 0.5, ease: 'back.out(2)' });
  });

  /* ========== 3. Arus kas (matriks titik) ========== */
  (function () {
    var grid = $('#flowGrid'); if (!grid) return;
    var P = D.program, B = D.bulan, n = B.length;
    var mode = 'setor', sel = n - 1, tween = { v: 0 };

    var maksSel = function () {
      var m = 1;
      P.forEach(function (_, p) { B.forEach(function (__, b) {
        if (mode !== 'tarik') m = Math.max(m, D.flowSetor[p][b]);
        if (mode !== 'setor') m = Math.max(m, D.flowTarik[p][b]);
      }); });
      return m;
    };
    var ukuran = function (v, m, maks) { return v <= 0 ? 0 : Math.round(5 + Math.sqrt(v / m) * (maks - 5)); };

    function totalTerpilih() {
      if (mode === 'setor') return D.totSetor[sel];
      if (mode === 'tarik') return D.totTarik[sel];
      return D.totSetor[sel] - D.totTarik[sel];
    }
    function tulisBesar(v) {
      var p = BMS.pecahPenuh(v);
      $('#flowBig').innerHTML = '<span class="cur">Rp</span>' + p.i + (p.d ? '<span class="dec">' + p.d + '</span>' : '');
    }
    function perbaruiTotal(animasi) {
      $('#flowLabel').textContent = mode === 'setor' ? 'Uang masuk (setoran)' : mode === 'tarik' ? 'Uang keluar (penarikan)' : 'Bersih (setor − tarik)';
      $('#flowFoot').textContent = 'Tarik ' + B[sel].penuh + ': ' + rp(D.totTarik[sel]);
      var target = totalTerpilih();
      if (animasi && G()) {
        gsap.to(tween, { v: target, duration: 0.8, ease: 'power3.out', onUpdate: function () { tulisBesar(tween.v); } });
      } else { tween.v = target; tulisBesar(target); }
    }

    function gambar() {
      grid.innerHTML = '';
      grid.style.setProperty('--cols', n);
      var m = maksSel(), dots = [];
      var maks = mode === 'both' ? 22 : 32;
      P.forEach(function (prog, p) {
        var lab = el('div', 'f-row-label'); lab.innerHTML = '<span class="dot" style="--c:' + prog.warna + '"></span>'; lab.appendChild(document.createTextNode(prog.singkat)); grid.appendChild(lab);
        B.forEach(function (bln, b) {
          var cls = 'f-cell' + (b === sel ? ' sel' : '') + (p === 0 ? ' r0' : '') + (p === P.length - 1 ? ' rN' : '');
          var cell = el('div', cls);
          var s = D.flowSetor[p][b], t = D.flowTarik[p][b];
          cell.dataset.b = b;
          cell.dataset.tip = prog.nama + ' · ' + bln.penuh + ' — Setor ' + rp(s) + ' · Tarik ' + rp(t);
          if (mode !== 'tarik') { var a = ukuran(s, m, maks); if (a) { var d1 = el('span', 'f-dot in'); d1.style.setProperty('--d', a + 'px'); d1.style.setProperty('--pc', prog.warna); cell.appendChild(d1); dots.push(d1); } }
          if (mode !== 'setor') { var o = ukuran(t, m, maks); if (o) { var d2 = el('span', 'f-dot out'); d2.style.setProperty('--d', o + 'px'); d2.style.setProperty('--pc', prog.warna); cell.appendChild(d2); dots.push(d2); } }
          cell.addEventListener('click', function () { pilihBulan(b); });
          grid.appendChild(cell);
        });
      });
      grid.appendChild(el('div'));
      B.forEach(function (bln, b) {
        var l = el('div', 'f-month' + (b === sel ? ' sel' : '')); l.textContent = bln.label; l.dataset.b = b;
        l.addEventListener('click', function () { pilihBulan(b); });
        grid.appendChild(l);
      });
      if (G() && dots.length) gsap.from(dots, { scale: 0, duration: 0.5, stagger: { amount: 0.7, from: 'random' }, ease: 'back.out(2.2)' });
    }

    function pilihBulan(b) {
      sel = b;
      $$('.f-cell, .f-month', grid).forEach(function (c) { c.classList.toggle('sel', +c.dataset.b === b); });
      $('#flowBulan').value = b;
      perbaruiTotal(true);
    }

    var pilih = $('#flowBulan');
    B.forEach(function (bln, b) { var o = el('option'); o.value = b; o.textContent = bln.penuh; pilih.appendChild(o); });
    pilih.value = sel;
    pilih.addEventListener('change', function () { pilihBulan(+pilih.value); });

    $$('#flowMode button').forEach(function (btn) {
      btn.addEventListener('click', function () {
        mode = btn.dataset.mode;
        $$('#flowMode button').forEach(function (x) { x.classList.toggle('on', x === btn); });
        gambar(); perbaruiTotal(true);
      });
    });

    gambar(); perbaruiTotal(false);
  })();

  /* ========== 4. Pengukur setengah lingkaran (titik) ========== */
  (function () {
    var svg = $('#gaugeSvg'); if (!svg) return;
    var s = D.gauge.setor, t = D.gauge.tarik, total = s + t;
    var NS = 'http://www.w3.org/2000/svg';
    var pS = total ? s / total : 0;
    var cx = 150, cy = 152, dots = [];

    for (var ring = 0; ring < 6; ring++) {
      var r = 72 + ring * 12.5, m = Math.floor(Math.PI * r / (8.2 + ring * 0.3)), rad = 2 + ring * 0.3;
      for (var k = 0; k < m; k++) {
        var f = k / (m - 1), a = Math.PI + f * Math.PI;
        var c = document.createElementNS(NS, 'circle');
        c.setAttribute('cx', (cx + r * Math.cos(a)).toFixed(2));
        c.setAttribute('cy', (cy + r * Math.sin(a)).toFixed(2));
        c.setAttribute('r', rad.toFixed(2));
        var dalamSetor = total === 0 ? false : f <= pS;
        c.setAttribute('fill', total === 0 ? 'rgba(120,140,135,.35)' : dalamSetor ? '#0b2a21' : '#9bd8b6');
        c.dataset.seg = dalamSetor ? 'setor' : 'tarik';
        if (dalamSetor && document.documentElement.getAttribute('data-bs-theme') === 'dark') c.setAttribute('fill', '#d9f1e5');
        svg.appendChild(c); dots.push(c);
      }
    }
    var pct = function (v) { return total ? Math.round(v / total * 100) : 0; };
    var pt = BMS.pecah(total);
    $('#gaugeTotal').innerHTML = 'Rp ' + pt.i + (pt.d ? '<span class="dec">' + pt.d + '</span>' : '');
    $('#gaugeTotal').title = rp(total);
    $('#gSetorPct').textContent = pct(s) + '%';
    $('#gTarikPct').textContent = pct(t) + '%';
    $('#gSetorVal').textContent = rp(s);
    $('#gTarikVal').textContent = rp(t);

    if (G()) gsap.from(dots, { scale: 0, transformOrigin: '50% 50%', duration: 0.45, stagger: { amount: 0.9, from: 'start' }, ease: 'back.out(2)', delay: 0.5 });

    $$('.gauge-legend [data-seg]').forEach(function (li) {
      li.addEventListener('mouseenter', function () {
        dots.forEach(function (d) { d.style.transition = 'opacity .2s'; d.style.opacity = d.dataset.seg === li.dataset.seg ? 1 : 0.15; });
      });
      li.addEventListener('mouseleave', function () { dots.forEach(function (d) { d.style.opacity = 1; }); });
    });
    document.addEventListener('themechange', function (e) {
      dots.forEach(function (d) { if (d.dataset.seg === 'setor' && total) d.setAttribute('fill', e.detail === 'dark' ? '#d9f1e5' : '#0b2a21'); });
    });
  })();

  /* ========== 5. Peta panas bulanan ========== */
  (function () {
    var box = $('#heat'); if (!box) return;
    var B = D.bulan, net = B.map(function (_, i) { return D.totSetor[i] - D.totTarik[i]; });
    var rows = 9, maks = Math.max.apply(null, net.concat([1]));
    var cells = [];

    var p = BMS.pecah(net[net.length - 1]);
    $('#heatVal').innerHTML = '<span class="cur">Rp</span>' + p.i + (p.d ? '<span class="dec">' + p.d + '</span>' : '') + ' <small class="text-muted" style="font-size:.38em;letter-spacing:0">bersih bulan ini</small>';

    B.forEach(function (bln, i) {
      var level = net[i] > 0 ? Math.max(1, Math.round(net[i] / maks * rows)) : 0;
      var naik = i === 0 ? net[i] > 0 : net[i] >= net[i - 1];
      var col = el('div', 'h-col');
      col.dataset.tip = bln.penuh + ': bersih ' + rp(net[i]) + ' (setor ' + rp(D.totSetor[i]) + ', tarik ' + rp(D.totTarik[i]) + ')';
      for (var r = 0; r < rows; r++) {
        var c = el('div', 'h-cell');
        var dariBawah = rows - 1 - r;
        if (dariBawah < level) {
          var puncak = dariBawah === level - 1;
          if (puncak) {
            if (naik) c.style.background = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? '#d9f1e5' : '#0b2a21';
            else { c.style.background = 'transparent'; c.style.boxShadow = 'inset 0 0 0 1.5px ' + (document.documentElement.getAttribute('data-bs-theme') === 'dark' ? '#d9f1e5' : '#0b2a21'); }
          } else {
            c.style.background = mix('#cdeedd', '#2f9e6b', dariBawah / Math.max(rows - 2, 1));
          }
          cells.push(c);
        }
        col.appendChild(c);
      }
      var lab = el('div', 'h-lab' + (i === B.length - 1 ? ' sel' : '')); lab.textContent = bln.label;
      col.appendChild(lab);
      box.appendChild(col);
    });
    if (G()) gsap.from(cells, { opacity: 0, scaleY: 0, transformOrigin: '50% 100%', duration: 0.4, stagger: { amount: 0.8, from: 'start' }, delay: 0.5, ease: 'power2.out' });
  })();
})();
