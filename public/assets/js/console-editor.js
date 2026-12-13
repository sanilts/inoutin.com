/* inoutin console: blog post editor. No libraries; the server cleans the HTML again on save. */
(function () {
  'use strict';
  var form = document.getElementById('edform');
  if (!form) return;
  var base = form.getAttribute('data-base') || '';
  var ed = document.getElementById('ed');
  var hidden = document.getElementById('body_html');
  var csrf = (form.querySelector('input[name=_csrf]') || {}).value || '';
  var editable = ed.isContentEditable;
  var dirty = false;
  var $ = function (id) { return document.getElementById(id); };

  function markDirty() { dirty = true; var s = $('savestate'); if (s) s.textContent = 'Unsaved changes · Ctrl+S saves'; }
  function syncBody() { hidden.value = ed.innerHTML; }

  /* ---------- word count and reading time ---------- */
  function count() {
    var words = (ed.innerText || '').trim().split(/\s+/).filter(Boolean).length;
    $('wc').textContent = words + (words === 1 ? ' word' : ' words') + ' · about ' + Math.max(1, Math.round(words / 220)) + ' min read';
  }
  count();

  if (editable) {
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}
    if (!ed.innerHTML.trim()) ed.innerHTML = '';
    ed.addEventListener('input', function () { markDirty(); count(); });

    /* ---------- toolbar ---------- */
    form.querySelectorAll('[data-cmd]').forEach(function (b) {
      b.addEventListener('mousedown', function (e) { e.preventDefault(); });
      b.addEventListener('click', function () { ed.focus(); document.execCommand(b.getAttribute('data-cmd'), false, null); markDirty(); state(); });
    });
    var blk = $('blk');
    blk.addEventListener('change', function () { ed.focus(); document.execCommand('formatBlock', false, '<' + blk.value + '>'); markDirty(); });
    function state() {
      ['bold', 'italic'].forEach(function (c) {
        var b = form.querySelector('[data-cmd=' + c + ']');
        if (b) b.setAttribute('aria-pressed', document.queryCommandState(c) ? 'true' : 'false');
      });
      var v = (document.queryCommandValue('formatBlock') || 'p').toLowerCase().replace(/[<>]/g, '');
      if (['p', 'h2', 'h3', 'blockquote'].indexOf(v) >= 0) blk.value = v;
    }
    document.addEventListener('selectionchange', function () { if (document.activeElement === ed) state(); });

    /* ---------- links ---------- */
    var saved = null;
    function keepSel() { var s = window.getSelection(); saved = s.rangeCount ? s.getRangeAt(0).cloneRange() : null; }
    function backSel() { if (!saved) return; var s = window.getSelection(); s.removeAllRanges(); s.addRange(saved); }
    function openLink() { keepSel(); $('linkbar').classList.add('on'); $('linkurl').value = ''; $('linkurl').focus(); }
    form.querySelector('[data-act=link]').addEventListener('click', openLink);
    $('linkno').addEventListener('click', function () { $('linkbar').classList.remove('on'); ed.focus(); backSel(); });
    function addLink() {
      var url = $('linkurl').value.trim();
      $('linkbar').classList.remove('on');
      ed.focus(); backSel();
      if (!url) return;
      if (!/^(https?:\/\/|\/|mailto:|#)/i.test(url)) url = 'https://' + url;
      if (saved && saved.collapsed) document.execCommand('insertText', false, url);
      document.execCommand('createLink', false, url);
      markDirty();
    }
    $('linkok').addEventListener('click', addLink);
    $('linkurl').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); addLink(); } if (e.key === 'Escape') $('linkno').click(); });

    /* ---------- photos in the text ---------- */
    form.querySelector('[data-act=image]').addEventListener('click', function () { keepSel(); $('imgfile').click(); });
    $('imgfile').addEventListener('change', function () {
      var f = this.files[0]; this.value = '';
      if (!f) return;
      upload(f, function (r) {
        ed.focus(); backSel();
        var alt = (f.name || '').replace(/\.[a-z]+$/i, '').replace(/[-_]+/g, ' ');
        document.execCommand('insertHTML', false, '<figure><img src="' + r.url + '" alt="' + esc(alt) + '" width="' + r.width + '" height="' + r.height + '"><figcaption>Caption (optional)</figcaption></figure><p><br></p>');
        markDirty(); count();
      });
    });

    /* ---------- paste: keep structure, lose styling ---------- */
    ed.addEventListener('paste', function (e) {
      var cd = e.clipboardData; if (!cd) return;
      var html = cd.getData('text/html'), text = cd.getData('text/plain');
      e.preventDefault();
      if (html) { document.execCommand('insertHTML', false, cleanPaste(html)); }
      else if (text) {
        var parts = text.replace(/\r/g, '').split(/\n{2,}/);
        document.execCommand('insertHTML', false, parts.map(function (p) { return '<p>' + esc(p).replace(/\n/g, '<br>') + '</p>'; }).join(''));
      }
      markDirty(); count();
    });
    function cleanPaste(html) {
      var tpl = document.createElement('template'); tpl.innerHTML = html;
      var ok = { P: 1, H2: 1, H3: 1, H4: 1, STRONG: 1, B: 1, EM: 1, I: 1, A: 1, UL: 1, OL: 1, LI: 1, BLOCKQUOTE: 1, BR: 1 };
      (function walk(n) {
        Array.prototype.slice.call(n.childNodes).forEach(function (c) {
          if (c.nodeType === 8) { c.remove(); return; }
          if (c.nodeType !== 1) return;
          if (/^(SCRIPT|STYLE|META|LINK|TITLE|IMG|SVG|IFRAME)$/.test(c.tagName)) { c.remove(); return; }
          walk(c);
          if (c.tagName === 'H1') { var h = document.createElement('h2'); h.innerHTML = c.innerHTML; c.replaceWith(h); return; }
          if (!ok[c.tagName]) { while (c.firstChild) c.parentNode.insertBefore(c.firstChild, c); c.remove(); return; }
          Array.prototype.slice.call(c.attributes).forEach(function (a) { if (!(c.tagName === 'A' && a.name === 'href')) c.removeAttribute(a.name); });
        });
      })(tpl.content);
      var d = document.createElement('div'); d.appendChild(tpl.content); return d.innerHTML;
    }

    /* ---------- keys ---------- */
    document.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); submitAs('save'); }
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && document.activeElement === ed) { e.preventDefault(); openLink(); }
    });
  }

  function submitAs(what) {
    var b = form.querySelector('button[name=do][value=' + what + ']');
    if (b) b.click();
  }
  form.addEventListener('submit', function () { syncBody(); dirty = false; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  form.querySelectorAll('input,textarea,select').forEach(function (el) { el.addEventListener('input', markDirty); el.addEventListener('change', markDirty); });

  /* ---------- uploads ---------- */
  function upload(file, done, onFail) {
    var fd = new FormData(); fd.append('_csrf', csrf); fd.append('photo', file);
    fetch(base + '/blog/upload', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j.ok) done(j); else { alert(j.error || 'The photo could not be uploaded.'); if (onFail) onFail(); } })
      .catch(function () { alert('The photo could not be uploaded. Check your connection.'); if (onFail) onFail(); });
  }
  var cover = $('cover');
  if (cover && editable) {
    var pick = function () { $('coverfile').click(); };
    cover.addEventListener('click', pick);
    cover.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(); } });
    $('coverfile').addEventListener('change', function () {
      var f = this.files[0]; this.value = '';
      if (!f) return;
      cover.classList.add('busy');
      upload(f, function (r) {
        cover.classList.remove('busy');
        $('cover_file').value = r.file;
        cover.innerHTML = '<img src="' + r.url + '" alt="">';
        if (!$('cover_alt').value) $('cover_alt').focus();
        markDirty();
      }, function () { cover.classList.remove('busy'); });
    });
    var gb = $('gembtn');
    if (gb) gb.addEventListener('click', function () {
      var fd = new FormData();
      fd.append('_csrf', csrf); fd.append('describe', $('gemdesc').value);
      fd.append('title', ($('title') || {}).value || ''); fd.append('excerpt', ($('excerpt') || {}).value || '');
      gb.disabled = true; cover.classList.add('busy', 'making');
      var st = $('gemstate'), was = st.textContent; st.textContent = 'Working on it, about 20 seconds...';
      var finish = function () { gb.disabled = false; cover.classList.remove('busy', 'making'); };
      fetch(base + '/blog/ai-image', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          finish();
          if (!j.ok) { st.textContent = j.error || 'Gemini could not make a picture.'; return; }
          $('cover_file').value = j.file;
          cover.innerHTML = '<img src="' + j.url + '" alt="">';
          $('cover_credit').value = j.credit;
          if (!$('cover_alt').value) $('cover_alt').value = (($('gemdesc').value || ($('title') || {}).value || '').slice(0, 190));
          st.textContent = 'Done. Not right? Change the description and press the button again. Save the post to keep it.';
          markDirty();
        })
        .catch(function () { finish(); st.textContent = was + ' (The request failed. Check your connection.)'; });
    });
    var rm = $('coverremove');
    if (rm) rm.addEventListener('click', function (e) { e.preventDefault(); $('cover_file').value = ''; cover.innerHTML = '<span>Click to choose a photo</span>'; markDirty(); });
  }

  /* ---------- address from the title (until the post has been published or the address typed) ---------- */
  var slug = $('slug'), title = $('title'), slugTyped = !!slug.value && form.getAttribute('data-new') !== '1';
  function slugify(s) { return s.toLowerCase().replace(/['’]/g, '').normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 120); }
  slug.addEventListener('input', function () { slugTyped = true; $('slugshow').textContent = slugify(slug.value); });
  title.addEventListener('input', function () {
    if (!slugTyped && form.getAttribute('data-published') !== '1') { slug.value = slugify(title.value); $('slugshow').textContent = slug.value; }
    serp();
  });

  /* ---------- counters and Google preview ---------- */
  form.querySelectorAll('.cnt').forEach(function (c) {
    var el = $(c.getAttribute('data-for')), max = +c.getAttribute('data-max');
    var upd = function () { var n = el.value.length; c.textContent = n + ' / ' + max; c.classList.toggle('over', n > max); serp(); };
    el.addEventListener('input', upd); upd();
  });
  function serp() {
    var t = $('seo_title').value || title.value || 'Title of your post';
    var d = $('seo_desc').value || $('excerpt').value || (ed.innerText || '').slice(0, 155);
    $('serp-t').textContent = t.length > 62 ? t.slice(0, 60) + '…' : t;
    $('serp-d').textContent = d.length > 158 ? d.slice(0, 155) + '…' : d;
  }
  serp();

  /* ---------- places ---------- */
  var pq = $('placeq'), sugg = $('placesugg'), chips = $('placechips'), timer;
  if (pq) {
    pq.addEventListener('input', function () {
      clearTimeout(timer);
      var q = pq.value.trim();
      if (q.length < 2) { sugg.hidden = true; return; }
      timer = setTimeout(function () {
        fetch(base + '/blog/places?q=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (list) {
          sugg.innerHTML = '';
          list.forEach(function (p) {
            var b = document.createElement('button'); b.type = 'button'; b.textContent = p.label;
            b.addEventListener('click', function () { addPlace(p.id, p.label); pq.value = ''; sugg.hidden = true; pq.focus(); });
            sugg.appendChild(b);
          });
          sugg.hidden = !list.length;
        });
      }, 200);
    });
    pq.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var f = sugg.querySelector('button'); if (f && !sugg.hidden) f.click(); } });
    chips.addEventListener('click', function (e) { if (e.target.tagName === 'BUTTON') { e.target.parentNode.remove(); markDirty(); } });
  }
  function addPlace(id, label) {
    if (chips.querySelector('[data-id="' + id + '"]')) return;
    var s = document.createElement('span'); s.setAttribute('data-id', id);
    s.innerHTML = esc(label) + '<input type="hidden" name="places[]" value="' + (+id) + '"><button type="button" aria-label="Remove">&times;</button>';
    chips.appendChild(s); markDirty();
  }
  function placeNames() { return Array.prototype.map.call(chips ? chips.querySelectorAll('span') : [], function (s) { return s.firstChild.textContent; }).join('; '); }

  /* ---------- writing help ---------- */
  var out = $('aiout');
  form.querySelectorAll('[data-ai]').forEach(function (b) {
    b.addEventListener('click', function () {
      var what = b.getAttribute('data-ai');
      var fd = new FormData();
      fd.append('_csrf', csrf); fd.append('do', what); fd.append('title', title.value);
      fd.append('brief', ($('brief') || {}).value || ''); fd.append('body', ed.innerHTML); fd.append('places', placeNames());
      out.hidden = false; out.innerHTML = '<p style="margin:0">Working on it. This can take up to a minute...</p>';
      form.querySelectorAll('[data-ai]').forEach(function (x) { x.disabled = true; });
      fetch(base + '/blog/ai', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
        form.querySelectorAll('[data-ai]').forEach(function (x) { x.disabled = false; });
        if (!j.ok) { out.innerHTML = '<p style="margin:0;color:#B42318">' + esc(j.error || 'No answer.') + '</p>'; return; }
        if (what === 'headlines') {
          out.innerHTML = '<p style="margin:0 0 6px;font-weight:700">Click one to use it:</p><ol>' + j.headlines.map(function (h) { return '<li>' + esc(h) + '</li>'; }).join('') + '</ol>';
          out.querySelectorAll('li').forEach(function (li) { li.addEventListener('click', function () { title.value = li.textContent; title.dispatchEvent(new Event('input')); markDirty(); }); });
          return;
        }
        if (what === 'seo') {
          [['seo_title', j.seo_title], ['seo_desc', j.seo_desc], ['excerpt', j.excerpt], ['tags', j.tags]].forEach(function (p) {
            var el = $(p[0]); if (el && p[1]) { el.value = p[1]; el.dispatchEvent(new Event('input')); }
          });
          if (j.slug && form.getAttribute('data-published') !== '1') { slug.value = j.slug; $('slugshow').textContent = j.slug; }
          out.innerHTML = '<p style="margin:0">Filled in the search title, description, summary, tags' + (form.getAttribute('data-published') !== '1' ? ' and address' : '') + '. Check them below, then save.</p>';
          markDirty();
          return;
        }
        out.innerHTML = '<div class="prev">' + j.html + '</div><div class="acts">'
          + (what === 'draft' && (ed.innerText || '').trim() ? '<button type="button" class="btn ghost small" data-use="append">Add below my text</button>' : '')
          + '<button type="button" class="btn primary small" data-use="replace">' + (what === 'improve' ? 'Use the improved text' : 'Use this draft') + '</button>'
          + '<button type="button" class="btn ghost small" data-use="no">Discard</button></div>';
        out.querySelectorAll('[data-use]').forEach(function (u) {
          u.addEventListener('click', function () {
            var how = u.getAttribute('data-use');
            if (how === 'replace') ed.innerHTML = j.html;
            if (how === 'append') ed.innerHTML += j.html;
            out.hidden = true; out.innerHTML = '';
            if (how !== 'no') { markDirty(); count(); serp(); ed.focus(); }
          });
        });
      }).catch(function () {
        form.querySelectorAll('[data-ai]').forEach(function (x) { x.disabled = false; });
        out.innerHTML = '<p style="margin:0;color:#B42318">Could not reach the server.</p>';
      });
    });
  });

  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
})();
