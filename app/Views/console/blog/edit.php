<?php
use App\Repos\Posts;

$isNew = !(int) $post['id'];
$heading = $isNew ? 'Write a post' : 'Edit post';
$live = in_array($post['status'], ['published', 'scheduled'], true);
$headActions = (!$isNew && $live ? '<a class="btn ghost small" href="' . e(site_url('/blog/' . $post['slug'])) . '" target="_blank" rel="noopener">View on site</a>' : '')
    . '<a class="btn ghost small" href="' . e(cu('/blog')) . '">All posts</a>';
require APP_PATH . '/Views/console/_top.php';
$csrf = \App\Core\Session::csrfField();
$ro = !$mayEdit; ?>
<style>
.ed{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:20px;align-items:start}
.ed-main{background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden}
.ed-title{width:100%;border:0;border-bottom:1px solid var(--line);padding:22px 24px 16px;font:inherit;font-size:clamp(24px,2.6vw,32px);font-weight:800;letter-spacing:-.02em;color:var(--ink);background:#fff;box-sizing:border-box}
.ed-title:focus{outline:none;background:#FFFBFC}
.ed-bar{position:sticky;top:0;z-index:5;display:flex;flex-wrap:wrap;gap:2px;padding:8px 12px;border-bottom:1px solid var(--line);background:#FAFAFD}
.ed-bar button,.ed-bar select{font:inherit;font-size:13.5px;font-weight:700;color:var(--ink);background:transparent;border:1px solid transparent;border-radius:8px;min-width:34px;height:34px;padding:0 8px;cursor:pointer}
.ed-bar button:hover{background:#fff;border-color:var(--line)}
.ed-bar button[aria-pressed="true"]{background:var(--ink);color:#fff}
.ed-bar select{border-color:var(--line);background:#fff}
.ed-bar .sep{width:1px;background:var(--line);margin:4px 6px}
.ed-body{min-height:460px;padding:22px 24px 40px;font-size:17px;line-height:1.7;outline:none;color:var(--ink)}
.ed-body:empty::before{content:attr(data-placeholder);color:#9A9DB4}
.ed-body h2{font-size:24px;letter-spacing:-.01em;margin:28px 0 10px}
.ed-body h3{font-size:19px;margin:22px 0 8px}
.ed-body p{margin:0 0 14px}
.ed-body blockquote{margin:16px 0;padding:6px 18px;border-left:4px solid var(--hibiscus);color:#454962;background:#FFF5F8;border-radius:0 12px 12px 0}
.ed-body figure{margin:20px 0}
.ed-body img{max-width:100%;height:auto;border-radius:14px;display:block}
.ed-body figcaption{font-size:14px;color:var(--muted);margin-top:6px;text-align:center}
.ed-body a{color:var(--hibiscus-dark)}
.ed-foot{display:flex;justify-content:space-between;gap:10px;padding:10px 16px;border-top:1px solid var(--line);font-size:13px;color:var(--muted);background:#FAFAFD}
.ed-side .card{padding:16px 18px}
.ed-side h2{font-size:15px;margin:0 0 10px}
.ed-side label{display:block;font-size:13px;font-weight:700;margin:10px 0 5px}
.ed-side input[type=text],.ed-side input[type=datetime-local],.ed-side select,.ed-side textarea{width:100%;box-sizing:border-box;font:inherit;font-size:14.5px;padding:9px 11px;border:1.5px solid #D9DAE3;border-radius:10px;background:#fff;color:var(--ink)}
.ed-side textarea{min-height:76px;resize:vertical}
.ed-side .cnt{float:right;font-weight:600;color:var(--muted)}
.ed-side .cnt.over{color:#B42318}
.ed-side .btns{display:grid;gap:8px;margin-top:12px}
.ed-side .btn{width:100%}
.ed-side .hint{font-size:12.5px;color:var(--muted);margin:6px 0 0}
.cover{border:2px dashed #D9DAE3;border-radius:14px;min-height:150px;display:grid;place-items:center;text-align:center;color:var(--muted);font-size:14px;cursor:pointer;overflow:hidden;position:relative;background:#FAFAFD}
.cover img{width:100%;height:180px;object-fit:cover;display:block}
.gem{margin-top:16px;padding-top:14px;border-top:1px solid var(--line)}
.gem textarea{min-height:64px}
.cover.busy::after{content:'Uploading...';position:absolute;inset:0;display:grid;place-items:center;background:rgba(255,255,255,.85);font-weight:700;color:var(--ink)}
.cover.making::after{content:'Gemini is making the picture...'}
.chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.chips span{display:inline-flex;align-items:center;gap:6px;background:#EEF0F6;border-radius:99px;padding:4px 6px 4px 11px;font-size:13px;font-weight:700}
.chips button{border:0;background:#fff;border-radius:50%;width:20px;height:20px;cursor:pointer;font-weight:800;line-height:1}
.sugg{border:1px solid var(--line);border-radius:10px;margin-top:4px;background:#fff;max-height:200px;overflow:auto}
.sugg button{display:block;width:100%;text-align:left;border:0;background:none;padding:8px 11px;font:inherit;font-size:14px;cursor:pointer}
.sugg button:hover,.sugg button:focus{background:#FFF0F5}
.serp{border:1px solid var(--line);border-radius:12px;padding:12px;margin-top:10px;font-family:arial,sans-serif;background:#fff}
.serp .u{font-size:12px;color:#4d5156}
.serp .t{font-size:17px;color:#1a0dab;margin:3px 0;line-height:1.3}
.serp .d{font-size:13px;color:#4d5156;line-height:1.45}
.ai .row{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px}
.ai .btn{min-height:40px;font-size:13.5px;padding:0 10px}
.ai-out{margin-top:12px;border:1px solid var(--line);border-radius:12px;padding:12px;background:#FCFCFE;font-size:14px;max-height:320px;overflow:auto}
.ai-out .acts{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
.ai-out ol{margin:0;padding-left:20px}.ai-out li{margin:4px 0;cursor:pointer;color:var(--hibiscus-dark);font-weight:600}
.linkbar{display:none;gap:6px;padding:8px 12px;border-bottom:1px solid var(--line);background:#FFF8FA}
.linkbar.on{display:flex}
.linkbar input{flex:1;min-width:0;font:inherit;font-size:14px;padding:7px 10px;border:1.5px solid #D9DAE3;border-radius:9px}
.ro-note{background:#FFF1DB;color:#8A4B00;border-radius:12px;padding:12px 14px;margin-bottom:14px;font-weight:600}
@media (max-width:1080px){.ed{grid-template-columns:1fr}.ed-side{order:2}}
@media (max-width:600px){.ed-title{padding:16px}.ed-body{padding:16px 16px 30px;font-size:16px}}
</style>
<?php if ($ro): ?><p class="ro-note">This post is <?= e(strtolower(Posts::STATUSES[$post['status']] ?? $post['status'])) ?>. Only an editor can change it now.</p><?php endif; ?>
<form id="edform" method="post" action="<?= e(cu('/blog/save')) ?>" data-base="<?= e(cb()) ?>" data-new="<?= $isNew ? 1 : 0 ?>" data-published="<?= $post['first_published_at'] ? 1 : 0 ?>"><?= $csrf ?>
  <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
  <input type="hidden" name="cover_file" id="cover_file" value="<?= e((string) $post['cover_file']) ?>">
  <textarea name="body" id="body_html" hidden><?= e((string) $post['body']) ?></textarea>
  <div class="ed">
    <div class="ed-main">
      <label class="sr-only" for="title">Title</label>
      <input class="ed-title" id="title" name="title" value="<?= e($post['title'] === 'Untitled post' ? '' : $post['title']) ?>" placeholder="Title of your post" autocomplete="off" maxlength="200"<?= $ro ? ' readonly' : '' ?>>
      <?php if (!$ro): ?>
      <div class="ed-bar" role="toolbar" aria-label="Formatting">
        <label class="sr-only" for="blk">Text style</label>
        <select id="blk" title="Text style"><option value="p">Paragraph</option><option value="h2">Heading</option><option value="h3">Subheading</option><option value="blockquote">Quote</option></select>
        <span class="sep"></span>
        <button type="button" data-cmd="bold" title="Bold (Ctrl+B)" aria-label="Bold" aria-pressed="false"><b>B</b></button>
        <button type="button" data-cmd="italic" title="Italic (Ctrl+I)" aria-label="Italic" aria-pressed="false"><i>I</i></button>
        <button type="button" data-cmd="insertUnorderedList" title="Bulleted list" aria-label="Bulleted list">&bull; List</button>
        <button type="button" data-cmd="insertOrderedList" title="Numbered list" aria-label="Numbered list">1. List</button>
        <span class="sep"></span>
        <button type="button" data-act="link" title="Link (Ctrl+K)" aria-label="Add link">Link</button>
        <button type="button" data-cmd="unlink" title="Remove link" aria-label="Remove link">Unlink</button>
        <button type="button" data-act="image" title="Photo" aria-label="Add photo">Photo</button>
        <button type="button" data-cmd="insertHorizontalRule" title="Divider" aria-label="Divider">&mdash;&mdash;</button>
        <span class="sep"></span>
        <button type="button" data-cmd="undo" title="Undo (Ctrl+Z)" aria-label="Undo">&#8630;</button>
        <button type="button" data-cmd="redo" title="Redo" aria-label="Redo">&#8631;</button>
      </div>
      <div class="linkbar" id="linkbar"><label class="sr-only" for="linkurl">Link address</label><input id="linkurl" type="url" placeholder="https://... or /destinations/india/goa"><button class="btn primary small" type="button" id="linkok">Add link</button><button class="btn ghost small" type="button" id="linkno">Cancel</button></div>
      <input type="file" id="imgfile" accept="image/jpeg,image/png,image/webp" hidden>
      <?php endif; ?>
      <div class="ed-body" id="ed" <?= $ro ? '' : 'contenteditable="true"' ?> data-placeholder="Start writing. Use Heading for sections, and Photo to add pictures." aria-label="Post text" role="textbox" aria-multiline="true"><?= (string) $post['body'] ?></div>
      <div class="ed-foot"><span id="wc">0 words</span><span id="savestate"><?= $isNew ? 'Not saved yet' : 'Saved' ?> · Ctrl+S saves</span></div>
    </div>

    <div class="ed-side">
      <div class="card">
        <h2>Publish</h2>
        <p style="margin:0 0 6px">Status: <span class="pill <?= e($post['status']) ?>"><?= e(Posts::STATUSES[$post['status']] ?? $post['status']) ?></span></p>
        <?php if (!$isNew): ?><p class="hint" style="margin:0">By <?= e($post['author'] ?? '') ?><?= $post['first_published_at'] ? ', first published ' . e(date('j M Y', strtotime((string) $post['first_published_at']))) : '' ?></p><?php endif; ?>
        <?php if ($canPublish): ?>
          <label for="publish_at">Publish date and time <span class="muted" style="font-weight:600">(<?= e($zone) ?>)</span></label>
          <input type="datetime-local" id="publish_at" name="publish_at" value="<?= e((string) $localAt) ?>"<?= $ro ? ' disabled' : '' ?>>
          <p class="hint">Leave empty to publish now. A future time schedules it.</p>
        <?php endif; ?>
        <?php if (!$ro): ?>
        <div class="btns">
          <?php if ($canPublish): ?>
            <button class="btn primary" type="submit" name="do" value="publish" id="pubbtn"><?= $post['status'] === 'published' ? 'Update' : 'Publish' ?></button>
            <button class="btn ghost small" type="submit" name="do" value="save"><?= $live ? 'Save changes' : 'Save draft' ?></button>
            <?php if ($live): ?><button class="btn ghost small" type="submit" name="do" value="unpublish">Take off the site</button><?php endif; ?>
          <?php else: ?>
            <button class="btn primary" type="submit" name="do" value="review"><?= $post['status'] === 'review' ? 'Update and keep in review' : 'Send for review' ?></button>
            <button class="btn ghost small" type="submit" name="do" value="save">Save draft</button>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

      <?php if (!$ro): ?>
      <div class="card ai">
        <h2>Writing help</h2>
        <?php if (!$aiReady): ?><p class="hint" style="margin:0">Switch on an AI provider in Integrations to get help drafting and polishing posts.</p>
        <?php else: ?>
          <label for="brief">Notes for the draft <span class="muted" style="font-weight:600">(optional)</span></label>
          <textarea id="brief" placeholder="What the post should cover, who it is for, places and tips to include"></textarea>
          <div class="row">
            <button class="btn ghost small" type="button" data-ai="draft">Draft the post</button>
            <button class="btn ghost small" type="button" data-ai="improve">Improve the text</button>
            <button class="btn ghost small" type="button" data-ai="headlines">Headline ideas</button>
            <button class="btn ghost small" type="button" data-ai="seo">Search details</button>
          </div>
          <div class="ai-out" id="aiout" hidden></div>
          <p class="hint">Always read and check what the AI writes. Anything it is unsure of is marked [check: ...].</p>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <div class="card">
        <h2>Cover photo</h2>
        <div class="cover" id="cover" tabindex="0" role="button" aria-label="Choose a cover photo"><?php if ($post['cover_file']): ?><img src="/media/b/<?= e($post['cover_file']) ?>.jpg" alt=""><?php else: ?><span>Click to choose a photo<br><small>Wide photos work best (1600 px or more)</small></span><?php endif; ?></div>
        <input type="file" id="coverfile" accept="image/jpeg,image/png,image/webp" hidden>
        <label for="cover_alt">Describe the photo <span class="muted" style="font-weight:600">(for screen readers and Google)</span></label>
        <input type="text" id="cover_alt" name="cover_alt" value="<?= e((string) $post['cover_alt']) ?>" maxlength="200">
        <label for="cover_credit">Photo credit</label>
        <input type="text" id="cover_credit" name="cover_credit" value="<?= e((string) $post['cover_credit']) ?>" maxlength="200" placeholder="Your own photo, or the author and licence">
        <?php if ($post['cover_file'] && !$ro): ?><p class="hint"><a href="#" id="coverremove">Remove the cover photo</a></p><?php endif; ?>
        <?php if (!$ro): ?>
          <div class="gem">
            <?php if ($imgReady): ?>
              <label for="gemdesc">Or make one with Gemini <span class="muted" style="font-weight:600">(optional description)</span></label>
              <textarea id="gemdesc" maxlength="600" placeholder="Left empty, the title and summary are used. For example: palm-lined beach at Palolem, Goa, turquoise water, colourful wooden boats"></textarea>
              <button type="button" class="btn ghost small" id="gembtn">Make cover with Gemini</button>
              <p class="hint" id="gemstate" aria-live="polite">Bright, realistic photo style, 16:9. Takes about 20 seconds. Credited as an AI-generated image.</p>
            <?php elseif (\App\Core\Gate::can('settings')): ?>
              <p class="hint">To make covers with Gemini, add a key in <a href="<?= cb() ?>/settings#images">Integrations, Cover images</a>.</p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <h2>Where it shows</h2>
        <label for="category_id">Category</label>
        <select id="category_id" name="category_id"><option value="">None</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $post['category_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
        <label for="tags">Tags <span class="muted" style="font-weight:600">(comma between)</span></label>
        <input type="text" id="tags" name="tags" value="<?= e($tags) ?>" list="taglist" autocomplete="off" placeholder="beaches, budget travel">
        <datalist id="taglist"><?php foreach ($allTags as $t): ?><option value="<?= e($t) ?>"><?php endforeach; ?></datalist>
        <label for="placeq">Places this post is about</label>
        <input type="text" id="placeq" autocomplete="off" placeholder="Type a destination, such as Goa">
        <div class="sugg" id="placesugg" hidden></div>
        <div class="chips" id="placechips"><?php foreach ($places as $pl): ?><span data-id="<?= (int) $pl['id'] ?>"><?= e($pl['name'] . ', ' . $pl['country']) ?><input type="hidden" name="places[]" value="<?= (int) $pl['id'] ?>"><button type="button" aria-label="Remove <?= e($pl['name']) ?>">&times;</button></span><?php endforeach; ?></div>
        <p class="hint">The post appears in "From the blog" on these destination pages.</p>
        <?php if ($canPublish): ?><label style="display:flex;gap:8px;align-items:center;font-weight:600;margin-top:12px"><input type="checkbox" name="featured" value="1"<?= $post['featured'] ? ' checked' : '' ?>> Feature at the top of the blog</label><?php endif; ?>
        <label style="display:flex;gap:8px;align-items:center;font-weight:600;margin-top:8px"><input type="checkbox" name="comments_open" value="1"<?= $post['comments_open'] ? ' checked' : '' ?>> Allow comments</label>
      </div>

      <div class="card">
        <h2>Search engines and sharing</h2>
        <label for="excerpt">Short summary <span class="cnt" data-for="excerpt" data-max="320"></span></label>
        <textarea id="excerpt" name="excerpt" maxlength="320" placeholder="One or two sentences for the blog list. Left empty, the first lines are used."><?= e((string) $post['excerpt']) ?></textarea>
        <label for="seo_title">Title in Google <span class="cnt" data-for="seo_title" data-max="60"></span></label>
        <input type="text" id="seo_title" name="seo_title" value="<?= e((string) $post['seo_title']) ?>" maxlength="70" placeholder="Left empty, the post title is used">
        <label for="seo_desc">Description in Google <span class="cnt" data-for="seo_desc" data-max="155"></span></label>
        <textarea id="seo_desc" name="seo_desc" maxlength="170" placeholder="About 150 characters that make people want to click"><?= e((string) $post['seo_desc']) ?></textarea>
        <label for="slug">Address</label>
        <input type="text" id="slug" name="slug" value="<?= e($post['slug']) ?>" maxlength="150" placeholder="made from the title">
        <p class="hint">inoutin.com/blog/<span id="slugshow"><?= e($post['slug']) ?></span><?= $post['first_published_at'] ? '. Changing it keeps the old address working.' : '' ?></p>
        <div class="serp" aria-hidden="true"><div class="u">inoutin.com › blog</div><div class="t" id="serp-t"></div><div class="d" id="serp-d"></div></div>
      </div>

      <?php if (!$isNew && !$ro && ($canPublish || $post['status'] === 'draft')): ?>
        <p style="text-align:right;margin:0"><button class="btn danger small" type="submit" form="delform">Move to trash</button></p>
      <?php endif; ?>
    </div>
  </div>
</form>
<?php if (!$isNew): ?><form id="delform" method="post" action="<?= e(cu('/blog/' . (int) $post['id'] . '/delete')) ?>" onsubmit="return confirm('Move this post to the trash? It comes off the site and can be restored for 30 days.')"><?= $csrf ?></form><?php endif; ?>
<script src="<?= e(asset('/assets/js/console-editor.js')) ?>" defer></script>
<?php require APP_PATH . '/Views/console/_bottom.php'; ?>
