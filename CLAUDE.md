# inoutin.com: notes for Claude

## Product
AI trip planner (day outings to long holidays) for global travellers. Free to use; revenue from affiliate links and partner APIs. **No payment transactions on this site.** Must stay legal in every jurisdiction: affiliate disclosure on pages with partner links, cookie consent before any tracking or affiliate cookies, privacy notice (GDPR, UK GDPR, India DPDP, CCPA). Never scrape partner prices; use their APIs or feeds only.

## Code rules
- Plain PHP 8.1+, no Composer, no framework. Namespace `App\` maps to `app/`.
- All SQL through `App\Core\DB::run()` with bound parameters. Escape output with `e()`.
- Schema changes only as new files in `database/migrations/NNNN_name.sql` (never edit an applied one).
- Keep pages fast: self-hosted fonts, no third-party scripts on page load unless the user asks.
- Brand: Hibiscus `#F0306E`, Ink `#0E1024`, font Plus Jakarta Sans. Logo SVGs in `public/assets/img/`.
- Writing style for site copy: no em dashes.

## Deploy
Push to `main`; the user runs `inoutin-deploy` on the droplet (pull, lint with rollback, migrate, reload PHP-FPM). App lives at `/var/www/inoutin.com`.

## Server scripts for the user
The user pastes commands into PuTTY. Keep any script you give them small and self-contained, idempotent, and safe to re-run. Never write a bare www hostname in text they will paste: build it in code (for example `W=www; WWW="$W.$DOM"`).
