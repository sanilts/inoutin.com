<?php
/** Shown instead of an automatic redirect when the browser does not say a person clicked. @var string $name $partner $q $s  @var int $t */
require APP_PATH . '/Views/partials/site-header.php'; ?>
<style>
.gocont{max-width:520px;margin:64px auto 96px;padding:0 20px;text-align:center}
.gocont h1{font-size:28px;letter-spacing:-.02em;margin:0 0 8px}
.gocont p{color:var(--muted);margin:0 0 22px;line-height:1.55}
.gocont button{display:inline-flex;align-items:center;gap:8px;min-height:52px;padding:0 26px;border:0;border-radius:16px;background:var(--hibiscus-btn);color:#fff;font:inherit;font-weight:800;font-size:16px;cursor:pointer}
.gocont small{display:block;margin-top:18px;color:var(--muted);font-size:13px}
</style>
<main class="gocont">
  <h1>Continue to <?= e($name) ?></h1>
  <p>You are leaving inoutin for <?= e($name) ?>'s website.</p>
  <form method="post" action="/go/<?= e($partner) ?>">
    <input type="hidden" name="q" value="<?= e($q) ?>">
    <input type="hidden" name="t" value="<?= (int) $t ?>">
    <input type="hidden" name="s" value="<?= e($s) ?>">
    <button type="submit">Continue to <?= e($name) ?> <span aria-hidden="true">&#8599;</span></button>
  </form>
  <small>inoutin may earn a commission if you book, at no extra cost to you. <a href="/terms#money">How inoutin makes money</a></small>
</main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
