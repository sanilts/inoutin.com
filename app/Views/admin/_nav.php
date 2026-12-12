<?php require APP_PATH . '/Views/partials/form-styles.php';
$path = strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?');
$items = ['/admin' => 'Overview', '/admin/reviews' => 'Reviews', '/admin/settings' => 'Integrations', '/admin/partners' => 'Partners', '/admin/members' => 'Members']; ?>
<style>
.adm{display:flex;flex-wrap:wrap;gap:6px;margin:22px 0 22px;padding-bottom:14px;border-bottom:1px solid var(--line)}
.adm a{padding:9px 14px;border-radius:12px;font-weight:700;font-size:14.5px;color:var(--ink);text-decoration:none}
.adm a[aria-current]{background:var(--ink);color:#fff}
.adm .n{display:inline-block;min-width:20px;padding:0 6px;margin-left:4px;border-radius:99px;background:var(--hibiscus-btn);color:#fff;font-size:12px;text-align:center}
.tbl{width:100%;border-collapse:collapse;font-size:14px}
.tbl th,.tbl td{text-align:left;padding:10px 8px;border-bottom:1px solid var(--line);vertical-align:top}
.tbl th{font-size:12.5px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.grid2{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px}
.stat{border:1px solid var(--line);border-radius:16px;padding:16px}
.stat b{display:block;font-size:28px;letter-spacing:-.02em}
.stat span{color:var(--muted);font-size:13.5px}
.ok-dot,.no-dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:8px}
.ok-dot{background:#14A06F}.no-dot{background:#E0A100}
</style>
<nav class="adm" aria-label="Admin">
  <?php foreach ($items as $href => $label): $n = $href === '/admin/reviews' ? (int) ($counts['pending'] ?? 0) + (int) ($counts['reported'] ?? 0) : 0; ?>
    <a href="<?= e($href) ?>"<?= $path === $href ? ' aria-current="page"' : '' ?>><?= e($label) ?><?= $n ? '<span class="n">' . $n . '</span>' : '' ?></a>
  <?php endforeach; ?>
</nav>
