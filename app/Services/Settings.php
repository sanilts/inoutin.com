<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

/**
 * Integration and site settings, edited by admins at /admin/settings and stored in app_settings.
 * Passwords and API keys are encrypted (libsodium) with a key kept outside the database:
 * APP_KEY in .env if set, otherwise storage/app.key (created on first use).
 * A value saved in the admin area wins over the same name in .env.
 */
final class Settings
{
    /** Group => [title, intro, fields]. Field: key => [label, type, help, default] */
    public const GROUPS = [
        'mail' => ['Email', 'Used for sign-up confirmations, password resets and review decisions. Connect a sending service by API, or any SMTP server. Until one is set up, emails are written to storage/logs/mail.log.', [
            'mail_driver'     => ['Sending service', 'select:smtp=SMTP server|postmark=Postmark|sendgrid=SendGrid|mailgun=Mailgun|ses=Amazon SES|brevo=Brevo (Sendinblue)|resend=Resend|mailjet=Mailjet|sparkpost=SparkPost', '', 'smtp'],
            'mail_host'       => ['SMTP server', 'text', 'For example smtp.office365.com or smtp.zoho.com.', '', 'smtp'],
            'mail_port'       => ['Port', 'number', '587 (STARTTLS) or 465 (SSL).', '587', 'smtp'],
            'mail_user'       => ['Username', 'text', '', '', 'smtp'],
            'mail_pass'       => ['Password', 'secret', 'Stored encrypted.', '', 'smtp'],
            'mail_api_key'    => ['API key', 'secret', 'Postmark: the Server API token. Amazon SES: the access key ID. Others: an API key with permission to send. Stored encrypted.', '', 'postmark,sendgrid,mailgun,ses,brevo,resend,mailjet,sparkpost'],
            'mail_api_secret' => ['Secret key', 'secret', 'Mailjet: the secret key. Amazon SES: the secret access key. Stored encrypted.', '', 'ses,mailjet'],
            'mail_domain'     => ['Sending domain', 'text', 'The domain set up in Mailgun, for example mg.inoutin.com.', '', 'mailgun'],
            'mail_region'     => ['Region', 'text', 'Amazon SES: for example ap-south-1 or eu-west-1. Mailgun and SparkPost: us or eu.', '', 'mailgun,ses,sparkpost'],
            'mail_from'       => ['From address', 'email', 'Must be a sender or domain your service has verified, for example noreply@inoutin.com.', 'noreply@inoutin.com'],
            'mail_from_name'  => ['From name', 'text', '', 'inoutin'],
        ]],
        'ai' => ['AI', 'The language model behind the trip planner. Pick a provider and paste an API key from its console.', [
            'ai_provider' => ['Provider', 'select:anthropic=Anthropic Claude|openai=OpenAI|gemini=Google Gemini', '', 'anthropic'],
            'ai_api_key'  => ['API key', 'secret', 'Stored encrypted. Leave blank to keep the saved one.', ''],
            'ai_model'    => ['Model', 'text', 'For example claude-haiku-5-5 or claude-sonnet-5-5 (Anthropic), or the model name from your OpenAI or Gemini console.', 'claude-haiku-5-5'],
        ]],
        'images' => ['Cover images', 'Makes blog cover photos with Google Gemini (Nano Banana) from the post editor. Get a key at aistudio.google.com, API keys. Each image costs a few cents and carries Google\'s invisible SynthID watermark; posts credit it as an AI-generated image.', [
            'gemini_image_key'   => ['Gemini API key', 'secret', 'Leave empty to use the AI key above when the AI provider is Google Gemini. Stored encrypted.', ''],
            'gemini_image_model' => ['Image model', 'select:gemini-3.1-flash-image=Nano Banana 2 (Gemini 3.1 Flash Image), good and quick|gemini-nano-banana-3=Nano Banana 3, newest|gemini-3-pro-image=Nano Banana Pro, best detail, costs more|gemini-3.1-flash-lite-image=Nano Banana 2 Lite, cheapest|gemini-2.5-flash-image=Gemini 2.5 Flash Image, older', '', 'gemini-3.1-flash-image'],
        ]],
        'maps' => ['Maps and traffic', 'Travel times that account for traffic by time of day and day of week.', [
            'google_routes_key' => ['Google Routes API key', 'secret', 'From Google Cloud console: enable the Routes API, create a key restricted to the Routes API and this server\'s IP addresses. Stored encrypted.', ''],
            'routes_daily_cap'  => ['Daily limit for route lookups', 'number', 'Each place checked for one plan is one lookup; repeat trips come from the cache free. 1000 a day stays within the India free allowance (35,000 a month). Above the limit the planner shows estimates instead.', '1000'],
        ]],
        'viator' => ['Viator tours', 'Tours and experiences on destination pages, things to do and trip plans. Booking happens on viator.com; you earn commission on bookings made within 30 days. In your Viator partner account: Tools, API Access. Use the sandbox key while testing, then the production key.', [
            'viator_api_key'  => ['API key', 'secret', 'The key from Tools, API Access (sandbox or production, matching the setting below). Stored encrypted.', ''],
            'viator_env'      => ['Which key is it', 'select:sandbox=Sandbox (test data)|live=Production (real tours)', 'Sandbox returns test tours with working links; switch to Production with the production key before launch.', 'sandbox'],
            'viator_currency' => ['Default currency for prices', 'select:USD=US dollar|EUR=Euro|GBP=Pound sterling|INR=Indian rupee|AUD=Australian dollar|CAD=Canadian dollar|SGD=Singapore dollar|AED=UAE dirham|JPY=Japanese yen', 'Used when the visitor\'s country is unknown. With IPzentra on, or when a visitor picks a currency at the bottom of the page, they see prices in their own currency. Prices are "from" prices, refreshed at least once a day; the traveller sees the final price on Viator.', 'USD'],
            'viator_campaign' => ['Campaign label', 'text', 'Optional. Added to links as campaign so Viator reports show where bookings came from, for example inoutin. The page type is added after it.', 'inoutin'],
        ]],
        'travelpayouts' => ['Travelpayouts', 'Partner links for the programs you have joined in Travelpayouts (tickets, transfers, car rental, eSIMs, and hotels once joined), made with its Links API so every click is tracked to you. Also the site verification and Drive script: use Verify only until Travelpayouts confirms the site, then After consent.', [
            'tp_api_token'  => ['API token', 'secret', 'In Travelpayouts: your profile menu, API token. Stored encrypted.', ''],
            'tp_marker'     => ['Partner ID (marker)', 'number', 'Shown at the bottom left of your Travelpayouts account, for example 820710.', '820710'],
            'tp_project_id' => ['Project ID', 'number', 'The project these links and the script belong to: the number after t= in the script code, for example 615581.', '615581'],
            'tp_mode'       => ['When to load it', 'select:off=Off|consent=After the visitor accepts (recommended)|verify=On every page, for verification only', '', 'off'],
        ]],
        'flights' => ['Flights (Aviasales)', 'Flight search at /flights and the flights box on destination pages, with prices from the Aviasales Data API (the cheapest fares Aviasales users found in the last few days) and links to a live search. Uses the Travelpayouts API token above; join the Aviasales program in Travelpayouts first. Switch it on or off with the Aviasales partner on the Partners page.', [
            'fl_wl_url' => ['White Label address (optional)', 'text', 'Your Travelpayouts White Label for flights, for example https://flights.inoutin.com. When set, "See live prices" opens the full search there with your branding; when empty it opens Aviasales.', ''],
        ]],
        'bouncebell' => ['BounceBell (sign-up email check)', 'Checks each new sign-up\'s email address with BounceBell before the account is made, so fake, mistyped and throwaway addresses are turned away and no confirmation email is sent to them. If BounceBell does not answer or has no credits, sign-up carries on as normal. In your BounceBell account: API, create a key. One credit per check; unknown results are free, and each address is checked once a month at most.', [
            'bouncebell_key'   => ['API key', 'secret', 'Stored encrypted.', ''],
            'bouncebell_mode'  => ['Use it', 'select:off=Off (sign-ups are not checked)|on=On (check every new sign-up)', '', 'off'],
            'bouncebell_allow' => ['Who can sign up', 'select:valid,unknown=Valid and unknown addresses (recommended)|valid,unknown,catch_all=Valid, unknown and catch-all addresses|valid=Valid addresses only', 'Invalid, throwaway (disposable) and shared (info@, admin@) addresses are always refused. Catch-all domains accept any address, so a mistyped one there cannot be caught.', 'valid,unknown'],
        ]],
        'ipzentra' => ['IPzentra (visitor country)', 'Works out each visitor\'s country from their internet address, like TripAdvisor does, to show prices in their currency, distances in km or miles, and places in their country first. Visitors can always change it at the bottom of every page. Only a hashed form of the visitor\'s network and the result are kept, for 30 days. In your IPzentra account: API keys, create a server key and allow this server\'s IP address.', [
            'ipzentra_key'  => ['API key', 'secret', 'A server key (not a browser key). Stored encrypted.', ''],
            'ipzentra_mode' => ['Use it', 'select:off=Off (everyone sees the defaults below)|on=On (guess country and currency from the visitor\'s network)', 'The free plan allows 1,000 lookups a day; each network is looked up at most once a month, and search engine bots are never looked up.', 'off'],
        ]],
        'restaurants' => ['Restaurants', 'Restaurants and cafes come from OpenStreetMap (free, credited on each page) and are refreshed by bin/import-restaurants.php. Table booking partners (OpenTable, TheFork) are switched on under Partners once they approve you.', [
            'overpass_url' => ['OpenStreetMap data server', 'text', 'An Overpass API address. The public server is free for modest use; leave as it is unless you run your own.', \App\Services\Overpass::DEFAULT_URL],
        ]],
        'search' => ['Search engines', 'While this is off, every page asks Google and others not to list it (noindex), and there is no sitemap. Switch it on once the legal pages are checked and you are happy for the site to appear in search results; then submit the sitemap in Google Search Console and Bing Webmaster Tools.', [
            'seo_index' => ['Let search engines list the site', 'select:off=Off (pages are not listed)|on=On (pages are listed, sitemap published)', 'Sitemap address once on: /sitemap.xml', 'off'],
            'google_site_verification' => ['Google site verification code', 'text', 'From Google Search Console, "HTML tag" method: paste only the content="..." value. It is added to every page.', ''],
            'bing_site_verification' => ['Bing site verification code', 'text', 'From Bing Webmaster Tools, "Meta tag" method: paste only the content value.', ''],
        ]],
        'searchconsole' => ['Google Search Console data', 'Brings the searches people used to find inoutin into the console (Reports, Google search). In Google Cloud: create a project, enable the "Google Search Console API", create a service account and a JSON key. Then in Search Console, Settings, Users and permissions, add the service account\'s email as a user (Restricted is enough). Imported daily by bin/search-console.php.', [
            'gsc_property' => ['Search Console property', 'text', 'A domain property is written sc-domain:inoutin.com; a URL property is written exactly as in Search Console, such as https://inoutin.com/', 'sc-domain:inoutin.com'],
            'gsc_service_account' => ['Service account key (JSON)', 'secret', 'Paste the whole contents of the downloaded JSON key file. Stored encrypted.', ''],
        ]],
        'blog' => ['Blog', 'Settings for the blog at /blog.', [
            'blog_timezone' => ['Time zone for scheduling posts', 'select:Asia/Kolkata=India (IST)|Europe/London=United Kingdom|UTC=UTC|Asia/Dubai=Gulf (GST)|Asia/Singapore=Singapore|America/New_York=US Eastern|America/Los_Angeles=US Pacific|Australia/Sydney=Sydney', 'Dates and times in the post editor are in this zone.', 'Asia/Kolkata'],
            'blog_comments' => ['Reader comments', 'select:on=On (members can comment; checked like reviews)|off=Off everywhere', '', 'on'],
        ]],
        'company' => ['Company and legal', 'Shown in the privacy notice, terms and review guidelines. Have a lawyer check those pages before launch.', [
            'legal_operator'   => ['Company that runs inoutin', 'text', 'The registered name, for example a Pvt Ltd.', ''],
            'legal_address'    => ['Registered address', 'textarea', '', ''],
            'legal_email'      => ['General contact email', 'email', '', ''],
            'privacy_email'    => ['Privacy and grievance email', 'email', 'Published as the contact for privacy requests and complaints (GDPR, UK GDPR, India DPDP, CCPA).', ''],
            'legal_law'        => ['Governing law', 'text', 'For example: the laws of India, with courts in Bengaluru.', ''],
        ]],
    ];

    private static ?array $cache = null;

    public static function get(string $key, ?string $default = null): ?string
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                foreach (DB::run('SELECT setting_key, setting_value FROM app_settings')->fetchAll() as $r) {
                    self::$cache[$r['setting_key']] = $r['setting_value'];
                }
            } catch (\Throwable $e) {
                error_log('settings: ' . $e->getMessage());
            }
        }
        $v = self::$cache[$key] ?? null;
        if ($v !== null && $v !== '') {
            return str_starts_with($v, 'enc:') ? self::decrypt($v) : $v;
        }
        $fromEnv = env(strtoupper($key));
        if ($fromEnv !== null && $fromEnv !== '') {
            return $fromEnv;
        }
        return $default ?? self::field($key)[3] ?? null;
    }

    public static function isSet(string $key): bool
    {
        return (string) self::get($key, '') !== '';
    }

    public static function set(string $key, ?string $value): void
    {
        $field = self::field($key);
        if ($value !== null && $value !== '' && ($field[1] ?? '') === 'secret') {
            $value = self::encrypt($value);
        }
        DB::run('INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value]);
        self::$cache = null;
    }

    /** How a saved secret is shown in its input: the first four characters, then dots */
    public static function mask(string $value): string
    {
        return mb_substr($value, 0, 4) . str_repeat('•', 12);
    }

    public static function field(string $key): ?array
    {
        foreach (self::GROUPS as [, , $fields]) {
            if (isset($fields[$key])) {
                return $fields[$key];
            }
        }
        return null;
    }

    /** A server-side secret for keyed hashes (never leaves the server) */
    public static function pepper(): string
    {
        return hash('sha256', 'inoutin-pepper|' . self::key(), true);
    }

    private static function key(): string
    {
        $k = (string) env('APP_KEY', '');
        if ($k !== '') {
            return sodium_crypto_generichash($k, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        }
        $file = STORAGE_PATH . '/app.key';
        if (!is_file($file)) {
            $old = umask(0027);
            file_put_contents($file, base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)), LOCK_EX);
            umask($old);
            if (function_exists('posix_getuid') && posix_getuid() === 0) {
                @chown($file, fileowner(STORAGE_PATH)); // created by a root CLI run: hand it to the web user
                @chgrp($file, filegroup(STORAGE_PATH));
            }
        }
        return base64_decode(trim((string) file_get_contents($file)));
    }

    private static function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return 'enc:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key()));
    }

    private static function decrypt(string $stored): ?string
    {
        $raw = base64_decode(substr($stored, 4), true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), self::key());
        return $plain === false ? null : $plain;
    }
}
