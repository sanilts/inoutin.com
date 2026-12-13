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
$updated = $p['first_published_at'] && strtotime((string) $p['updated_at']) - strtotime((string) $p['first_published_at']) > 86400 * 2; ?>
<style>
.post{max-width:760px;margin:0 auto}
.post-h{margin:12px 0 22px}
.post-h .bcat{font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.07em;color:var(--hibiscus-dark);text-decoration:none}
.post-h h1{margin:10px 0 12px;font-size:clamp(30px,4.6vw,48px);line-height:1.12;letter-spacing:-.03em}
.post-h .lead{margin:0 0 14px;font-size:clamp(17px,1.8vw,20px);line-height:1.55;color:#454962}
.post-h .meta{font-size:14px;color:var(--muted);font-weight:600}
.post-cover{margin:0 calc(50% - min(50vw, 590px)) 8px;border-radius:24px;overflow:hidden;background:#F1F2F7}
.post-cover img{width:100%;height:auto;aspect-ratio:16/9;max-height:620px;object-fit:cover;display:block}
.post-credit{font-size:12.5px;color:var(--muted);text-align:right;margin:0 0 26px}
.prose{font-size:18px;line-height:1.75;color:#1E2138}
.prose p{margin:0 0 20px}
.prose h2{font-size:clamp(23px,2.6vw,29px);letter-spacing:-.02em;line-height:1.25;margin:40px 0 12px}
.prose h3{font-size:21px;margin:30px 0 10px}
.prose a{color:var(--hibiscus-dark);text-decoration:underline;text-underline-offset:3px}
.prose ul,.prose ol{margin:0 0 20px;padding-left:24px}.prose li{margin:6px 0}
.prose blockquote{margin:26px 0;padding:8px 22px;border-left:4px solid var(--hibiscus);font-size:20px;color:#2D3150;background:#FFF5F8;border-radius:0 16px 16px 0}
.prose figure{margin:28px 0}
.prose img{width:100%;height:auto;border-radius:18px;display:block}
.prose figcaption{font-size:14px;color:var(--muted);text-align:center;margin-top:8px}
.prose hr{border:0;border-top:1px solid var(--line);margin:34px 0}
.prose table{width:100%;border-collapse:collapse;margin:0 0 20px;font-size:16px;display:block;overflow-x:auto}
.prose th,.prose td{border:1px solid var(--line);padding:8px 10px;text-align:left}
.ptags{display:flex;flex-wrap:wrap;gap:8px;margin:30px 0 0}
.ptags a{padding:6px 12px;border-radius:99px;background:#F1F2F7;font-size:13.5px;font-weight:700;color:#454962;text-decoration:none}
.share{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:24px 0 0;padding:16px 0;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.share b{font-size:14px;margin-right:4px}
.share a,.share button{padding:7px 13px;border-radius:10px;border:1.5px solid var(--line);font:inherit;font-size:13.5px;font-weight:700;color:var(--ink);text-decoration:none;background:#fff;cursor:pointer}
.pplaces{margin:44px 0 0}
.pplaces h2,.prel h2,.pcom h2{font-size:24px;letter-spacing:-.02em;margin:0 0 16px}
.pplaces .cards{grid-template-columns:repeat(auto-fill,minmax(min(220px,100%),1fr))}
.prel{margin:52px 0 0}
.prel .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(230px,100%),1fr));gap:18px}
.prel a{text-decoration:none;color:inherit}
.prel .ph{aspect-ratio:3/2;border-radius:16px;overflow:hidden;background:linear-gradient(135deg,#FFE7EF,#E6EEFF);margin-bottom:10px}
.prel img{width:100%;height:100%;object-fit:cover;display:block}
.prel h3{margin:0 0 4px;font-size:17px;line-height:1.3}
.prel span{font-size:13px;color:var(--muted)}
.pcom{margin:52px 0 0}
.cmt{padding:16px 0;border-bottom:1px solid var(--line)}
.cmt b{font-size:15px}.cmt time{font-size:13px;color:var(--muted);margin-left:6px}
.cmt p{margin:6px 0 0;white-space:pre-wrap;line-height:1.6}
.cform textarea{width:100%;box-sizing:border-box;min-height:110px;font:inherit;font-size:16px;padding:12px 14px;border:1.5px solid #D9DAE3;border-radius:14px;resize:vertical}
.preview-bar{background:#FFF1DB;color:#8A4B00;border-radius:14px;padding:12px 16px;margin:16px 0 0;font-weight:700}
</style>
<main class="wrap">
  <?php if ($preview): ?><p class="preview-bar">Preview: this post is <?= e(strtolower(\App\Repos\Posts::STATUSES[$p['status']] ?? $p['status'])) ?> and readers cannot see it yet.</p><?php endif; ?>
  <article class="post">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/blog">Blog</a><?php if ($p['category']): ?><span>/</span><a href="/blog/category/<?= e($p['category_slug']) ?>"><?= e($p['category']) ?></a><?php endif; ?></nav>
    <header class="post-h">
      <?php if ($p['category']): ?><a class="bcat" href="/blog/category/<?= e($p['category_slug']) ?>"><?= e($p['category']) ?></a><?php endif; ?>
      <h1><?= e($p['title']) ?></h1>
      <?php if ($p['excerpt']): ?><p class="lead"><?= e($p['excerpt']) ?></p><?php endif; ?>
      <p class="meta">By <?= e($p['author'] ?: 'inoutin') ?> · <time datetime="<?= e(gmdate('Y-m-d', strtotime((string) $p['publish_at']))) ?>"><?= e(date('j F Y', strtotime((string) $p['publish_at']))) ?></time><?= $updated ? ' · Updated ' . e(date('j F Y', strtotime((string) $p['updated_at']))) : '' ?> · <?= (int) $p['reading_min'] ?> min read</p>
    </header>
  </article>
  <?php if ($p['cover_file']): ?>
    <div class="post" style="max-width:1180px"><figure class="post-cover" style="margin-left:0;margin-right:0"><img src="/media/b/<?= e($p['cover_file']) ?>.jpg" alt="<?= e((string) $p['cover_alt']) ?>" width="1600" height="900" fetchpriority="high" decoding="async"></figure>
    <?php if ($p['cover_credit']): ?><p class="post-credit">Photo: <?= e($p['cover_credit']) ?></p><?php endif; ?></div>
  <?php endif; ?>
  <article class="post">
    <div class="prose"><?= (string) $p['body'] ?></div>

    <?php if ($tags): ?><div class="ptags"><?php foreach ($tags as $t): ?><a href="/blog/tag/<?= e($t['slug']) ?>">#<?= e($t['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
    <div class="share"><b>Share</b>
      <?php foreach ($share as $label => $href): ?><a href="<?= e($href) ?>" target="_blank" rel="noopener nofollow"><?= e($label) ?></a><?php endforeach; ?>
      <button type="button" data-copy="<?= e($url) ?>">Copy link</button>
    </div>

    <?php if ($places): ?>
      <section class="pplaces" aria-labelledby="pl-h">
        <h2 id="pl-h">Places in this story</h2>
        <div class="cards">
          <?php foreach ($places as $pl): ?>
            <a class="card" href="/destinations/<?= e($pl['country_slug']) ?>/<?= e($pl['slug']) ?>">
              <div class="ph"><?php if ($pl['image_file'] && $pl['image_license']): ?><img src="/media/d/<?= (int) $pl['id'] ?>" alt="<?= e($pl['name']) ?>" loading="lazy" decoding="async" width="360" height="270"><?php endif; ?></div>
              <div class="body"><h3><?= e($pl['name']) ?></h3><p><?= e($pl['country']) ?></p></div>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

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
  </article>

  <?php if ($related): ?>
    <section class="prel post" style="max-width:1000px" aria-labelledby="rel-h">
      <h2 id="rel-h">Keep reading</h2>
      <div class="grid">
        <?php foreach ($related as $r): ?>
          <a href="/blog/<?= e($r['slug']) ?>"><div class="ph"><?php if ($r['cover_file']): ?><img src="/media/b/<?= e($r['cover_file']) ?>.jpg?s=m" alt="" loading="lazy" decoding="async" width="460" height="306"><?php endif; ?></div><h3><?= e($r['title']) ?></h3><span><?= (int) $r['reading_min'] ?> min read</span></a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
  <p style="text-align:center;margin:46px 0 0"><a class="btn ghost" href="/plan">Plan a trip with inoutin</a></p>
</main>
<script>
document.querySelectorAll('[data-copy]').forEach(function (b) {
  b.addEventListener('click', function () {
    var t = b.getAttribute('data-copy');
    (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { b.textContent = 'Copied'; }, function () { window.prompt('Copy this link', t); });
  });
});
</script>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
