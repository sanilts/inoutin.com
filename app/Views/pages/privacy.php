<?php require APP_PATH . '/Views/partials/site-header.php'; require APP_PATH . '/Views/pages/_style.php';
$contact = $privacy !== '' ? '<a href="mailto:' . e($privacy) . '">' . e($privacy) . '</a>' : 'the contact details on this page'; ?>
<main class="wrap"><article class="doc">
<h1>Privacy notice</h1>
<p class="upd">Version <?= e($version) ?></p>

<h2>Who we are</h2>
<p>inoutin.com is run by <?= e($operator) ?><?= $address !== '' ? ', ' . e(preg_replace('/\s*\n\s*/', ', ', trim($address))) : '' ?>. We decide how your personal data is used on this website (we are the "controller" or "data fiduciary"). For anything about your data, write to <?= $contact ?>. This address also reaches our grievance officer.</p>

<h2>What we collect</h2>
<table>
<tr><th>What</th><th>When</th><th>Why</th></tr>
<tr><td>Name you choose, email address, password (stored only as a one-way hash)</td><td>When you create an account</td><td>To run your account, confirm your email, sign you in and send account emails</td></tr>
<tr><td>Reviews, ratings, when you visited, who you went with, helpful votes and reports</td><td>When you write or interact with reviews</td><td>To publish reviews and keep them trustworthy</td></tr>
<tr><td>The date you accepted our terms, and the version</td><td>At sign-up</td><td>To keep a record of your agreement</td></tr>
<tr><td>Your answers in the trip planner and, if you allow it, your device's location</td><td>When you use the planner</td><td>To make your plan. Your answers stay in your browser for this visit. When you press "Find my plan" they are sent to us to work out the plan, and your starting point and the places considered are sent to Google Maps to get travel times. We keep the travel times for up to 30 days with the starting point rounded to about 1 km and nothing that identifies you; the plan itself is deleted after a day. If an AI summary is shown, the plan's place names and times (not your location) are sent to our AI provider to write it. Location is only used if you tap to share it</td></tr>
<tr><td>Trip plans from the trip builder: the destination, number of days, dates if you give them, who is going, interests and pace, and the plan we make</td><td>When you build a trip</td><td>To show and change your plan by its link. It holds no name, email or location of yours. A plan you do not keep is deleted 30 days after it was made. If you keep it in My trips it is linked to your account until you remove it or delete your account. Anyone you give the link to can see the plan. Places in the plan are sent to Google Maps for travel times, and the plan's place names (nothing about you) to our AI provider for the overview</td></tr>
<tr><td>A note in your session of the plans you made in this visit</td><td>When you build a trip</td><td>So only you can change them. It is kept with the <code>inoutin_sid</code> cookie and ends when the session does</td></tr>
<tr><td>Clicks on partner links (which partner, which page, when). No name, IP address or cookie is stored with it</td><td>When you click "See prices on" a partner</td><td>To count which partners and places are useful, and to check commissions</td></tr>
<tr><td>The email address you sign up with, checked for whether it can receive mail</td><td>When you create an account, if this check is switched on</td><td>To keep out fake, mistyped and throwaway addresses and stop confirmation emails going to people who did not sign up. Only the address is sent to our email checking provider, BounceBell. We keep the result (for example, valid or invalid) for up to 30 days against a coded (one-way hashed) form of the address</td></tr>
<tr><td>Your likely country, currency and time zone, worked out from your internet (IP) address</td><td>On your first page view, if this feature is switched on</td><td>To show prices in your currency, distances in km or miles, and places in your country first. Your IP address is sent to our IP lookup provider, IPzentra, which returns only the country, currency and time zone. We keep that result for up to 30 days against a coded (one-way hashed) form of your network, never your IP address itself, so the same network is not looked up again. You can set your own country and currency at the bottom of any page</td></tr>
<tr><td>Blog comments you write, with your chosen name and the date</td><td>When you comment on a blog post</td><td>To publish your comment. Comments that our automatic checks flag (for example links or contact details) are read by an editor first</td></tr>
<tr><td>Visit statistics: the pages viewed, how long, the site or campaign link you came from, your likely country, device type, browser, operating system, screen size and language</td><td>Every page view, unless you are a signed-in member of the inoutin team</td><td>To understand which pages and sources are useful and improve the site. No cookie is used and no IP address is stored. To count visitors, we make a one-way code from your network address and browser together with a random value that we replace every midnight (UTC) and never keep, so you can be recognised for one day at most and the code can never be turned back into your address</td></tr>
<tr><td>Technical data: IP address, browser type, pages requested</td><td>Every visit (server logs)</td><td>To keep the site secure and working, and to stop abuse such as password guessing</td></tr>
</table>
<p>We do not ask for sensitive data and we do not buy data about you from others.</p>

<h2>Our legal grounds</h2>
<ul>
<li><strong>Running your account and publishing your reviews:</strong> to provide the service you asked for (contract), and your consent when you sign up.</li>
<li><strong>Security, fraud and fake-review prevention:</strong> our legitimate interest, and our legal duties to keep reviews honest.</li>
<li><strong>Country and currency from your IP address:</strong> our legitimate interest in showing you prices and places that make sense where you are. It is never used to identify you, and you can override it at any time.</li>
<li><strong>Visit statistics and blog comments:</strong> our legitimate interest in running and improving the site and its community. Statistics are anonymous: no cookies, no stored IP address and no tracking across days or across other websites.</li>
<li><strong>Location in the planner:</strong> your consent, given by tapping to share it. You can refuse and type a place instead.</li>
</ul>

<h2 id="cookies">Cookies</h2>
<p>We set one cookie, <code>inoutin_sid</code>, only when you sign in, fill in a form or build a trip. It is strictly necessary to keep you signed in and to protect forms, so it does not need consent. If you choose a country and currency at the bottom of a page, we save your choice in a second cookie, <code>inoutin_locale</code>, for one year, because you asked us to remember it. We do not use analytics cookies: our visit statistics work without any cookie or similar identifier on your device.</p>
<p><strong>Partner script, only if you accept.</strong> Our affiliate network, Travelpayouts, offers a script that can credit bookings to us when you follow our links to travel companies, switch ordinary links to affiliate links, and show travel offers. It may set cookies or similar identifiers. We load it only after you press "Accept" in the cookie box, and your choice is kept in your browser's storage, not on our servers. You can change it any time with "Cookie settings" at the bottom of every page. If you reject it, everything on inoutin still works.</p>
<p>When you click a partner link you leave inoutin, and that partner's website may set its own cookies under its own privacy policy. Tours come from Viator: their photos are delivered from our own server, so your browser does not contact Viator until you choose to open a tour.</p>

<h2>Who we share it with</h2>
<p>We do not sell or rent your personal data, and we do not share it for advertising. Service providers process it for us under contract: our hosting provider (DigitalOcean), our IP lookup provider (IPzentra, run by Astrizon Technology Solutions Pvt Ltd, India), our email checking provider (BounceBell, also run by Astrizon Technology Solutions Pvt Ltd, India), which checks that the email address given at sign-up can receive mail, our email delivery provider, Google (travel times for the planner) and our AI provider (plan summaries). Viator provides tour listings; we send it only the place a page is about, never anything about you. Your reviews and your chosen name are public on the site. We may disclose data if the law requires it.</p>

<h2>Where it is stored</h2>
<p>Our servers may be in a different country from yours. Where the law requires, transfers are protected by safeguards such as standard contractual clauses.</p>

<h2>How long we keep it</h2>
<ul>
<li>Account data and published reviews: until you delete them or your account.</li>
<li>Signed-in sessions in the inoutin Android app: until you sign out, change your password or delete your account, or after 180 days without use. Only a coded (hashed) form of the sign-in key is stored with us; the key itself stays on your phone.</li>
<li>Accounts whose email was never confirmed and that have nothing written or saved: deleted after 14 days.</li>
<li>Sign-up and password reset attempts stopped as automated: the time, network address, email address entered and the reason, kept 30 days to block abuse (our legitimate interest in keeping the service safe).</li>
<li>Reviews that were rejected or removed: up to 180 days after the decision, so we can handle appeals and complaints, then deleted.</li>
<li>Trip plans you do not keep: 30 days. Kept trips: until you remove them or delete your account.</li>
<li>Sign-in attempt records: 1 day. Unused email links: deleted after they expire.</li>
<li>Server logs: up to 30 days.</li>
<li>Visit statistics: up to 25 months, then deleted. They hold no IP address, name or cookie.</li>
<li>Blog comments: until you delete your account, or until an editor removes them. Declined comments: 180 days.</li>
</ul>

<h2>Your rights</h2>
<p>Depending on where you live (for example under the EU and UK GDPR, India's Digital Personal Data Protection Act 2023, or California's CCPA), you can:</p>
<ul>
<li>see the data we hold about you and get a copy (use "Download my data" on your account page);</li>
<li>correct it (change your name on your account page, or write to us);</li>
<li>delete it (see <a href="/delete-account">how to delete your account</a>; use "Delete my account", which removes your account and reviews straight away);</li>
<li>withdraw consent, object to or restrict some uses;</li>
<li>nominate someone to exercise your rights if you die or become unable to (India);</li>
<li>complain to us, and then to your data protection authority (for example the Data Protection Board of India, the UK ICO or your EU authority).</li>
</ul>
<p>We will not treat you differently for using these rights. We answer requests within one month, or sooner where the law requires.</p>

<h2>Children</h2>
<p>Accounts are only for people aged 18 or over. If you believe a child has created an account, write to us and we will delete it.</p>

<h2>Changes</h2>
<p>If we change this notice in a way that matters, we will update the version above and tell members by email or on the site.</p>
</article></main>
<?php require APP_PATH . '/Views/partials/site-footer.php'; ?>
