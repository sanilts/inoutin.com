<?php require APP_PATH . '/Views/partials/site-header.php';
require APP_PATH . '/Views/partials/form-styles.php';
$p = $post;
$url = \App\Services\Seo::base() . '/blog/' . $p['slug'];
$share = [
    'WhatsApp' => 'https://wa.me/?text=' . rawurlencode($p['title'] . ' ' . $url),
    'X' => 'https://x.com/intent/post?text=' . rawurlencode($p['title']) . '&url=' . rawurlencode($url),
    'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($url),
    'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($url),
    'Email' => 'mailto:?subject=' . rawurlencode($p['title']) . '&body=' . rawurlencode($url),
];
// "On this page": give each h2 an id and list them
$toc = [];
$body = preg_replace_callback('~<h2>(.*?)</h2>~s', static function ($m) use (&$toc) {
    $text = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES));
    $id = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-') ?: 'section';
    $base = $id; $n = 2;
    while (isset($toc[$id])) { $id = $base . '-' . $n++; }
    $toc[$id] = $text;
    return '<h2 id="' . e($id) . '">' . $m[1] . '</h2>';
}, (string) $p['body']);
$updated = $p['first_published_at'] && strtotime((string) $p['updated_at']) - strtotime((string) $p['first_published_at']) > 86400 * 2; ?>
<style>
.pw{padding-bottom:10px}
.post-h{max-width:900px;margin:12px 0 26px}
.post-h .bcat{font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.07em;color:var(--hibiscus-dark);text-decoration:none}
.post-h h1{margin:10px 0 14px;font-size:clamp(32px,4.4vw,54px);line-height:1.08;letter-spacing:-.035em}
.post-h .lead{margin:0 0 16px;font-size:clamp(17px,1.7vw,21px);line-height:1.55;color:#454962;max-width:780px}
.post-h .meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px 10px;font-size:14px;color:var(--muted);font-weight:600;margin:0}
.post-h .meta .av{width:30px;height:30px;border-radius:50%;background:#FFE3EC;color:#B3134A;display:inline-grid;place-items:center;font-weight:800;font-size:13px}
.post-h .meta b{color:var(--ink)}
.post-cover{margin:0;border-radius:26px;overflow:hidden;background:linear-gradient(135deg,#FFE7EF,#E6EEFF)}
.post-cover img{width:100%;height:auto;aspect-ratio:21/9;object-fit:cover;display:block}
.post-credit{font-size:12.5px;color:var(--muted);text-align:right;margin:8px 0 0}
.pgrid{display:grid;grid-template-columns:minmax(0,1fr) 330px;grid-template-areas:"body aside" "after aside";column-gap:clamp(36px,5vw,72px);margin-top:40px;align-items:start}
.pbody{grid-area:body;min-width:0;max-width:760px}
.pafter{grid-area:after;min-width:0;max-width:760px}
.paside{grid-area:aside;position:sticky;top:88px;display:flex;flex-direction:column;gap:18px}
.prose{font-size:18px;line-height:1.78;color:#1E2138}
.prose>:first-child{margin-top:0}
.prose p{margin:0 0 20px}
.prose h2{font-size:clamp(24px,2.4vw,30px);letter-spacing:-.02em;line-height:1.22;margin:44px 0 12px;scroll-margin-top:90px}
.prose h3{font-size:21px;margin:30px 0 10px}
.prose a{color:var(--hibiscus-dark);text-decoration:underline;text-underline-offset:3px}
.prose ul,.prose ol{margin:0 0 22px;padding-left:24px}.prose li{margin:7px 0}.prose li::marker{color:var(--hibiscus)}
.prose strong{color:var(--ink)}
.prose blockquote{margin:28px 0;padding:10px 24px;border-left:4px solid var(--hibiscus);font-size:20px;color:#2D3150;background:#FFF5F8;border-radius:0 16px 16px 0}
.prose figure{margin:30px 0}
.prose img{width:100%;height:auto;border-radius:18px;display:block}
.prose figcaption{font-size:14px;color:var(--muted);text-align:center;margin-top:8px}
.prose hr{border:0;border-top:1px solid var(--line);margin:34px 0}
.prose table{width:100%;border-collapse:collapse;margin:0 0 20px;font-size:16px;display:block;overflow-x:auto}
.prose th,.prose td{border:1px solid var(--line);padding:8px 10px;text-align:left}
.ptags{display:flex;flex-wrap:wrap;gap:8px;margin:32px 0 0}
.ptags a{padding:6px 12px;border-radius:99px;background:#F1F2F7;font-size:13.5px;font-weight:700;color:#454962;text-decoration:none}
.ptags a:hover{background:#FFE3EC;color:#B3134A}
.share{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:22px 0 0;padding:16px 0;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.share b{font-size:14px;margin-right:4px}
.share a,.share button{padding:7px 13px;border-radius:10px;border:1.5px solid var(--line);font:inherit;font-size:13.5px;font-weight:700;color:var(--ink);text-decoration:none;background:#fff;cursor:pointer}
.share a:hover,.share button:hover{border-color:var(--ink)}
.sbox{background:#fff;border:1px solid var(--line);border-radius:20px;padding:18px 20px}
.sbox h2{font-size:13px;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);margin:0 0 10px;font-weight:800}
.toc ol{list-style:none;margin:0;padding:0;counter-reset:t}
.toc li{counter-increment:t}
.toc a{display:flex;gap:10px;padding:7px 10px;margin:0 -10px;border-radius:10px;font-size:14.5px;font-weight:600;color:#454962;text-decoration:none;line-height:1.35}
.toc a::before{content:counter(t);flex:none;width:22px;height:22px;border-radius:50%;background:#F1F2F7;font-size:12px;font-weight:800;display:grid;place-items:center;color:#6B6F88}
.toc a:hover{background:#F6F6FA;color:var(--ink)}
.toc a.on{background:#FFF0F5;color:#B3134A}.toc a.on::before{background:#F0306E;color:#fff}
.splaces a{display:flex;align-items:center;gap:12px;padding:8px 0;text-decoration:none;color:inherit;border-top:1px solid var(--line)}
.splaces a:first-of-type{border-top:0}
.splaces .th{width:58px;height:58px;border-radius:14px;overflow:hidden;flex:none;background:linear-gradient(135deg,#FFE7EF,#E6EEFF)}
.splaces .th img{width:100%;height:100%;object-fit:cover;display:block}
.splaces b{display:block;font-size:15px;color:var(--ink)}
.splaces span{font-size:13px;color:var(--muted)}
.splaces a:hover b{color:var(--hibiscus-dark)}
.scta{background:linear-gradient(135deg,#0E1024,#2A1F4E);color:#fff;border:0}
.scta h2{color:#FFB8CF}
.scta p{margin:0 0 14px;font-size:15px;line-height:1.5;color:#E6E7F2}
.scta .btn{width:100%;justify-content:center;box-sizing:border-box}
.pcom{margin:52px 0 0}
.pcom h2,.prel h2{font-size:26px;letter-spacing:-.02em;margin:0 0 16px}
.cmt{padding:16px 0;border-bottom:1px solid var(--line)}
.cmt b{font-size:15px}.cmt time{font-size:13px;color:var(--muted);margin-left:6px}
.cmt p{margin:6px 0 0;white-space:pre-wrap;line-height:1.6}
.cform textarea{width:100%;box-sizing:border-box;min-height:110px;font:inherit;font-size:16px;padding:12px 14px;border:1.5px solid #D9DAE3;border-radius:14px;resize:vertical}
.prel{margin:72px 0 0;padding-top:40px;border-top:1px solid var(--line)}
.prel .head{display:flex;justify-content:space-between;align-items:baseline;gap:12px;flex-wrap:wrap}
.prel .head a{font-weight:700;color:var(--hibiscus-dark);text-decoration:none;font-size:15px}
.prel .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px}
.prel .grid>a{text-decoration:none;color:inherit;display:block}
.prel .ph{aspect-ratio:16/10;border-radius:18px;overflow:hidden;background:linear-gradient(135deg,#FFE7EF,#E6EEFF);margin-bottom:12px}
.prel img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .4s}
.prel .grid>a:hover img{transform:scale(1.04)}
.prel .cat{font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.07em;color:var(--hibiscus-dark)}
.prel h3{margin:4px 0 6px;font-size:19px;line-height:1.3;letter-spacing:-.01em}
.prel .grid>a:hover h3{color:var(--hibiscus-dark)}
.prel p{margin:0 0 8px;font-size:14.5px;line-height:1.5;color:#5A5E78;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.prel span{font-size:13px;color:var(--muted);font-weight:600}
.preview-bar{background:#FFF1DB;color:#8A4B00;border-radius:14px;padding:12px 16px;margin:16px 0 0;font-weight:700}
@media (max-width:1020px){
  .pgrid{grid-template-columns:minmax(0,1fr);grid-template-areas:"body" "aside" "after";margin-top:28px}
  .pbody,.pafter{max-width:none}
  .paside{position:static;margin-top:36px;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(280px,100%),1fr))}
  .toc{display:none}
  .prel .grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (max-width:640px){
  .post-cover{border-radius:18px;margin:0 -4px}
  .post-cover img{aspect-ratio:16/10}
  .prose{font-size:17px}
  .prel .grid{grid-template-columns:minmax(0,1fr);gap:18px}
  .prel .grid>a{display:grid;grid-template-columns:112px minmax(0,1fr);column-gap:14px;align-items:start}
  .prel .grid>a .ph{grid-row:1 / span 4;aspect-ratio:1;margin:0;border-radius:14px}
  .prel h3{font-size:16.5px;margin:2px 0 4px}
  .prel p{display:none}
}
</style>
<main class="wrap pw">
  <?php if ($preview): ?><p class="preview-bar">Preview: this post is <?= e(strtolower(\App\Repos\Posts::STATUSES[$p['status']] ?? $p['status'])) ?> and readers cannot see it yet.</p><?php endif; ?>
  <nav class="crumbs" aria-label="Breadcrumb"><a href="/blog">Blog</a><?php if ($p['category']): ?><span>/</span><a href="/blog/category/<?= e($p['category_slug']) ?>"><?= e($p['category']) ?></a><?php endif; ?></nav>
  <header class="post-h">
    <?php if ($p['category']): ?><a class="bcat" href="/blog/category/<?= e($p['category_slug']) ?>"><?= e($p['category']) ?></a><?php endif; ?>
    <h1><?= e($p['title']) ?></h1>
    <?php if ($p['excerpt']): ?><p class="lead"><?= e($p['excerpt']) ?></p><?php endif; ?>
    <?php $by = (string) ($p['author'] ?: 'inoutin'); ?>
    <p class="meta"><span class="av" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($by, 0, 1))) ?></span><span>By <b><?= e($by) ?></b></span><span aria-hidden="true">·</span><time datetime="<?= e(gmdate('Y-m-d', strtotime((string) $p['publish_at']))) ?>"><?= e(date('j F Y', strtotime((string) $p['publish_at']))) ?></time><?php if ($updated): ?><span aria-hidden="true">·</span><span>Updated <?= e(date('j F Y', strtotime((string) $p['updated_at']))) ?></span><?php endif; ?><span aria-hidden="true">·</span><span><?= (int) $p['reading_min'] ?> min read</span></p>
  </header>
  <?php if ($p['cover_file']): ?>
    <figure class="post-cover"><img src="/media/b/<?= e($p['cover_file']) ?>.jpg" alt="<?= e((string) $p['cover_alt']) ?>" width="1600" height="686" fetchpriority="high" decoding="async"></figure>
    <?php if ($p['cover_credit']): ?><p class="post-credit">Photo: <?= e($p['cover_credit']) ?></p><?php endif; ?>
  <?php endif; ?>

  <div class="pgrid">
    <article class="pbody">
      <div class="prose"><?= $body ?></div>
      <?php if ($tags): ?><div class="ptags"><?php foreach ($tags as $t): ?><a href="/blog/tag/<?= e($t['slug']) ?>">#<?= e($t['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
      <div class="share"><b>Share</b>
        <?php foreach ($share as $label => $href): ?><a href="<?= e($href) ?>" target="_blank" rel="noopener nofollow"><?= e($label) ?></a><?php endforeach; ?>
        <button type="button" data-copy="<?= e($url) ?>">Copy link</button>
      </div>
    </article>

    <aside class="paside" aria-label="About this story">
      <?php if (count($toc) >= 2): ?>
        <nav class="sbox toc" aria-labelledby="toc-h"><h2 id="toc-h">On this page</h2><ol>
          <?php foreach ($toc as $id => $text): ?><li><a href="#<?= e($id) ?>"><?= e($text) ?></a></li><?php endforeach; ?>
        </ol></nav>
      <?php endif; ?>
      <?php if ($places): ?>
        <section class="sbox splaces" aria-labelledby="pl-h"><h2 id="pl-h">Places in this story</h2>
          <?php foreach ($places as $pl): ?>
            <a href="/destinations/<?= e($pl['country_slug']) ?>/<?= e($pl['slug']) ?>"><span class="th"><?php if ($pl['image_file'] && $pl['image_license']): ?><img src="/media/d/<?= (int) $pl['id'] ?>" alt="" loading="lazy" decoding="async" width="58" height="58"><?php endif; ?></span><span><b><?= e($pl['name']) ?></b><span><?= e($pl['country']) ?></span></span></a>
          <?php endforeach; ?>
        </section>
      <?php endif; ?>
      <section class="sbox scta" aria-labelledby="cta-h"><h2 id="cta-h">Plan it</h2>
        <p>Turn this story into a day-by-day plan with real travel times between each stop.</p>
        <a class="btn primary" href="/plan">Plan a trip</a>
      </section>
    </aside>

    <div class="pafter">
    <?php if ($commentsOn || $comments): ?>
      <section class="pcom" id="comments" aria-labelledby="cm-h">
        <h2 id="cm-h"><?= count($comments) ? count($comments) . ' ' . (count($comments) === 1 ? 'comment' : 'comments') : 'Comments' ?></h2>
        <?php foreach ($comments as $c): ?>
          <div class="cmt"><b><?= e($c['display_name']) ?></b><time datetime="<?= e(gmdate('Y-m-d', strtotime((string) $c['created_at']))) ?>"><?= e(date('j M Y', strtotime((string) $c['created_at']))) ?></time><p><?= e($c['body']) ?></p></div>
        <?php endforeach; ?>
        <?php if ($commentsOn): ?>
          <?php if (!$me): ?>
            <p style="margin:18px 0 0"><a class="btn ghost small" href="/signin?next=<?= e(rawurlencode('/blog/' . $p['slug'] . '#comments')) ?>">Sign in to comment</a> <span class="muted" style="font-size:14px">Free, and the same account you use for reviews.</span></p>
          <?php else: ?>
            <?php if ($myPending): ?><p class="muted" style="font-size:14px;margin:14px 0 0">You have <?= $myPending === 1 ? 'a comment' : $myPending . ' comments' ?> waiting for an editor.</p><?php endif; ?>
            <form class="cform" method="post" action="/blog/<?= e($p['slug']) ?>/comment" style="margin-top:18px"><?= \App\Core\Session::csrfField() ?>
              <label for="cbody" style="display:block;font-weight:700;margin-bottom:6px">Add a comment as <?= e($me['display_name']) ?></label>
              <textarea id="cbody" name="body" minlength="10" maxlength="2000" required placeholder="Share a tip, a question or your own experience"></textarea>
              <p class="muted" style="font-size:13px;margin:6px 0 10px">Be kind and helpful. No links or contact details. Follow the <a href="/review-guidelines">community guidelines</a>.</p>
              <button class="btn primary small" type="submit">Post comment</button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </section>
    <?php endif; ?>
    </div>
  </div>

  <?php if ($related): ?>
    <section class="prel" aria-labelledby="rel-h">
      <div class="head"><h2 id="rel-h">Keep reading</h2><a href="/blog">All stories</a></div>
      <div class="grid">
        <?php foreach (array_slice($related, 0, 3) as $r): ?>
          <a href="/blog/<?= e($r['slug']) ?>"><div class="ph"><?php if ($r['cover_file']): ?><img src="/media/b/<?= e($r['cover_file']) ?>.jpg?s=m" alt="" loading="lazy" decoding="async" width="460" height="288"><?php endif; ?></div><?php if (!empty($r['category'])): ?><div class="cat"><?= e($r['category']) ?></div><?php endif; ?><h3><?= e($r['title']) ?></h3><?php if (!empty($r['excerpt'])): ?><p><?= e($r['excerpt']) ?></p><?php endif; ?><span><?= (int) $r['reading_min'] ?> min read</span></a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>
<script>
// highlight the section being read in "On this page"
(function () {
  var links = [].slice.call(document.querySelectorAll('.toc a'));
  if (!links.length || !('IntersectionObserver' in window)) return;
  var map = {}; links.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
  var io = new IntersectionObserver(function (es) {
    es.forEach(function (en) {
      if (en.isIntersecting) { links.forEach(function (a) { a.classList.remove('on'); }); var a = map[en.target.id]; if (a) a.classList.add('on'); }
    });
  }, { rootMargin: '-90px 0px -70% 0px' });
  Object.keys(map).forEach(function (id) { var h = document.getElementById(id); if (h) io.observe(h); });
})();
document.querySelectorAll('[data-copy]').forEach(function (b) {
  b.addEventListener('click', function () {
    var t = b.getAttribute('data-copy');
    (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { b.textContent = 'Copied'; }, function () { window.prompt('Copy this link', t); });
  });
});
</script>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
