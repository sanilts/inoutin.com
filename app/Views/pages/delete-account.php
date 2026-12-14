<?php require APP_PATH . '/Views/partials/site-header.php'; require APP_PATH . '/Views/pages/_style.php';
$contact = $privacy !== '' ? '<a href="mailto:' . e($privacy) . '?subject=' . rawurlencode('Delete my inoutin account') . '">' . e($privacy) . '</a>' : 'the contact details in our privacy notice'; ?>
<main class="wrap"><article class="doc">
<h1>Delete your inoutin account</h1>
<p class="upd">For the inoutin website and the inoutin Android app</p>

<h2>In the app</h2>
<ol>
<li>Open the inoutin app and go to <b>Account</b>.</li>
<li>Tap <b>Delete my account</b>.</li>
<li>Type your password and tap <b>Delete</b>.</li>
</ol>

<h2>On the website</h2>
<ol>
<li><a href="/signin?next=<?= rawurlencode('/account#data') ?>">Sign in</a> and open <b>Your account</b>.</li>
<li>Open the <b>Privacy and data</b> tab.</li>
<li>Under <b>Delete your account</b>, type your password and confirm.</li>
</ol>

<h2>Without signing in</h2>
<p>If you cannot sign in, write to <?= $contact ?> from the email address of your account and ask us to delete it. We reply within one month, and may ask you to confirm the request from that address.</p>

<h2>What is deleted</h2>
<ul>
<li>Straight away: your account (name, email address, password), your reviews, helpful votes, blog comments, the trips you kept, and sign-ins on your phones.</li>
<li>Reports you made about other reviews stay, without your name, so our moderators can finish handling them.</li>
</ul>
<p>Before you delete, you can download everything we hold about you from <b>Your account</b>, <b>Privacy and data</b>, <b>Download my data</b>. See the <a href="/privacy">privacy notice</a> for more.</p>
</article></main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
