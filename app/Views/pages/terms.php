<?php require APP_PATH . '/Views/partials/site-header.php'; require APP_PATH . '/Views/pages/_style.php'; ?>
<main class="wrap"><article class="doc">
<h1>Terms of use</h1>
<p class="upd">Version <?= e($version) ?></p>

<h2>About these terms</h2>
<p>These terms apply when you use inoutin.com, which is run by <?= e($operator) ?>. By creating an account you agree to them. If you do not agree, please do not create an account.</p>

<h2>What inoutin is</h2>
<p>inoutin helps you discover places and plan trips. We do not sell travel or take payments. Bookings you make on a partner's website are between you and that company, under their terms.</p>

<h2 id="money">How inoutin makes money</h2>
<p>inoutin is free to use. Some buttons, such as "See prices on" a booking site, are affiliate links: if you book after clicking one, that company may pay us a commission. You pay the same price as you would going to the site directly. We say so next to every such link. Partners cannot pay to change the order of places, the ratings or the reviews on inoutin. When you click a partner link we count the click (which partner and which page) without recording who you are; the partner's own site may then set its own cookies under its privacy policy.</p>

<h2>Information on the site</h2>
<p>Place information comes from open sources such as Wikidata, Wikipedia, Wikivoyage and Wikimedia Commons, and from our members. We work to keep it right, but opening hours, prices, access and safety can change. Check important details with the place or the official source before you travel.</p>

<h2>Your account</h2>
<ul>
<li>You must be 18 or older.</li>
<li>Give a real email address and keep your password private. You are responsible for what happens in your account.</li>
<li>One person, one account. Do not create accounts for others or for a business.</li>
<li>You can delete your account at any time from your account page.</li>
</ul>

<h2>Your reviews</h2>
<p>Reviews must follow our <a href="/review-guidelines">review guidelines</a>. In short: only your own genuine experience, no conflicts of interest, no payment or incentives, nothing hateful, private or promotional.</p>
<p>You keep ownership of what you write. You give us a non-exclusive, worldwide, royalty-free licence to show, store and format it on inoutin and in features that link back to inoutin, for as long as it is on the site. We do not edit what you say; we may only publish it, decline it or remove it under our guidelines, and we tell you why.</p>

<h2>Things you must not do</h2>
<ul>
<li>post false, misleading or bought reviews, or reviews about places you have a connection with;</li>
<li>harass people, or post anything illegal, hateful or that breaks someone else's rights;</li>
<li>copy the site's content in bulk, scrape it, or overload or attack it;</li>
<li>pretend to be someone else.</li>
</ul>
<p>We may suspend or close accounts that break these terms. Where it is reasonable, we will tell you why.</p>

<h2>Our responsibility</h2>
<p>We provide the site as it is and cannot promise it will always be available or error free. To the extent the law allows, we are not liable for losses caused by relying on information from other members or third parties, or by bookings made on other websites. Nothing in these terms limits rights you have as a consumer that cannot be limited by law.</p>

<h2>Changes and law</h2>
<p>If we change these terms in a way that matters, we will update the version above and tell members. <?= $law !== '' ? 'These terms are governed by ' . e($law) . ', without taking away the protection of the consumer laws of the country where you live.' : '' ?></p>
<?php if ($email !== ''): ?><p>Questions: <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p><?php endif; ?>
</article></main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
