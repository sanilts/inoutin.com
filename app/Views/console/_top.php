<?php
/**
 * Console frame: sidebar (menu by role) and top bar. Every console page starts with this and ends with console/_bottom.php.
 * @var ?string $heading  page heading; @var ?string $headActions  HTML for buttons on the right of the heading
 */
use App\Core\Auth;
use App\Core\Gate;

require APP_PATH . '/Views/partials/form-styles.php';
$me = Auth::user();
$path = strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?');
$cnt = static function (string $sql): int {
    try {
        return (int) \App\Core\DB::run($sql)->fetchColumn();
    } catch (\Throwable $e) {
        return 0;
    }
};
$badge = [
    'review'   => Gate::can('blog.publish') ? $cnt("SELECT COUNT(*) FROM posts WHERE status = 'review'") : 0,
    'comments' => Gate::can('comments') ? $cnt("SELECT COUNT(*) FROM post_comments WHERE status = 'pending'") : 0,
    'reviews'  => Gate::can('reviews') ? $cnt("SELECT COUNT(*) FROM reviews WHERE status = 'pending'") + $cnt('SELECT COUNT(*) FROM reviews WHERE report_count > 0 AND status = \'published\'') : 0,
];
$menu = [
    '' => [[cu('/'), 'Overview', 'console', 'home', 0]],
    'Blog' => [
        [cu('/blog'), 'Posts', 'blog.write', 'doc', $badge['review']],
        [cu('/blog/new'), 'Write a post', 'blog.write', 'pen', 0],
        [cu('/blog/terms'), 'Categories and tags', 'blog.terms', 'tag', 0],
        [cu('/blog/comments'), 'Comments', 'comments', 'chat', $badge['comments']],
    ],
    'Reports' => [
        [cu('/analytics'), 'Visitors', 'reports', 'chart', 0],
        [cu('/search-console'), 'Google search', 'reports', 'search', 0],
        [cu('/partner-clicks'), 'Partner clicks', 'reports', 'coin', 0],
    ],
    'Community' => [
        [cu('/reviews'), 'Reviews', 'reviews', 'star', $badge['reviews']],
        [cu('/members'), 'Members and roles', 'admin', 'users', 0],
    ],
    'Site' => [
        [cu('/partners'), 'Partners', 'admin', 'link', 0],
        [cu('/settings'), 'Integrations', 'admin', 'gear', 0],
        [cu('/redirects'), 'Redirects', 'admin', 'arrow', 0],
        [cu('/health'), 'Jobs and health', 'admin', 'pulse', 0],
        [cu('/activity'), 'Activity log', 'admin', 'list', 0],
    ],
];
$icons = [
    'home' => '<path d="M3 11l9-7 9 7v9a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1z"/>',
    'doc' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/>',
    'pen' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13 7l4 4"/>',
    'tag' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>',
    'chat' => '<path d="M4 5h16v11H9l-5 4z"/>',
    'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
    'coin' => '<circle cx="12" cy="12" r="9"/><path d="M15 9.5c-.5-1-1.6-1.5-3-1.5-1.7 0-3 .9-3 2s1.3 1.7 3 2 3 .9 3 2-1.3 2-3 2c-1.4 0-2.5-.5-3-1.5M12 6v12"/>',
    'star' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
    'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><circle cx="17.5" cy="9" r="2.5"/><path d="M17 14c2.3.2 4 1.8 4.5 4.5"/>',
    'link' => '<path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/>',
    'gear' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 11-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 110-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 114 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9a1.7 1.7 0 001.5 1H21a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1z"/>',
    'arrow' => '<path d="M4 12h14M13 6l6 6-6 6"/>',
    'pulse' => '<path d="M3 12h4l3-7 4 14 3-7h4"/>',
    'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
];
$active = static function (string $href) use ($path): bool {
    $root = cu('/');
    return $href === $root ? ($path === $root || $path === rtrim($root, '/')) : ($path === $href || ($href !== cu('/blog/new') && $href !== cu('/blog') && str_starts_with($path, $href . '/')) || ($href === cu('/blog') && preg_match('#^' . preg_quote(cu('/blog'), '#') . '/\d+/edit$#', $path)));
};
$roleLabel = Gate::ROLES[$me['role'] ?? ''] ?? '';
?>
<style>
body{background:#F5F6FA}
.cs{display:grid;grid-template-columns:248px minmax(0,1fr);min-height:100vh}
.cs-side{position:sticky;top:0;height:100vh;overflow-y:auto;background:var(--ink);color:#C9CBDA;padding:18px 14px 24px;display:flex;flex-direction:column;gap:4px}
.cs-brand{display:flex;align-items:center;gap:10px;color:#fff;font-weight:800;font-size:17px;text-decoration:none;padding:4px 10px 16px}
.cs-brand img{height:26px;width:auto}
.cs-brand small{font-weight:700;font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#FF8FB3;margin-left:2px}
.cs-sec{font-size:11px;font-weight:800;letter-spacing:.09em;text-transform:uppercase;color:#7F83A3;margin:16px 10px 6px}
.cs-side a.it{display:flex;align-items:center;gap:11px;padding:9px 10px;border-radius:10px;color:#D7D9E6;text-decoration:none;font-weight:600;font-size:14.5px}
.cs-side a.it:hover{background:rgba(255,255,255,.07);color:#fff}
.cs-side a.it[aria-current]{background:rgba(240,48,110,.18);color:#fff;box-shadow:inset 3px 0 0 var(--hibiscus)}
.cs-side svg{width:18px;height:18px;flex:none;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.cs-side .n{margin-left:auto;min-width:20px;padding:1px 7px;border-radius:99px;background:var(--hibiscus-btn);color:#fff;font-size:11.5px;font-weight:800;text-align:center}
.cs-me{margin-top:auto;padding:14px 10px 0;border-top:1px solid rgba(255,255,255,.1);font-size:13.5px}
.cs-me b{display:block;color:#fff;font-size:14px}
.cs-me .row{display:flex;gap:10px;margin-top:10px;flex-wrap:wrap}
.cs-me a,.cs-me button{color:#C9CBDA;font:inherit;font-size:13px;background:none;border:0;padding:0;cursor:pointer;text-decoration:underline}
.cs-body{min-width:0}
.cs-main{min-width:0;padding:26px clamp(16px,3vw,40px) 60px}
.cs-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin:0 0 22px}
.cs-head h1{margin:0;font-size:clamp(22px,2.4vw,28px);letter-spacing:-.02em}
.cs-head .acts{display:flex;flex-wrap:wrap;gap:8px}
.cs-top{display:none}
.card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:18px 20px;margin-bottom:18px;overflow-x:auto}
.card h2{margin:0 0 12px;font-size:17px;letter-spacing:-.01em}
.flash{padding:12px 16px;border-radius:12px;margin:0 0 18px;font-weight:600}
.flash.ok{background:#E2F6EC;color:#0B6B47}.flash.error{background:#FDE7EC;color:#A3123F}
.tbl{width:100%;border-collapse:collapse;font-size:14px}
.tbl th,.tbl td{text-align:left;padding:10px 8px;border-bottom:1px solid var(--line);vertical-align:top}
.tbl th{font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;font-weight:800}
.tbl td.num,.tbl th.num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.tbl tr:hover td{background:#FAFAFD}
.tabs{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 16px}
.tabs a{padding:7px 13px;border-radius:99px;border:1px solid var(--line);background:#fff;color:var(--ink);font-weight:700;font-size:13.5px;text-decoration:none}
.tabs a[aria-current]{background:var(--ink);color:#fff;border-color:var(--ink)}
.tabs a small{color:inherit;opacity:.7;font-weight:600}
.pill{display:inline-block;padding:2px 9px;border-radius:99px;font-size:12px;font-weight:800;background:#EEF0F6;color:#454962}
.pill.published{background:#E2F6EC;color:#0B6B47}.pill.review{background:#FFF1DB;color:#8A4B00}.pill.scheduled{background:#E6EEFF;color:#2B4FA8}.pill.draft{background:#EEF0F6;color:#454962}
.pill.pending{background:#FFF1DB;color:#8A4B00}.pill.declined{background:#FDE7EC;color:#A3123F}
.grid2{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px;margin-bottom:18px}
.stat{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px}
.stat b{display:block;font-size:26px;letter-spacing:-.02em}
.stat span{color:var(--muted);font-size:13.5px}
.ok-dot,.no-dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:8px}
.ok-dot{background:#14A06F}.no-dot{background:#E0A100}
.muted{color:var(--muted)}
.box{background:#fff}
@media (max-width:900px){
  .cs{grid-template-columns:minmax(0,1fr)}
  .cs-side{position:fixed;inset:0 auto 0 0;width:270px;z-index:60;transform:translateX(-100%);transition:transform .2s}
  .cs.open .cs-side{transform:none;box-shadow:0 0 0 100vmax rgba(14,16,36,.45)}
  .cs-top{display:flex;align-items:center;gap:12px;position:sticky;top:0;z-index:50;background:var(--ink);color:#fff;padding:10px 14px}
  .cs-top button{background:none;border:0;color:#fff;padding:6px;cursor:pointer}
  .cs-top svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}
  .cs-top b{font-size:16px}
  .cs-main{padding:18px 14px 50px}
  .tbl{font-size:13.5px}
}
</style>
<div class="cs" id="cs">
  <aside class="cs-side" aria-label="Console menu">
    <a class="cs-brand" href="<?= e(cu('/')) ?>"><img src="/assets/img/logo-white.svg" alt="inoutin" width="96" height="26" onerror="this.replaceWith(document.createTextNode('inoutin'))"><small>Console</small></a>
    <?php foreach ($menu as $mSection => $mItems):
      $mItems = array_values(array_filter($mItems, static fn($i) => Gate::can($i[2])));
      if (!$mItems) { continue; } ?>
      <?php if ($mSection !== ''): ?><div class="cs-sec"><?= e($mSection) ?></div><?php endif; ?>
      <?php foreach ($mItems as [$mHref, $mLabel, , $mIcon, $mN]): ?>
        <a class="it" href="<?= e($mHref) ?>"<?= $active($mHref) ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><?= $icons[$mIcon] ?></svg><?= e($mLabel) ?><?php if ($mN): ?><span class="n"><?= (int) $mN ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <div class="cs-me">
      <b><?= e($me['display_name'] ?? '') ?></b><?= e($roleLabel) ?>
      <div class="row">
        <a href="<?= e(site_url('/')) ?>" target="_blank" rel="noopener">View site</a>
        <form method="post" action="<?= e(is_console() ? '/signout' : '/signout') ?>"><?= \App\Core\Session::csrfField() ?><button type="submit">Sign out</button></form>
      </div>
    </div>
  </aside>
  <div class="cs-body">
    <div class="cs-top"><button type="button" aria-label="Menu" onclick="document.getElementById('cs').classList.toggle('open')"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button><b>inoutin console</b></div>
    <main class="cs-main" onclick="if(event.target===this)document.getElementById('cs').classList.remove('open')">
      <?php if (!empty($heading)): ?><div class="cs-head"><h1><?= e($heading) ?></h1><?php if (!empty($headActions)): ?><div class="acts"><?= $headActions ?></div><?php endif; ?></div><?php endif; ?>
      <?php if (!empty($flash)): ?><div class="flash <?= e($flash[0]) ?>" role="status"><span><?= e($flash[1]) ?></span><?= $flashExtra ?? '' ?></div><?php endif; ?>
