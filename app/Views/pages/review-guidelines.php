<?php require APP_PATH . '/Views/partials/site-header.php'; require APP_PATH . '/Views/pages/_style.php'; ?>
<main class="wrap"><article class="doc">
<h1>How reviews work</h1>
<p class="upd">Our review guidelines and moderation policy. Version <?= e($version) ?></p>

<h2>Who can write a review</h2>
<p>Any member aged 18 or over who has confirmed their email address. Each member can write one review per place, and can edit or delete it at any time.</p>

<h2>What a review must be</h2>
<ul>
<li><strong>Your own first-hand experience</strong> of the place, from a visit in the last 10 years.</li>
<li><strong>Independent.</strong> You must not review a place you own, work for, are related to someone who runs, or compete with.</li>
<li><strong>Not paid for.</strong> You must not accept money, discounts, free entry or anything else for writing a review, or write one on someone else's behalf.</li>
<li><strong>Useful and about the place:</strong> at least 100 characters about what it was like.</li>
</ul>

<h2>What is not allowed</h2>
<ul>
<li>Hateful, threatening, sexual or abusive content, or attacks on staff or other members.</li>
<li>Personal information: names of private people, phone numbers, email addresses.</li>
<li>Links, advertising or promotion.</li>
<li>Content copied from elsewhere, or the same text posted more than once.</li>
</ul>

<h2>How we check reviews</h2>
<ol>
<li>When you post, automatic checks look for links, contact details, offensive words, text in capitals, copied text and unusual numbers of reviews. The checks never look at the star rating.</li>
<li>A review that passes goes live straight away. One that trips a check waits for a person to read it, usually within two working days.</li>
<li>A person decides using these guidelines only. <strong>We never reject or remove a review because it is negative</strong>, and we treat positive and negative reviews the same way.</li>
<li>If a review is not published or is removed, we email the author the reason. They can edit it, after which a person checks it again, or reply to the email to ask for another look.</li>
</ol>

<h2>Reporting a review</h2>
<p>Signed-in members can report any review with the "Report" link and a reason. A person looks at every report. A review reported by three different members is hidden until a person decides.</p>

<h2>What we never do</h2>
<ul>
<li>Take payment, or any other benefit, to publish, hide, change or remove reviews.</li>
<li>Edit what a reviewer wrote. Only the author can change a review; edited reviews are marked "edited".</li>
<li>Offer rewards for reviews, or for positive reviews.</li>
</ul>

<h2>How ratings are worked out</h2>
<p>A place's rating is the simple average of the star ratings in all of its published reviews. Every published review counts equally. By default reviews are shown newest first; you can also sort by rating or by how helpful members found them.</p>

<h2>How long we keep reviews</h2>
<p>Published reviews stay until the author deletes them or their account. Reviews that were not published or were removed are kept for up to 180 days for appeals and complaints, then deleted.</p>

<?php if ($privacy !== '' || $email !== ''): ?><h2>Contact</h2><p>Questions or complaints about a review decision: <a href="mailto:<?= e($privacy ?: $email) ?>"><?= e($privacy ?: $email) ?></a></p><?php endif; ?>
</article></main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
