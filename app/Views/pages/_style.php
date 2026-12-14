<style>
.doc{max-width:760px;margin:28px auto 0;line-height:1.7}
.doc h1{font-size:clamp(30px,4vw,42px);letter-spacing:-.03em;line-height:1.1;margin:0 0 6px}
.doc .upd{color:var(--muted);margin:0 0 28px}
.doc h2{font-size:22px;letter-spacing:-.01em;margin:34px 0 8px}
.doc ul{padding-left:22px}
.doc li{margin:4px 0}
.doc table{width:100%;border-collapse:collapse;font-size:15px;margin:10px 0}
.doc th,.doc td{text-align:left;padding:9px 8px;border-bottom:1px solid var(--line);vertical-align:top}
.doc{overflow-wrap:break-word}
/* phones: each table row becomes a small card, with the column name before each value */
@media (max-width:640px){
  .doc table,.doc tbody,.doc tr,.doc td{display:block;width:100%}
  .doc tr:first-child{display:none}
  .doc tr{padding:12px 14px;margin:0 0 10px;border:1px solid var(--line);border-radius:14px}
  .doc td{border:0;padding:3px 0}
  .doc td:nth-child(1){font-weight:700}
  .doc td:nth-child(2)::before{content:"When: ";font-weight:700;color:var(--muted)}
  .doc td:nth-child(3)::before{content:"Why: ";font-weight:700;color:var(--muted)}
}
.doc-grid{display:grid;grid-template-columns:250px minmax(0,1fr);column-gap:clamp(32px,5vw,72px);align-items:start;margin-top:28px}
.doc-grid .doc{max-width:820px;margin:0}
.doc-toc{position:sticky;top:90px;border:1px solid var(--line);border-radius:18px;padding:16px 16px 10px;background:#fff;max-height:calc(100vh - 120px);overflow:auto}
.doc-toc b{display:block;font-size:12.5px;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);margin:0 0 8px}
.doc-toc a{display:block;padding:6px 10px;margin:0 -10px;border-radius:9px;font-size:14px;font-weight:600;color:#454962;text-decoration:none;line-height:1.35}
.doc-toc a:hover{background:#F6F6FA;color:var(--ink)}
.doc-toc a.on{background:#FFF0F5;color:#B3134A}
.doc h2{scroll-margin-top:90px}
@media (max-width:900px){.doc-grid{grid-template-columns:minmax(0,1fr)}.doc-toc{display:none}.doc-grid .doc{max-width:none}}
</style>
<script>
// the legal pages line up with the header: an "On this page" list on the left, the text beside it
document.addEventListener('DOMContentLoaded', function () {
  var doc = document.querySelector('article.doc'); if (!doc) return;
  var hs = [].slice.call(doc.querySelectorAll('h2')); if (hs.length < 3) return;
  var grid = document.createElement('div'); grid.className = 'doc-grid';
  var nav = document.createElement('nav'); nav.className = 'doc-toc'; nav.setAttribute('aria-label', 'On this page');
  nav.innerHTML = '<b>On this page</b>';
  hs.forEach(function (h, i) {
    if (!h.id) h.id = (h.textContent.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 's') + '-' + i;
    var a = document.createElement('a'); a.href = '#' + h.id; a.textContent = h.textContent; nav.appendChild(a);
  });
  doc.parentNode.insertBefore(grid, doc); grid.appendChild(nav); grid.appendChild(doc);
  if ('IntersectionObserver' in window) {
    var links = nav.querySelectorAll('a');
    var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { links.forEach(function (l) { l.classList.toggle('on', l.getAttribute('href') === '#' + e.target.id); }); } }); }, { rootMargin: '-90px 0px -70% 0px' });
    hs.forEach(function (h) { io.observe(h); });
  }
});
</script>
