# inoutin.com

AI trip planner for day outings and longer holidays. Listings, affiliate links and partner APIs only: no payments are taken on this site.

## Stack

- PHP 8.1+ (plain PHP, no Composer, no framework), MySQL 8, nginx + PHP-FPM on Ubuntu (DigitalOcean)
- Self-hosted fonts (Plus Jakarta Sans, SIL OFL), no third-party requests on page load

## Layout

```
app/
  bootstrap.php        paths, .env loader, error handling, autoloader, e()/asset() helpers
  routes.php           all routes
  Core/                Router, View, DB (PDO)
  Controllers/
  Views/               layout.php + page views, errors/
public/                web root (index.php front controller, assets, favicons)
database/migrations/   NNNN_name.sql, applied once each, in order
bin/
  migrate.php          php bin/migrate.php [--status]
  deploy.sh            installed on the server as `inoutin-deploy`
deploy/
  nginx/               site template
  setup/               01..05 one-time server setup scripts
storage/logs/          php-error.log (not in git)
```

## Pages

- `/` holding page
- `/plan` trip planner (preview, `noindex` until launch): tap-only chat flow, GPS or typed start point, day-out and trip tracks, trip brief
- `/api/geo/search?q=` and `/api/geo/reverse?lat=&lon=` place lookups via OpenStreetMap Nominatim (server-side, cached, 1 request/second)
- `/destinations` all countries by continent, `/destinations/{country}` top destinations with type filters, `/destinations/{country}/{place}` detail with photo credit and Wikivoyage extract (all `noindex` until launch)
- `/media/d/{id}` destination photo, fetched once from Wikimedia Commons, resized and cached in `storage/media/`
- `/health` deploy and database check

## Destination data

`php bin/import-destinations.php` loads every country and territory from Wikidata (CC0), then the top 60 places per country that have an English Wikivoyage guide, ranked by how many Wikipedia language editions cover them, then photo credits from Commons. Options: `--country=IN,LK`, `--limit=100`, `--countries-only`, `--credits-only`, `--fix-small`. After the main pass, territories and city-states with fewer than 5 places get a second pass that looks inside them (Hong Kong, Reunion) and lists the territory itself when it is the destination (Monaco). Safe to re-run; page URLs never change once created.

`php bin/import-attractions.php` loads things to do for every country (run it after the destinations import): museums, temples, forts, parks, beaches, zoos and more by Wikidata type, plus every UNESCO World Heritage Site, ranked by Wikipedia coverage. Each is filed under the nearest destination (a town, park, island or beach within 35 km, else the nearest place within 100 km). It runs one Wikidata query per type worldwide (big per-country queries time out), saves each download in `storage/import` for 24 hours so a stopped run resumes, then sorts places into countries and destinations itself (so Hong Kong places that Wikidata files under China land in Hong Kong). Options: `--country=IN,LK`, `--limit=400`, `--refresh`, `--assign-only`, `--credits-only`. Pages: `/destinations/{country}/things-to-do`, `/destinations/{country}/{place}/things-to-do`, `/things-to-do/{country}/{slug}`.

`sudo -u www-data php bin/cache-photos.php` downloads every credited photo once into `storage/media/d`, top places first, so visitors never wait for Wikimedia. Photos are only shown once their author and licence are saved.

## Workflow

1. Code changes are committed and pushed to `main` on GitHub.
2. On the server run `inoutin-deploy`: pulls `main`, lints every PHP file (rolls back on a syntax error), runs new migrations, reloads PHP-FPM.
3. Check `https://inoutin.com/health`: returns the deployed revision and database status.

## Server setup (once)

Run as root on a fresh Ubuntu droplet, in order:

1. `deploy/setup/01-packages.sh`: nginx, MySQL, PHP-FPM, certbot, swap, firewall
2. `deploy/setup/02-deploy-key.sh`: read-only GitHub deploy key (add the printed key on GitHub)
3. Clone: `git clone git@github-inoutin:sanilts/inoutin.com.git /var/www/inoutin.com`
4. `deploy/setup/03-app.sh`: database, user, `.env`, first migration
5. `deploy/setup/04-nginx-ssl.sh`: nginx site and Let's Encrypt SSL
6. `deploy/setup/05-deploy-command.sh`: installs `inoutin-deploy`
7. `deploy/setup/06-nginx-speed.sh`: compression and browser caching
8. `deploy/setup/07-console.sh`: console.inoutin.com (DNS check, nginx, SSL, `CONSOLE_URL`, Search Console cron). Needs a DNS A record `console` pointing at the droplet first.

## Brand

- Hibiscus `#F0306E` (primary), Ink `#0E1024`, White
- Logo: continuous-line round-trip pin, files in `public/assets/img/`

## Members, reviews and the console

- Members sign up at `/signup` (18+, accept terms), confirm their email, then can review any thing to do. One review per place; authors can edit or delete. Automatic checks (links, contact details, offensive words, capitals, copied text, bursts) hold a review for a person; star ratings never affect checks.
- The console lives at `console.inoutin.com` (set `CONSOLE_URL` in `.env`; `/admin` then forwards there with a 301). Without `CONSOLE_URL` the same pages are served under `/admin`. Console pages send `X-Robots-Tag: noindex` and load no partner scripts.
- Roles (`App\Core\Gate`): member, writer (writes own posts, sends them for review), editor (publishes, schedules, all posts, categories and tags, comments, reviews, reports), admin (everything: settings, partners, members and roles, site health, redirects, activity). Change a role under Members and roles; the last admin cannot be removed.
- Make the first admin after signing up on the site: `php bin/make-admin.php you@example.com`
- Integrations: email by SMTP or the API of Postmark, SendGrid, Mailgun, Amazon SES, Brevo, Resend, Mailjet or SparkPost; AI provider, Google Routes key, Google Search Console, company and legal details. Secrets are encrypted with libsodium using `storage/app.key` (or `APP_KEY` in `.env`).
- Daily clean-up (declined reviews and comments after 180 days, expired links, old sign-in records, visitor statistics after 25 months, Search Console rows after 17 months, activity log after a year): `bin/housekeeping.php`, run by cron.
- Policy pages: `/privacy`, `/terms`, `/review-guidelines`. Bump `Users::TERMS_VERSION` when they change materially.

## Blog

- Public at `/blog` with category and tag pages, an RSS feed (`/blog/feed.xml`), `/sitemaps/blog.xml` and BlogPosting structured data. Posts linked to places also show under "From the blog" on those destination pages.
- Console editor: formatting toolbar, photos (re-encoded to JPEG, metadata removed, stored in `storage/media/b/`), cover photo with credit, slug, search title and description with a Google preview, places, tags, featured, comments on or off. AI help (draft, improve, headlines, search text) uses the AI provider from Integrations.
- Statuses: draft, review, scheduled, published. Scheduled times use the `blog_timezone` setting. Changing a published post's address adds a redirect automatically.
- Cover images with Google Gemini: the "Make cover with Gemini" button in the editor (key and model in Integrations, Cover images). Covers are credited as AI-generated images. `bin/blog-covers.php` makes covers for every published post without one (`--limit=1` to try first, `--slug=` for one post).
- Ready-written posts: `bin/seed-blog.php` loads `database/seed/blog-2025.json` (12 posts dated across 2025) as published posts; existing slugs are skipped. Place names link to destination pages that exist on the site.
- Comments need a signed-in member with a confirmed email. Comments with links, contact details, offensive words, all capitals, repeats, or from first-time commenters wait for an editor.

## Visitor statistics (console, Visitors)

- First-party and cookieless: a small beacon posts to `/s`. A visitor is a hash of IP, browser and a salt that changes every day, so no one can be followed across days and nothing is stored on the device. Bots, the console and signed-in team members are not counted.
- Reports: visitors, visits, page views, bounce, time on site, partner clicks, conversion; where visits come from (channel, source, campaign, AI assistants), pages, entry and exit pages, 404s, countries, devices, browsers, languages, searches on the site; comparison with the period before; filters; live view; CSV export.
- Partner clicks report: clicks on affiliate links by partner, page and destination.

## Google Search Console

- Verify the property with the code in Integrations (or DNS). Create a Google Cloud service account, enable the Search Console API, add the service account's email as a user on the property, paste its JSON key in Integrations and press Test.
- `bin/search-console.php` imports searches, pages, countries and devices nightly (last 5 days); first run `--days=480` for 16 months of history. The report shows top searches, pages, positions and "quick wins" (searches on page 2).

## Site tools (console)

- Site health: disk, memory, load, database size, table counts, import runs, error log tail, revision.
- Redirects: 301s for moved addresses (chains collapse automatically), with hit counts.
- Activity log: who changed what in the console.

## Hotels: affiliate partners

- Admin, Partners: Booking.com, Agoda, Expedia, Hotels.com, Trip.com and Stay22 come preset (off). Add your affiliate ID, check the link pattern, use "Try the link", then switch on. Networks such as Awin or Travelpayouts: put their tracking link in "Wrap with" with `{url}`.
- "Where to stay" box on destination and attraction pages and on the planner's last step. Buttons go through `/go/{partner}`, which counts the click (partner, page, time; nothing personal) and redirects only to that partner's own site.
- Live prices on our pages need each partner's API approval (Booking.com Demand API, Agoda Search API, Expedia Rapid); the link layer stays as the fallback.

## More things to do around each destination

- `bin/import-nearby.php` looks around each destination (12 km for cities, 7 km for other places) for parks, gardens, markets, museums, temples, churches, forts, beaches, viewpoints and other sights of the types in `WikidataAttractions::TYPES`, including less famous ones that the country-wide import leaves out (very common kinds such as parish churches need a few Wikipedia editions). Up to 30 per destination, best known first; places already listed are only re-filed if this destination is closer. Photo credits are fetched for new photos.
- Best-known destinations go first; each is refreshed after 90 days. Run nightly by cron (300 a night) or once with `--batch=2000` to catch up. `--dest=ID` does one destination, `--country=IN` limits to countries.

## Restaurants: where to eat, reviews and table booking

- `bin/import-restaurants.php` asks OpenStreetMap (Overpass API, ODbL) for restaurants and cafes around each destination: every named one within 4 km of a city's centre (2.5 km elsewhere), well-documented ones (website and hours) within 10 km, and famous ones (a Wikidata entry) within 16 km. One query every few seconds, with a second Overpass server when the first is busy, best-known destinations first; each is refreshed after 60 days. Up to 60 per city (30 elsewhere), ranked by members' reviews, then fame (a Wikidata entry and its sitelinks), then how much is known (hours, phone, website, cuisine); chains rank lower. Photos only from Wikidata/Commons with credits. Each run keeps the best ones; weaker ones never reviewed make way. Gone from OpenStreetMap for 180 days and never reviewed: removed. `--force` redoes destinations done in the last 60 days. Run nightly by cron (200 a night) or `--batch=1000` to catch up; `--dest=ID`, `--country=IN`.
- Recommended: `--extract` takes a whole country at a time from its Geofabrik download (download.geofabrik.de), filtered with osmium (`apt install osmium-tool`) to restaurants and cafes, then deleted; only the small filtered file is kept in `storage/osm/` for 25 days. Very big countries are taken region by region. Same rings and ranking as the Overpass mode, minutes per country. `--extract` does the 6 countries done longest ago (`--countries=N` for more), `--extract --country=IN,LK` does those now. Nightly cron: `--extract --countries=8` refreshes every country about monthly.
- Pages: "Where to eat" on destination pages, `/destinations/{country}/{place}/restaurants` (cuisine, cafe and diet filters; filtered views are noindex), `/restaurants/{country}/{slug}` (hours, contact, directions, reviews, nearby). schema.org Restaurant with members' ratings only. Reviews use the same system and moderation as things to do.
- Table booking: Admin, Partners has OpenTable and TheFork (kind "Table booking", off). After a partner approves you, set its link pattern (`{ref}` = the partner's restaurant id, `{id}` = your affiliate id; Awin or Kwanko go in "Wrap with"), switch it on, and load which restaurants it covers with `php bin/restaurant-links.php links.csv` (columns: restaurant id or page address, partner, ref). "Reserve on ..." buttons then appear through `/go/{partner}?r={id}`. Without a partner, pages offer Call, Website and Directions.

## Trip builder and trip plans

- `/plan` is the trip builder: where to, how many days (and dates if known), who is going, interests and pace. `POST /api/trip` builds the plan (`app/Services/Itinerary.php`): the best things to do for those interests within reach of the place, grouped by area into days, ordered in a short loop, with clock times, travel times between stops (Google Routes with traffic for that day and hour, cached; walking under about 1 km), a lunch break, one Viator tour idea per day, more ideas and where to stay.
- Plans live at `/trip/{token}` (not indexed). Whoever made one (same browser session) can change it: move places earlier or later or to another day, remove, add from the ideas, add or remove days; each change rebuilds the times. Members keep plans in My trips (`/account#trips`); kept trips are in the data export and are deleted with the account. Unkept plans are deleted after 30 days by `bin/housekeeping.php`.
- The day-out planner with live traffic from where you are moved to `/plan/nearby`.

## Search engines, search and trip extras

- Admin, Integrations, Search engines: while "Let search engines list the site" is off (the default), destination and things-to-do pages carry `noindex` and `/sitemap.xml` answers 404. Switched on, they are indexable, `robots.txt` (served by `SeoController`) lists the sitemap, and `/sitemap.xml` indexes `/sitemaps/pages.xml`, `/sitemaps/destinations.xml` and `/sitemaps/things-N.xml` (40,000 addresses each).
- Destination and things-to-do pages include schema.org data (TouristDestination, TouristAttraction with geo, photo and, only from inoutin members' own reviews, a rating; BreadcrumbList) and use their own photo for link previews.
- `/search?q=` finds countries, destinations and things to do by name (search icon in the header).
- Trip plans with dates can be added to a calendar (`/trip/{token}/calendar.ics`, one event per stop at its planned time, local time) and printed (print layout hides buttons, partners and ideas).

## Travelpayouts partner links

- Admin, Integrations, Travelpayouts: API token (profile menu in Travelpayouts), partner ID (marker) and project ID. Partners with "Track through Travelpayouts" ticked (Admin, Partners) keep the brand's own address as the link pattern; on click, `/go/{partner}` asks the Links API (`App\Services\Travelpayouts`) for the tracked link, keeps it 30 days in `tp_links`, and falls back to the plain brand address if Travelpayouts cannot make one (program not joined). "Check tracking with Travelpayouts" on each partner tests it.
- Seeded and on: Tiqets and Klook (tickets), Kiwitaxi and Welcome Pickups (airport transfers), Localrent and EconomyBookings (car rental), Airalo and Yesim (eSIMs by country). They show as "Sort the rest of your trip" on destination, things-to-do and trip pages. Hotel brands (Booking.com, Agoda, Trip.com, Expedia) can go through Travelpayouts too once their programs are joined there: tick the box on that partner and remove the aid from its link pattern.
- inoutin is not WordPress, so the Travelpayouts WordPress plugin does not apply; this is the same idea built in.

## Tours: Viator

- Admin, Integrations, Viator: paste the API key (sandbox or production, and say which), pick the price currency, test. Then run `php bin/viator-sync.php` once and weekly by cron: it stores Viator's destination list locally (Viator asks partners to) and matches it to our countries and destinations.
- Tours appear on destination pages, things-to-do pages and trip plans, loaded after the page through `/api/tours`. Search results are kept under a day (`viator_products`, `viator_lists`), photos are served from our server (`/media/v/{code}`), and the "See on Viator" button goes through `/go/viator?t={code}`, which counts the click and redirects only to the viator.com product link Viator gave us (it carries our partner IDs), with our campaign label added.
- Admin, Partners has a Viator switch to hide all tours.

## Planner results

- `POST /api/plan` (same-site only, 40 per hour per IP) turns the planner's answers into a plan (`app/Services/Planner.php`): day outs use Google Routes `computeRouteMatrix` with live traffic for the chosen day and hour, drop places beyond the travel time, and compare leaving an hour earlier or later for the top three; trips show things to do at a known place plus the drive there, or suggest places for "surprise me".
- Travel times are cached (`route_cache`, origin rounded to about 1 km, by hour of week) and capped per day (Admin, Integrations, Maps and traffic); above the cap or without a key the planner uses distance estimates and says so.
- `POST /api/plan/summary` asks the AI set in admin for a short write-up using only the stored facts of that plan (kept one day in `storage/plans`).
