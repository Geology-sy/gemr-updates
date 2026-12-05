/* GEMR Core: complaints desk. All decryption happens here, in the officer's browser.
   Carried over from the old site unchanged in its cryptography, so complaints and keys move across as they are:
   RSA-OAEP-3072 (SHA-1, to match PHP OpenSSL OAEP) wraps a per-field AES-256-GCM key; the officer's private key
   is stored on the server only encrypted with PBKDF2-SHA256 (600k) + AES-256-GCM.
   Settings come from data attributes (no inline script, so a strict Content-Security-Policy keeps working). */
(function () {
  'use strict';
  var root = document.getElementById('gemr-desk');
  if (!root) return;
  var C = { api: root.getAttribute('data-api'), nonce: root.getAttribute('data-nonce'), user: parseInt(root.getAttribute('data-user'), 10) };
  if (!C.api || !C.nonce || !C.user) return;
  if (!window.crypto || !crypto.subtle) { root.textContent = 'متصفحك لا يدعم التشفير المطلوب (WebCrypto). استخدم متصفحاً حديثاً عبر HTTPS.'; return; }
  var PREFIX = 'gemrenc:v1:', ITER = 600000, IDLE_MS = 15 * 60 * 1000;
  var S = { sk: null, items: [], statuses: {}, types: {}, idle: null };
  var enc = new TextEncoder(), dec = new TextDecoder();

  /* ---------- helpers ---------- */
  function el(tag, attrs, kids) {
    var e = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'text') e.textContent = attrs[k];
      else if (k === 'on') Object.keys(attrs.on).forEach(function (ev) { e.addEventListener(ev, attrs.on[ev]); });
      else e.setAttribute(k, attrs[k]);
    });
    (kids || []).forEach(function (c) { if (c) e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return e;
  }
  function clear() { while (root.firstChild) root.removeChild(root.firstChild); }
  function msg(text, kind) { return el('div', { class: 'gemr-desk-note ' + (kind || ''), role: kind === 'err' ? 'alert' : 'status', text: text }); }
  function b64(buf) { var s = '', b = new Uint8Array(buf); for (var i = 0; i < b.length; i++) s += String.fromCharCode(b[i]); return btoa(s); }
  function unb64(s) { var bin = atob(s), b = new Uint8Array(bin.length); for (var i = 0; i < bin.length; i++) b[i] = bin.charCodeAt(i); return b; }
  function pem(buf) { return '-----BEGIN PUBLIC KEY-----\n' + b64(buf).match(/.{1,64}/g).join('\n') + '\n-----END PUBLIC KEY-----\n'; }
  function unpem(p) { return unb64(p.replace(/-----[^-]+-----/g, '').replace(/\s+/g, '')); }
  function api(path, opts) {
    opts = opts || {};
    return fetch(C.api + path, {
      method: opts.method || 'GET', credentials: 'same-origin',
      headers: { 'X-WP-Nonce': C.nonce, 'Content-Type': 'application/json' },
      body: opts.body ? JSON.stringify(opts.body) : undefined
    }).then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || r.status); return j; }); });
  }
  function label(map, key) { var v = map && map[key]; return v ? (typeof v === 'string' ? v : (v.ar || v.en || key)) : (key || '—'); }
  function bumpIdle() { clearTimeout(S.idle); S.idle = setTimeout(lock, IDLE_MS); }
  function lock() { S.sk = null; S.items = []; renderUnlock('أُقفل المكتب تلقائياً بعد 15 دقيقة من عدم النشاط.'); }

  /* ---------- crypto ---------- */
  function deriveKey(pass, salt) {
    return crypto.subtle.importKey('raw', enc.encode(pass), 'PBKDF2', false, ['deriveKey']).then(function (base) {
      return crypto.subtle.deriveKey({ name: 'PBKDF2', salt: salt, iterations: ITER, hash: 'SHA-256' }, base, { name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt']);
    });
  }
  function rsaParams() { return { name: 'RSA-OAEP', hash: 'SHA-1' }; }
  function unwrapField(v) {
    if (!v) return Promise.resolve({ text: '' });
    if (v.indexOf(PREFIX) !== 0) return Promise.resolve({ text: v, plain: true });
    var env = JSON.parse(atob(v.slice(PREFIX.length)));
    var wrapped = env.k && env.k[String(C.user)];
    if (!wrapped) return Promise.resolve({ text: '', missing: true });
    return crypto.subtle.decrypt(rsaParams(), S.sk, unb64(wrapped)).then(function (raw) {
      return crypto.subtle.importKey('raw', raw, 'AES-GCM', false, ['decrypt']).then(function (k) {
        return crypto.subtle.decrypt({ name: 'AES-GCM', iv: unb64(env.n) }, k, unb64(env.c));
      }).then(function (pt) { return { text: dec.decode(pt), raw: raw }; });
    });
  }

  /* ---------- screens ---------- */
  function renderSetup() {
    clear();
    var p1 = el('input', { type: 'password', id: 'gd-p1', autocomplete: 'new-password', minlength: '14' });
    var p2 = el('input', { type: 'password', id: 'gd-p2', autocomplete: 'new-password' });
    var out = el('div', { role: 'status', 'aria-live': 'polite' });
    var btn = el('button', { class: 'gemr-btn', type: 'submit', text: 'إنشاء مفاتيحي' });
    var form = el('form', { class: 'gemr-desk-card', on: { submit: function (e) {
      e.preventDefault();
      if (p1.value.length < 14) { out.replaceChildren(msg('عبارة المرور يجب ألا تقل عن 14 حرفاً.', 'err')); return; }
      if (p1.value !== p2.value) { out.replaceChildren(msg('العبارتان غير متطابقتين.', 'err')); return; }
      btn.disabled = true; out.replaceChildren(msg('جارٍ إنشاء المفاتيح في متصفحك… قد يستغرق ذلك ثوانٍ.'));
      var salt = crypto.getRandomValues(new Uint8Array(16)), iv = crypto.getRandomValues(new Uint8Array(12)), kp;
      crypto.subtle.generateKey({ name: 'RSA-OAEP', modulusLength: 3072, publicExponent: new Uint8Array([1, 0, 1]), hash: 'SHA-1' }, true, ['encrypt', 'decrypt'])
        .then(function (k) { kp = k; return Promise.all([crypto.subtle.exportKey('spki', k.publicKey), crypto.subtle.exportKey('pkcs8', k.privateKey), deriveKey(p1.value, salt)]); })
        .then(function (r) { return crypto.subtle.encrypt({ name: 'AES-GCM', iv: iv }, r[2], r[1]).then(function (ct) { return [r[0], ct]; }); })
        .then(function (r) { return api('/keys', { method: 'POST', body: { pk: pem(r[0]), sk_enc: { salt: b64(salt), iv: b64(iv), ct: b64(r[1]), it: ITER } } }); })
        .then(function () { S.sk = kp.privateKey; p1.value = p2.value = ''; loadList(); })
        .catch(function (err) { btn.disabled = false; out.replaceChildren(msg('تعذّر الإعداد: ' + err.message, 'err')); });
    } } }, [
      el('h2', { text: 'إعداد مفاتيح التشفير (مرة واحدة)' }),
      el('p', { text: 'تُنشأ مفاتيحك داخل متصفحك. يُحفظ مفتاحك الخاص على الخادم مشفّراً بعبارة المرور التي تختارها، ولا يستطيع أحد — بما في ذلك مدير الموقع — فتحه دونها.' }),
      msg('مهم: إذا نسيت عبارة المرور لن يمكن استعادتها، ولن تتمكن من قراءة الشكاوى المشفّرة إلا إذا أعاد زميل مشاركتها معك. يُنصح بوجود مسؤولَي شكاوى على الأقل.', 'warn'),
      el('label', { for: 'gd-p1', text: 'عبارة المرور (14 حرفاً على الأقل)' }), p1,
      el('label', { for: 'gd-p2', text: 'أعد كتابتها' }), p2,
      btn, out
    ]);
    root.appendChild(form); p1.focus();
  }

  function renderUnlock(note) {
    clear();
    var p = el('input', { type: 'password', id: 'gd-pass', autocomplete: 'current-password' });
    var out = el('div', { role: 'status', 'aria-live': 'polite' });
    var btn = el('button', { class: 'gemr-btn', type: 'submit', text: 'فتح المكتب' });
    root.appendChild(el('form', { class: 'gemr-desk-card', on: { submit: function (e) {
      e.preventDefault(); btn.disabled = true; out.replaceChildren(msg('جارٍ فك قفل مفتاحك…'));
      api('/keys').then(function (k) {
        var s = k.sk_enc;
        return deriveKey(p.value, unb64(s.salt)).then(function (dk) { return crypto.subtle.decrypt({ name: 'AES-GCM', iv: unb64(s.iv) }, dk, unb64(s.ct)); })
          .then(function (pk8) { return crypto.subtle.importKey('pkcs8', pk8, rsaParams(), false, ['decrypt']); });
      }).then(function (sk) { S.sk = sk; p.value = ''; loadList(); })
        .catch(function () { btn.disabled = false; out.replaceChildren(msg('عبارة المرور غير صحيحة.', 'err')); });
    } } }, [
      el('h2', { text: 'مكتب الشكاوى' }), note ? msg(note) : null,
      el('label', { for: 'gd-pass', text: 'عبارة مرور مفتاح التشفير' }), p, btn, out
    ]));
    p.focus();
  }

  function loadList() {
    clear(); root.appendChild(msg('جارٍ تحميل الشكاوى وفك تشفيرها في متصفحك…'));
    bumpIdle();
    api('/complaints').then(function (d) {
      S.items = d.items; S.statuses = d.statuses || {}; S.types = d.types || {};
      return Promise.all(S.items.map(function (it) {
        return unwrapField(it.enc.title).then(function (t) { it.title = t; }).catch(function () { it.title = { text: '', error: true }; });
      }));
    }).then(renderList).catch(function (e) { clear(); root.appendChild(msg('تعذّر التحميل: ' + e.message, 'err')); });
  }

  function renderList() {
    clear(); bumpIdle();
    var filter = el('select', { id: 'gd-filter', 'aria-label': 'تصفية حسب الحالة' }, [el('option', { value: '', text: 'كل الحالات' })]);
    Object.keys(S.statuses).forEach(function (k) { filter.appendChild(el('option', { value: k, text: label(S.statuses, k) })); });
    var tbody = el('tbody');
    function draw() {
      tbody.replaceChildren();
      S.items.filter(function (it) { return !filter.value || it.status === filter.value; }).forEach(function (it) {
        var t = it.title.missing ? '— لم تُشارَك معك —' : it.title.error ? '— تعذّر فك التشفير —' : (it.title.text || '(بلا عنوان)');
        tbody.appendChild(el('tr', {}, [
          el('td', {}, [el('code', { text: it.ref })]),
          el('td', { text: new Date(it.date).toLocaleDateString('ar-SY-u-nu-latn') }),
          el('td', { text: label(S.types, it.type) }),
          el('td', {}, [el('button', { class: 'gemr-link', type: 'button', text: t, on: { click: function () { openItem(it); } } }), it.sensitive ? el('span', { class: 'gemr-badge-sens', text: 'سرّي' }) : null, it.title.plain ? el('span', { class: 'gemr-badge-plain', text: 'غير مشفّرة' }) : null]),
          el('td', { text: label(S.statuses, it.status) })
        ]));
      });
    }
    filter.addEventListener('change', draw);
    var plainCount = S.items.filter(function (i) { return i.title.plain; }).length;
    root.appendChild(el('div', { class: 'gemr-desk-bar' }, [
      el('h2', { text: 'الشكاوى والملاحظات (' + S.items.length + ')' }), filter,
      el('button', { class: 'gemr-btn gemr-btn-outline', type: 'button', text: 'مشاركة مع زملاء جدد', on: { click: shareAll } }),
      el('button', { class: 'gemr-btn gemr-btn-outline', type: 'button', text: 'فريق الشكاوى', on: { click: function () { renderTeam(); } } }),
      el('button', { class: 'gemr-btn gemr-btn-outline', type: 'button', text: 'قفل', on: { click: lock } })
    ]));
    if (plainCount) root.appendChild(msg(plainCount + ' شكوى مخزّنة دون تشفير (سابقة لإعداد المفاتيح). اطلب من مدير الموقع: إعدادات الموقع ← الشكاوى ← «تشفير الشكاوى غير المشفّرة».', 'warn'));
    root.appendChild(el('div', { class: 'gemr-desk-tablewrap' }, [el('table', {}, [
      el('thead', {}, [el('tr', {}, ['رقم المتابعة', 'التاريخ', 'النوع', 'الموضوع', 'الحالة'].map(function (h) { return el('th', { scope: 'col', text: h }); }))]), tbody
    ])]));
    draw();
  }

  function openItem(it) {
    bumpIdle(); clear(); root.appendChild(msg('جارٍ فك التشفير…'));
    Promise.all(['content', 'name', 'contact'].map(function (f) { return unwrapField(it.enc[f]).catch(function () { return { text: '', error: true }; }); }))
      .then(function (r) {
        clear();
        var st = el('select', { id: 'gd-status' });
        Object.keys(S.statuses).forEach(function (k) { var o = el('option', { value: k, text: label(S.statuses, k) }); if (k === it.status) o.selected = true; st.appendChild(o); });
        var reply = el('textarea', { id: 'gd-reply', rows: '5' }); reply.value = it.reply || '';
        var out = el('div', { role: 'status', 'aria-live': 'polite' });
        function show(x) { return x.missing ? '— لم تُشارَك معك —' : x.error ? '— تعذّر فك التشفير —' : (x.text || '—'); }
        root.appendChild(el('div', { class: 'gemr-desk-card' }, [
          el('button', { class: 'gemr-link', type: 'button', text: '→ العودة إلى القائمة', on: { click: renderList } }),
          el('h2', { text: show(it.title) }),
          el('p', {}, [el('strong', { text: 'رقم المتابعة: ' }), el('code', { text: it.ref }), ' · ', label(S.types, it.type), it.sensitive ? el('span', { class: 'gemr-badge-sens', text: 'بلاغ حسّاس' }) : null]),
          el('h3', { text: 'نص الشكوى' }), el('div', { class: 'gemr-desk-body', text: show(r[0]) }),
          el('h3', { text: 'مقدّم الشكوى' }), el('p', { text: show(r[1]) }), el('p', { dir: 'ltr', text: show(r[2]) }),
          el('hr'),
          el('label', { for: 'gd-status', text: 'الحالة' }), st,
          el('label', { for: 'gd-reply', text: 'الرد الذي يظهر لمقدّم الشكوى في صفحة المتابعة (عام — لا تكتب فيه معلومات سرية)' }), reply,
          el('button', { class: 'gemr-btn', type: 'button', text: 'حفظ', on: { click: function () {
            api('/complaints/' + it.id, { method: 'POST', body: { status: st.value, reply: reply.value } })
              .then(function () { it.status = st.value; it.reply = reply.value; out.replaceChildren(msg('تم الحفظ.', 'ok')); bumpIdle(); })
              .catch(function (e) { out.replaceChildren(msg('تعذّر الحفظ: ' + e.message, 'err')); });
          } } }), out
        ]));
      });
  }

  /* Team: who reads complaints. Only officers add or remove colleagues (the dashboard cannot). */
  function renderTeam(note) {
    bumpIdle(); clear(); root.appendChild(msg('جارٍ التحميل…'));
    api('/team').then(function (t) {
      clear();
      var out = el('div', { role: 'status', 'aria-live': 'polite' });
      function act(p) { p.then(function () { renderTeam({ text: 'تم. أُبلغ الفريق بالبريد.', kind: 'ok' }); }).catch(function (e) { out.replaceChildren(msg(e.message, 'err')); }); }
      var rows = t.officers.map(function (o) {
        return el('tr', {}, [
          el('td', { text: o.name + (o.me ? ' (أنت)' : '') }),
          el('td', { text: o.keys ? 'أعدّ مفاتيحه' : 'لم يُعِدّ مفاتيحه بعد' }),
          el('td', { text: o.two ? 'مفعّل' : 'غير مفعّل' }),
          el('td', {}, [o.me ? null : el('button', { class: 'gemr-link', type: 'button', text: 'إزالة', on: { click: function () {
            if (window.confirm('إزالة ' + o.name + ' من فريق الشكاوى؟ لن تصله الشكاوى الجديدة.')) act(api('/team/' + o.id + '/remove', { method: 'POST', body: {} }));
          } } })])
        ]);
      });
      var who = el('input', { id: 'gd-team-user', type: 'text', dir: 'ltr', autocomplete: 'off' });
      var pend = t.pending.map(function (p) {
        return el('li', {}, [
          (p.kind === 'guardian' ? 'جعل الحساب الأساسي للطوارئ: ' : 'إضافة مسؤول: ') + p.name + '، بطلب ' + p.by + '، ينفذ في ' + p.due + ' ',
          el('button', { class: 'gemr-link', type: 'button', text: 'إلغاء الطلب', on: { click: function () { act(api('/team/cancel', { method: 'POST', body: { key: p.key } })); } } })
        ]);
      });
      root.appendChild(el('div', { class: 'gemr-desk-card' }, [
        el('button', { class: 'gemr-link', type: 'button', text: '→ العودة إلى القائمة', on: { click: renderList } }),
        el('h2', { text: 'فريق الشكاوى' }),
        note ? msg(note.text, note.kind) : null,
        el('p', {}, ['أنتم فقط تضيفون الزملاء وتزيلونهم؛ لا يستطيع أي مدير للموقع إعطاء هذا الدور. الحساب الأساسي للطوارئ ', t.guardian ? el('bdi', { text: t.guardian }) : null, ' يستطيع طلب إضافة، وتنفذ بعد 24 ساعة ما لم يلغها أحدكم من هنا. كل تغيير يصلكم بالبريد.']),
        pend.length ? el('div', { class: 'gemr-desk-note warn' }, [el('strong', { text: 'طلبات بانتظار مدتها' }), el('ul', {}, pend)]) : null,
        el('div', { class: 'gemr-desk-tablewrap' }, [el('table', {}, [
          el('thead', {}, [el('tr', {}, ['المسؤول', 'المفاتيح', 'التحقق بخطوتين', ''].map(function (h) { return el('th', { scope: 'col', text: h }); }))]),
          el('tbody', {}, rows)
        ])]),
        el('h3', { text: 'إضافة زميل' }),
        el('p', { text: 'يحتاج الزميل حساباً بدور «مشترك» يُنشئه له مدير الموقع. اكتب اسم دخوله أو بريده. بعد أن يُعِدّ مفاتيحه اضغط «مشاركة مع زملاء جدد» ليقرأ الشكاوى السابقة.' }),
        el('label', { for: 'gd-team-user', text: 'اسم الدخول أو البريد' }), who,
        el('button', { class: 'gemr-btn', type: 'button', text: 'إضافة إلى الفريق', on: { click: function () {
          if (who.value.trim()) act(api('/team', { method: 'POST', body: { user: who.value.trim() } }));
        } } }),
        out
      ]));
    }).catch(function (e) { clear(); root.appendChild(msg('تعذّر التحميل: ' + e.message, 'err')); });
  }

  /* Re-wrap field keys for colleagues who set up keys after a complaint arrived. */
  function shareAll() {
    clear(); root.appendChild(msg('جارٍ البحث عن زملاء يحتاجون إلى مشاركة…'));
    api('/officers').then(function (officers) {
      var others = officers.filter(function (o) { return o.pk && o.id !== C.user; });
      return Promise.all(others.map(function (o) { return crypto.subtle.importKey('spki', unpem(o.pk), rsaParams(), false, ['encrypt']).then(function (k) { return { id: o.id, key: k }; }); }));
    }).then(function (others) {
      var jobs = [];
      S.items.forEach(function (it) {
        others.forEach(function (o) {
          var need = ['title', 'content', 'name', 'contact'].filter(function (f) {
            var v = it.enc[f]; if (!v || v.indexOf(PREFIX) !== 0) return false;
            var env = JSON.parse(atob(v.slice(PREFIX.length))); return env.k[String(C.user)] && !env.k[String(o.id)];
          });
          if (!need.length) return;
          jobs.push(Promise.all(need.map(function (f) {
            return unwrapField(it.enc[f]).then(function (x) { return crypto.subtle.encrypt(rsaParams(), o.key, x.raw); }).then(function (w) { return [f, b64(w)]; });
          })).then(function (pairs) { var keys = {}; pairs.forEach(function (p) { keys[p[0]] = p[1]; }); return api('/complaints/' + it.id + '/share', { method: 'POST', body: { user_id: o.id, keys: keys } }); }));
        });
      });
      return Promise.all(jobs).then(function () { return jobs.length; });
    }).then(function (n) { loadList(); setTimeout(function () { root.insertBefore(msg(n ? 'تمت المشاركة في ' + n + ' عملية.' : 'لا يوجد ما يحتاج مشاركة.', 'ok'), root.firstChild); }, 50); })
      .catch(function (e) { clear(); root.appendChild(msg('تعذّرت المشاركة: ' + e.message, 'err')); });
  }

  ['click', 'keydown'].forEach(function (ev) { document.addEventListener(ev, function () { if (S.sk) bumpIdle(); }); });
  api('/keys').then(function (k) { k.pk ? renderUnlock() : renderSetup(); })
    .catch(function (e) { root.textContent = 'تعذّر الاتصال: ' + e.message; });
})();
