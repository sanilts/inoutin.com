<?php
/**
 * Console > Posts: tabs by status plus Trash, search and filters, bulk actions, row actions, pages.
 * @var array $rows @var int $total @var ?string $status @var array $f @var int $page @var array $counts @var int $trash
 * @var bool $mine @var array $categories @var array $authors @var bool $canPublish
 */
use App\Core\Session;
use App\Repos\Posts;

$heading = $mine ? 'My posts' : 'Posts';
$headActions = '<a class="btn primary small" href="' . e(cu('/blog/new')) . '"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" style="margin-right:6px"><path d="M12 5v14M5 12h14"/></svg>Write a post</a>';
$isTrash = $status === 'trash';
$csrf = Session::csrfField();

// the current list address, with some values changed (used for tabs, filters, sorting and pages)
$cur = ['status' => $status, 'q' => $f['q'], 'category' => $f['category'], 'author' => $f['author'], 'sort' => $f['sort'] !== 'updated' ? $f['sort'] : null, 'per' => $f['per'] !== 25 ? $f['per'] : null, 'page' => $page > 1 ? $page : null];
$qs = static fn(array $o = []) => (($q2 = http_build_query(array_filter(array_merge($cur, $o), static fn($v) => $v !== null && $v !== ''))) ? '?' . $q2 : '');
$link = static fn(array $o = []) => cu('/blog') . $qs($o);
$back = $qs();
$pages = (int) max(1, ceil($total / $f['per']));
$from = $total ? ($page - 1) * $f['per'] + 1 : 0;
$to = min($total, $page * $f['per']);
$filtered = $f['q'] !== '' || $f['category'] || $f['author'];
$zone = \App\Controllers\Console\BlogController::zone();
$local = static fn(?string $utc, string $fmt) => $utc ? (new DateTime($utc, new DateTimeZone('UTC')))->setTimezone($zone)->format($fmt) : '';
$ago = static function (?string $utc): string {
    if (!$utc) {
        return '';
    }
    $s = time() - strtotime($utc . ' UTC');
    return match (true) {
        $s < 60 => 'just now',
        $s < 3600 => (int) ($s / 60) . ' min ago',
        $s < 86400 => (int) ($s / 3600) . ' h ago',
        $s < 86400 * 7 => (int) ($s / 86400) . ($s < 172800 ? ' day ago' : ' days ago'),
        default => date('j M Y', strtotime($utc . ' UTC')),
    };
};
$ico = static fn(string $d, int $s = 16) => '<svg viewBox="0 0 24 24" width="' . $s . '" height="' . $s . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
$I = [
    'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
    'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
    'edit' => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
    'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 012-2h8"/>',
    'undo' => '<path d="M9 14L4 9l5-5"/><path d="M4 9h11a5 5 0 010 10h-3"/>',
    'star' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
    'doc' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/>',
    'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
    'chat' => '<path d="M4 5h16v11H9l-5 4z"/>',
    'chev' => '<path d="M9 6l6 6-6 6"/>',
    'chevl' => '<path d="M15 6l-6 6 6 6"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
];

// undo right after a post went to the trash
if (!empty($flash[2]['undo']) || !empty($flash[2]['undo_ids'])) {
    $ids = !empty($flash[2]['undo']) ? [(int) $flash[2]['undo']] : array_map('intval', $flash[2]['undo_ids']);
    $flashExtra = '<form method="post" action="' . e(cu('/blog/bulk')) . '" class="pl-undo">' . $csrf . '<input type="hidden" name="do" value="restore"><input type="hidden" name="back" value="' . e($back) . '">'
        . implode('', array_map(static fn($i) => '<input type="hidden" name="ids[]" value="' . $i . '">', $ids)) . '<button type="submit">' . $ico($I['undo'], 15) . 'Undo</button></form>';
}
require APP_PATH . '/Views/console/_top.php';
?>
<style>
.pl-tabs{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:0 0 14px}
.pl-tabs a{display:inline-flex;align-items:center;gap:7px;padding:8px 14px;border-radius:99px;color:var(--muted);font-weight:700;font-size:14px;text-decoration:none;border:1px solid transparent;transition:background .15s,color .15s}
.pl-tabs a:hover{background:#fff;color:var(--ink);border-color:var(--line)}
.pl-tabs a[aria-current]{background:var(--ink);color:#fff}
.pl-tabs a small{display:inline-grid;place-items:center;min-width:22px;height:20px;padding:0 6px;border-radius:99px;background:#EEF0F6;color:#454962;font-size:11.5px;font-weight:800}
.pl-tabs a[aria-current] small{background:rgba(255,255,255,.18);color:#fff}
.pl-tabs a.review small{background:#FFF1DB;color:#8A4B00}
.pl-tabs .sp{flex:1}
.pl-tabs a.trash svg{opacity:.8}
.pl-tabs a.trash[aria-current]{background:#A3123F}
.pl-card{background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 1px 2px rgba(14,16,36,.04),0 8px 24px -18px rgba(14,16,36,.18);overflow:hidden}
.pl-tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:14px 16px;border-bottom:1px solid var(--line)}
.pl-search{position:relative;flex:1 1 240px;max-width:360px}
.pl-search svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted)}
.pl-search input{width:100%;font:inherit;font-size:14px;padding:9px 12px 9px 36px;border:1px solid var(--line);border-radius:11px;background:#FAFAFD;transition:border-color .15s,background .15s}
.pl-search input:focus{background:#fff;border-color:var(--hibiscus);outline:none;box-shadow:0 0 0 3px var(--hibiscus-soft)}
.pl-tools select{font:inherit;font-size:14px;padding:9px 30px 9px 12px;border:1px solid var(--line);border-radius:11px;background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%235A5F7A' stroke-width='2.4'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E") no-repeat right 9px center/14px;appearance:none;color:var(--ink);cursor:pointer;max-width:200px}
.pl-tools .clear{font-size:13.5px;font-weight:700;color:var(--muted);text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.pl-tools .clear:hover{color:var(--hibiscus-dark)}
.pl-tools .grow{flex:1}
.pl-note{display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:space-between;padding:12px 16px;background:#FFF5F7;border-bottom:1px solid #FBD5DF;color:#7A1235;font-size:13.5px;font-weight:600}
.pl-bulk{display:none;align-items:center;gap:8px;flex-wrap:wrap;padding:10px 16px;background:var(--ink);color:#fff;position:sticky;top:0;z-index:5}
.pl-bulk.on{display:flex;animation:plIn .18s ease}
.pl-bulk b{font-size:14px;margin-right:6px}
.pl-bulk button{display:inline-flex;align-items:center;gap:6px;font:inherit;font-size:13.5px;font-weight:700;padding:7px 12px;border-radius:9px;border:1px solid rgba(255,255,255,.22);background:rgba(255,255,255,.08);color:#fff;cursor:pointer}
.pl-bulk button:hover{background:rgba(255,255,255,.18)}
.pl-bulk button.bad{border-color:#FF8FB3;color:#FFC2D4}
.pl-bulk button.bad:hover{background:#A3123F;color:#fff;border-color:#A3123F}
.pl-bulk .x{margin-left:auto;background:none;border:0}
@keyframes plIn{from{opacity:0;transform:translateY(-4px)}}
.pl-tbl{width:100%;border-collapse:collapse;font-size:14px}
.pl-tbl th{position:sticky;top:0;background:#FAFAFD;text-align:left;font-size:11.5px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);padding:10px 12px;border-bottom:1px solid var(--line);white-space:nowrap}
.pl-tbl th a{color:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
.pl-tbl th a:hover,.pl-tbl th a.on{color:var(--ink)}
.pl-tbl td{padding:12px;border-bottom:1px solid var(--line);vertical-align:middle}
.pl-tbl tr:last-child td{border-bottom:0}
.pl-tbl tbody tr{transition:background .12s}
.pl-tbl tbody tr:hover{background:#FBFBFE}
.pl-tbl tbody tr.sel{background:#FFF5F8}
.pl-tbl .num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.pl-tbl .ck{width:44px;padding-right:0}
.pl-ck{appearance:none;width:18px;height:18px;border:2px solid #C9CBDA;border-radius:5px;cursor:pointer;display:grid;place-items:center;margin:0;background:#fff;transition:all .12s}
.pl-ck:hover{border-color:var(--hibiscus)}
.pl-ck:checked,.pl-ck:indeterminate{background:var(--hibiscus);border-color:var(--hibiscus)}
.pl-ck:checked::after{content:"";width:5px;height:9px;border:solid #fff;border-width:0 2.4px 2.4px 0;transform:rotate(45deg) translate(-1px,-1px)}
.pl-ck:indeterminate::after{content:"";width:9px;height:2.4px;background:#fff;border-radius:2px}
.pl-post{display:flex;gap:14px;align-items:center;min-width:300px}
.pl-thumb{flex:none;width:72px;height:50px;border-radius:10px;object-fit:cover;background:linear-gradient(135deg,var(--hibiscus-soft),#FFF1DB);display:grid;place-items:center;color:var(--hibiscus-dark)}
.pl-t{min-width:0}
.pl-t a.title{font-weight:700;color:var(--ink);text-decoration:none;font-size:15px;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.pl-t a.title:hover{color:var(--hibiscus-dark)}
.pl-meta{display:flex;flex-wrap:wrap;gap:4px 10px;align-items:center;font-size:12.5px;color:var(--muted);margin-top:3px}
.pl-meta a{color:var(--muted);text-decoration:none}
.pl-meta a:hover{color:var(--hibiscus-dark);text-decoration:underline}
.pl-meta .feat{display:inline-flex;align-items:center;gap:3px;color:#B7791F;font-weight:700}
.pl-acts{display:flex;gap:2px;margin-top:4px;opacity:0;transform:translateY(-2px);transition:opacity .15s,transform .15s}
tr:hover .pl-acts,tr:focus-within .pl-acts{opacity:1;transform:none}
.pl-acts a,.pl-acts button{display:inline-flex;align-items:center;gap:5px;font:inherit;font-size:12.5px;font-weight:700;padding:3px 8px;border-radius:7px;color:var(--muted);text-decoration:none;background:none;border:0;cursor:pointer}
.pl-acts a:hover,.pl-acts button:hover{background:#F1F2F8;color:var(--ink)}
.pl-acts .bad:hover{background:#FDE7EC;color:#A3123F}
.pl-st{display:inline-flex;align-items:center;gap:6px;padding:4px 10px 4px 8px;border-radius:99px;font-size:12.5px;font-weight:800;white-space:nowrap;background:#EEF0F6;color:#454962}
.pl-st::before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
.pl-st.published{background:#E2F6EC;color:#0B6B47}.pl-st.review{background:#FFF1DB;color:#8A4B00}.pl-st.scheduled{background:#E6EEFF;color:#2B4FA8}.pl-st.draft{background:#EEF0F6;color:#5A5F7A}.pl-st.trash{background:#FDE7EC;color:#A3123F}
.pl-sub{display:block;font-size:12px;color:var(--muted);margin-top:4px;white-space:nowrap}
.pl-cat{display:inline-block;font-size:13px;font-weight:600;color:var(--ink);background:#F4F5FA;padding:3px 9px;border-radius:8px;white-space:nowrap}
.pl-left{font-size:12px;font-weight:800;padding:3px 8px;border-radius:8px;background:#FFF1DB;color:#8A4B00;white-space:nowrap}
.pl-left.soon{background:#FDE7EC;color:#A3123F}
.pl-foot{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;padding:12px 16px;border-top:1px solid var(--line);font-size:13.5px;color:var(--muted)}
.pl-foot select{font:inherit;font-size:13.5px;padding:5px 8px;border:1px solid var(--line);border-radius:8px;background:#fff}
.pl-pages{display:flex;gap:4px;align-items:center}
.pl-pages a,.pl-pages span{display:inline-grid;place-items:center;min-width:34px;height:34px;padding:0 8px;border-radius:9px;font-weight:700;text-decoration:none;color:var(--ink);border:1px solid var(--line);background:#fff}
.pl-pages a:hover{border-color:var(--hibiscus);color:var(--hibiscus-dark)}
.pl-pages span.on{background:var(--ink);color:#fff;border-color:var(--ink)}
.pl-pages span.gap{border:0;background:none;min-width:16px}
.pl-pages .off{opacity:.4;pointer-events:none}
.pl-empty{text-align:center;padding:56px 20px}
.pl-empty .art{display:inline-grid;place-items:center;width:76px;height:76px;border-radius:22px;background:var(--hibiscus-soft);color:var(--hibiscus-dark);margin-bottom:14px}
.pl-empty h2{margin:0 0 6px;font-size:19px}
.pl-empty p{margin:0 auto 16px;color:var(--muted);max-width:420px}
.pl-undo{display:inline;margin-left:10px}
.pl-undo button{display:inline-flex;align-items:center;gap:5px;font:inherit;font-weight:800;font-size:13.5px;padding:4px 10px;border-radius:8px;border:1px solid currentColor;background:none;color:inherit;cursor:pointer}
.flash{display:flex;align-items:center;flex-wrap:wrap;gap:6px}
@media (max-width:900px){
  .pl-tbl thead{display:none}
  .pl-tbl,.pl-tbl tbody,.pl-tbl tr,.pl-tbl td{display:block}
  .pl-tbl tr{position:relative;padding:12px 14px 12px 48px;border-bottom:1px solid var(--line)}
  .pl-tbl td{padding:0;border:0}
  .pl-tbl td.ck{position:absolute;left:14px;top:16px;width:auto}
  .pl-tbl td.num,.pl-tbl td.st,.pl-tbl td.cat{display:inline-block;margin:8px 10px 0 0;text-align:left;font-size:12.5px;color:var(--muted)}
  .pl-tbl td[data-l]::before{content:attr(data-l) " ";font-weight:700}
  .pl-post{min-width:0}
  .pl-acts{opacity:1;transform:none}
}
</style>

<nav class="pl-tabs" aria-label="Filter by status">
  <a href="<?= e($link(['status' => null, 'page' => null])) ?>"<?= $status === null ? ' aria-current="page"' : '' ?>>All <small><?= array_sum($counts) ?></small></a>
  <?php foreach (Posts::STATUSES as $k => $label): ?>
    <a class="<?= $k === 'review' && $counts[$k] ? 'review' : '' ?>" href="<?= e($link(['status' => $k, 'page' => null])) ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?> <small><?= (int) $counts[$k] ?></small></a>
  <?php endforeach; ?>
  <span class="sp"></span>
  <a class="trash" href="<?= e($link(['status' => 'trash', 'page' => null])) ?>"<?= $isTrash ? ' aria-current="page"' : '' ?>><?= $ico($I['trash'], 15) ?>Trash <small><?= (int) $trash ?></small></a>
</nav>

<div class="pl-card">
  <form class="pl-tools" method="get" action="<?= e(cu('/blog')) ?>" role="search">
    <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <label class="pl-search"><?= $ico($I['search']) ?><span class="sr-only">Search posts</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search by title or address"></label>
    <?php if ($categories): ?>
      <label><span class="sr-only">Category</span><select name="category" data-auto><option value="">All categories</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $f['category'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
    <?php endif; ?>
    <?php if (count($authors) > 1): ?>
      <label><span class="sr-only">Author</span><select name="author" data-auto><option value="">All authors</option><?php foreach ($authors as $a): ?><option value="<?= (int) $a['id'] ?>"<?= (int) $f['author'] === (int) $a['id'] ? ' selected' : '' ?>><?= e($a['display_name']) ?></option><?php endforeach; ?></select></label>
    <?php endif; ?>
    <label><span class="sr-only">Sort by</span><select name="sort" data-auto><?php foreach (Posts::SORTS as $k => $label): ?><option value="<?= e($k) ?>"<?= $f['sort'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
    <?php if ($f['per'] !== 25): ?><input type="hidden" name="per" value="<?= (int) $f['per'] ?>"><?php endif; ?>
    <?php if ($filtered): ?><a class="clear" href="<?= e($link(['q' => null, 'category' => null, 'author' => null, 'page' => null])) ?>"><?= $ico($I['x'], 14) ?>Clear filters</a><?php endif; ?>
    <span class="grow"></span>
    <noscript><button class="btn small ghost">Apply</button></noscript>
  </form>

  <?php if ($isTrash): ?>
    <div class="pl-note">
      <span>Posts in the trash are off the site. They are deleted for good <?= Posts::TRASH_DAYS ?> days after they were trashed.</span>
      <?php if ($canPublish && $trash): ?>
        <form method="post" action="<?= e(cu('/blog/empty-trash')) ?>" onsubmit="return confirm('Delete all <?= (int) $trash ?> posts in the trash for good? This cannot be undone.')"><?= $csrf ?><button class="btn danger small" type="submit"><?= $ico($I['trash'], 15) ?>&nbsp;Empty trash</button></form>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($rows): ?>
  <form method="post" action="<?= e(cu('/blog/bulk')) ?>" id="plForm">
    <?= $csrf ?><input type="hidden" name="back" value="<?= e($back) ?>">
    <div class="pl-bulk" id="plBulk" role="toolbar" aria-label="Actions for ticked posts">
      <b><span id="plN">0</span> selected</b>
      <?php if ($isTrash): ?>
        <button name="do" value="restore"><?= $ico($I['undo'], 15) ?>Restore</button>
        <?php if ($canPublish): ?><button name="do" value="destroy" class="bad" data-confirm="Delete the ticked posts for good? This cannot be undone."><?= $ico($I['trash'], 15) ?>Delete for good</button><?php endif; ?>
      <?php else: ?>
        <?php if ($canPublish): ?>
          <button name="do" value="publish" data-confirm="Publish the ticked posts now?">Publish</button>
          <button name="do" value="draft">Move to draft</button>
          <button name="do" value="feature"><?= $ico($I['star'], 15) ?>Feature</button>
          <button name="do" value="unfeature">Unfeature</button>
        <?php endif; ?>
        <button name="do" value="trash" class="bad"><?= $ico($I['trash'], 15) ?>Move to trash</button>
      <?php endif; ?>
      <button type="button" class="x" id="plClear" aria-label="Clear selection"><?= $ico($I['x']) ?></button>
    </div>

    <div style="overflow-x:auto">
    <table class="pl-tbl">
      <thead><tr>
        <th class="ck"><input type="checkbox" class="pl-ck" id="plAll" aria-label="Tick all posts on this page"></th>
        <th><a href="<?= e($link(['sort' => 'title', 'page' => null])) ?>" class="<?= $f['sort'] === 'title' ? 'on' : '' ?>">Post</a></th>
        <th>Status</th>
        <th>Category</th>
        <?php if ($isTrash): ?>
          <th>Trashed</th><th>Deleted in</th>
        <?php else: ?>
          <th class="num"><a href="<?= e($link(['sort' => 'views', 'page' => null])) ?>" class="<?= $f['sort'] === 'views' ? 'on' : '' ?>">Views</a></th>
          <th class="num"><a href="<?= e($link(['sort' => 'comments', 'page' => null])) ?>" class="<?= $f['sort'] === 'comments' ? 'on' : '' ?>">Comments</a></th>
          <th class="num"><a href="<?= e($link(['sort' => null, 'page' => null])) ?>" class="<?= $f['sort'] === 'updated' ? 'on' : '' ?>">Updated</a></th>
        <?php endif; ?>
      </tr></thead>
      <tbody>
      <?php foreach ($rows as $p):
          $id = (int) $p['id'];
          $live = in_array($p['status'], ['published', 'scheduled'], true);
          $st = $isTrash ? (string) $p['trashed_from'] : (string) $p['status'];
          $editUrl = cu('/blog/' . $id . '/edit'); ?>
        <tr>
          <td class="ck"><input type="checkbox" class="pl-ck" name="ids[]" value="<?= $id ?>" aria-label="Tick <?= e($p['title']) ?>"></td>
          <td>
            <div class="pl-post">
              <?php if ($p['cover_file']): ?><img class="pl-thumb" src="/media/b/<?= e($p['cover_file']) ?>.jpg?s=m" alt="" loading="lazy"><?php else: ?><span class="pl-thumb" aria-hidden="true"><?= $ico($I['doc'], 20) ?></span><?php endif; ?>
              <div class="pl-t">
                <?php if ($isTrash): ?><span class="title" style="font-weight:700;font-size:15px"><?= e($p['title']) ?></span><?php else: ?><a class="title" href="<?= e($editUrl) ?>"><?= e($p['title']) ?></a><?php endif; ?>
                <div class="pl-meta">
                  <?php if ($p['featured']): ?><span class="feat"><?= $ico($I['star'], 12) ?>Featured</span><?php endif; ?>
                  <?php if ($live && !$isTrash): ?><a href="<?= e(site_url('/blog/' . $p['slug'])) ?>" target="_blank" rel="noopener">/blog/<?= e($p['slug']) ?></a><?php else: ?><span>/blog/<?= e($p['slug']) ?></span><?php endif; ?>
                  <?php if (!$mine && $p['author']): ?><span>by <?= e($p['author']) ?></span><?php endif; ?>
                  <span><?= (int) $p['reading_min'] ?> min read</span>
                </div>
                <div class="pl-acts">
                  <?php if ($isTrash): ?>
                    <button formaction="<?= e(cu('/blog/' . $id . '/restore')) ?>"><?= $ico($I['undo'], 14) ?>Restore</button>
                    <?php if ($canPublish): ?><button formaction="<?= e(cu('/blog/' . $id . '/destroy')) ?>" class="bad" data-confirm="Delete &quot;<?= e($p['title']) ?>&quot; for good? This cannot be undone."><?= $ico($I['trash'], 14) ?>Delete for good</button><?php endif; ?>
                  <?php else: ?>
                    <a href="<?= e($editUrl) ?>"><?= $ico($I['edit'], 14) ?>Edit</a>
                    <?php if ($live): ?><a href="<?= e(site_url('/blog/' . $p['slug'])) ?>" target="_blank" rel="noopener"><?= $ico($I['eye'], 14) ?>View</a><?php endif; ?>
                    <button formaction="<?= e(cu('/blog/' . $id . '/duplicate')) ?>"><?= $ico($I['copy'], 14) ?>Duplicate</button>
                    <button formaction="<?= e(cu('/blog/' . $id . '/delete')) ?>" class="bad"><?= $ico($I['trash'], 14) ?>Trash</button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </td>
          <td class="st" data-l="">
            <span class="pl-st <?= e($st) ?>"><?= e($isTrash ? 'Was ' . strtolower(Posts::STATUSES[$st] ?? $st) : (Posts::STATUSES[$st] ?? $st)) ?></span>
            <?php if (!$isTrash && $st === 'scheduled' && $p['publish_at']): ?><span class="pl-sub"><?= $ico($I['clock'], 12) ?> <?= e($local($p['publish_at'], 'j M, H:i')) ?></span>
            <?php elseif (!$isTrash && $st === 'published' && $p['publish_at']): ?><span class="pl-sub"><?= e($local($p['publish_at'], 'j M Y')) ?></span><?php endif; ?>
          </td>
          <td class="cat"><?= $p['category'] ? '<span class="pl-cat">' . e($p['category']) . '</span>' : '<span class="muted">None</span>' ?></td>
          <?php if ($isTrash):
              $left = max(0, Posts::TRASH_DAYS - (int) floor((time() - strtotime($p['trashed_at'] . ' UTC')) / 86400)); ?>
            <td class="num" data-l="Trashed" style="text-align:left"><span title="<?= e($local($p['trashed_at'], 'j M Y, H:i')) ?>"><?= e($ago($p['trashed_at'])) ?></span><?= $p['trashed_by_name'] ? '<span class="pl-sub">by ' . e($p['trashed_by_name']) . '</span>' : '' ?></td>
            <td class="num" data-l="Deleted in" style="text-align:left"><span class="pl-left<?= $left <= 5 ? ' soon' : '' ?>"><?= $left ?> <?= $left === 1 ? 'day' : 'days' ?></span></td>
          <?php else: ?>
            <td class="num" data-l="Views"><?= number_format((int) $p['views']) ?></td>
            <td class="num" data-l="Comments"><?php if ((int) $p['comments']): ?><a href="<?= e(cu('/blog/comments')) ?>" style="color:inherit;text-decoration:none;display:inline-flex;gap:4px;align-items:center"><?= $ico($I['chat'], 13) ?><?= (int) $p['comments'] ?></a><?php else: ?><span class="muted">0</span><?php endif; ?></td>
            <td class="num" data-l="Updated"><span title="<?= e($local((string) $p['updated_at'], 'j M Y, H:i')) ?>"><?= e($ago((string) $p['updated_at'])) ?></span></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </form>

  <div class="pl-foot">
    <span>Showing <b style="color:var(--ink)"><?= $from ?>–<?= $to ?></b> of <b style="color:var(--ink)"><?= number_format($total) ?></b> <?= $total === 1 ? 'post' : 'posts' ?></span>
    <span style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
      <label>Rows <select onchange="location.href=this.value"><?php foreach ([10, 25, 50, 100] as $n): ?><option value="<?= e($link(['per' => $n === 25 ? null : $n, 'page' => null])) ?>"<?= $f['per'] === $n ? ' selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></label>
      <?php if ($pages > 1): ?>
        <nav class="pl-pages" aria-label="Pages">
          <a class="<?= $page <= 1 ? 'off' : '' ?>" href="<?= e($link(['page' => $page - 1 > 1 ? $page - 1 : null])) ?>" aria-label="Previous page"><?= $ico($I['chevl']) ?></a>
          <?php $shown = array_unique(array_filter([1, $page - 1, $page, $page + 1, $pages], static fn($n) => $n >= 1 && $n <= $pages)); sort($shown); $prev = 0;
          foreach ($shown as $n): if ($n - $prev > 1): ?><span class="gap">…</span><?php endif; $prev = $n; ?>
            <?= $n === $page ? '<span class="on" aria-current="page">' . $n . '</span>' : '<a href="' . e($link(['page' => $n > 1 ? $n : null])) . '">' . $n . '</a>' ?>
          <?php endforeach; ?>
          <a class="<?= $page >= $pages ? 'off' : '' ?>" href="<?= e($link(['page' => $page + 1])) ?>" aria-label="Next page"><?= $ico($I['chev']) ?></a>
        </nav>
      <?php endif; ?>
    </span>
  </div>

  <?php else: ?>
    <div class="pl-empty">
      <?php if ($filtered): ?>
        <span class="art"><?= $ico($I['search'], 34) ?></span><h2>No posts match</h2><p>Try other words, or clear the filters to see every post.</p>
        <a class="btn ghost small" href="<?= e($link(['q' => null, 'category' => null, 'author' => null, 'page' => null])) ?>">Clear filters</a>
      <?php elseif ($isTrash): ?>
        <span class="art"><?= $ico($I['trash'], 34) ?></span><h2>The trash is empty</h2><p>Posts you move to the trash wait here for <?= Posts::TRASH_DAYS ?> days, so you can restore them if you change your mind.</p>
      <?php else: ?>
        <span class="art"><?= $ico($I['doc'], 34) ?></span><h2><?= $status ? 'Nothing ' . e(strtolower(Posts::STATUSES[$status])) . ' right now' : 'No posts yet' ?></h2><p>Travel guides, itineraries and tips help people find inoutin and plan better trips.</p>
        <a class="btn primary small" href="<?= e(cu('/blog/new')) ?>">Write a post</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<script>
(function () {
  document.querySelectorAll('select[data-auto]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });
  var form = document.getElementById('plForm');
  if (!form) { return; }
  var all = document.getElementById('plAll'), bar = document.getElementById('plBulk'), n = document.getElementById('plN');
  var boxes = [].slice.call(form.querySelectorAll('tbody .pl-ck')), last = null;
  function sync() {
    var c = boxes.filter(function (b) { return b.checked; }).length;
    boxes.forEach(function (b) { b.closest('tr').classList.toggle('sel', b.checked); });
    n.textContent = c; bar.classList.toggle('on', c > 0);
    all.checked = c > 0 && c === boxes.length; all.indeterminate = c > 0 && c < boxes.length;
  }
  all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); sync(); });
  boxes.forEach(function (b, i) {
    b.addEventListener('click', function (e) { // shift-click ticks a range
      if (e.shiftKey && last !== null) { var a = Math.min(last, i), z = Math.max(last, i); for (var k = a; k <= z; k++) { boxes[k].checked = b.checked; } }
      last = i; sync();
    });
  });
  document.getElementById('plClear').addEventListener('click', function () { boxes.forEach(function (b) { b.checked = false; }); sync(); });
  form.addEventListener('submit', function (e) {
    var btn = e.submitter;
    if (btn && btn.dataset.confirm && !confirm(btn.dataset.confirm)) { e.preventDefault(); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && bar.classList.contains('on')) { document.getElementById('plClear').click(); } });
  sync();
})();
</script>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
