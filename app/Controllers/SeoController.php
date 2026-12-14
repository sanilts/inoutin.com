<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Services\Seo;

/** robots.txt and the XML sitemaps (sitemaps only while indexing is switched on) */
final class SeoController
{
    private const PER_FILE = 40000;

    /** GET /robots.txt */
    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        echo "User-agent: *\nAllow: /\nDisallow: /go/\nDisallow: /admin\nDisallow: /account\nDisallow: /api/\nDisallow: /trip/\n";
        if (Seo::indexing()) {
            echo "\nSitemap: " . Seo::base() . "/sitemap.xml\n";
        }
    }

    /** GET /sitemap.xml : the index of the sitemap files */
    public function index(): void
    {
        if (!$this->open()) {
            return;
        }
        $things = (int) DB::run('SELECT COUNT(*) FROM attractions')->fetchColumn();
        $files = ['/sitemaps/pages.xml', '/sitemaps/destinations.xml'];
        for ($i = 1; $i <= max(1, (int) ceil($things / self::PER_FILE)); $i++) {
            $files[] = "/sitemaps/things-{$i}.xml";
        }
        $files[] = '/sitemaps/blog.xml';
        $food = (int) DB::run('SELECT COUNT(*) FROM restaurants')->fetchColumn();
        for ($i = 1; $i <= (int) ceil($food / self::PER_FILE); $i++) {
            $files[] = "/sitemaps/restaurants-{$i}.xml";
        }
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($files as $f) {
            echo '<sitemap><loc>' . htmlspecialchars(Seo::base() . $f, ENT_XML1) . "</loc></sitemap>\n";
        }
        echo "</sitemapindex>\n";
    }

    /** GET /sitemaps/{name}.xml */
    public function file(string $name): void
    {
        if (!$this->open()) {
            return;
        }
        $urls = [];
        if ($name === 'pages') {
            $urls = ['/', '/destinations', '/plan', '/privacy', '/terms', '/review-guidelines', '/credits'];
            if (\App\Services\Flights::enabled()) {
                $urls[] = '/flights';
            }
            foreach (DB::run('SELECT slug FROM countries WHERE dest_count > 0 ORDER BY slug')->fetchAll() as $c) {
                $urls[] = "/destinations/{$c['slug']}";
                $urls[] = "/destinations/{$c['slug']}/things-to-do";
            }
        } elseif ($name === 'destinations') {
            foreach (DB::run('SELECT d.slug, c.slug AS cs, d.attr_count, d.rest_count FROM destinations d JOIN countries c ON c.id = d.country_id ORDER BY d.id')->fetchAll() as $d) {
                $urls[] = "/destinations/{$d['cs']}/{$d['slug']}";
                if ((int) $d['attr_count'] > 0) {
                    $urls[] = "/destinations/{$d['cs']}/{$d['slug']}/things-to-do";
                }
                if ((int) $d['rest_count'] > 0) {
                    $urls[] = "/destinations/{$d['cs']}/{$d['slug']}/restaurants";
                }
            }
        } elseif (preg_match('/^things-(\d{1,3})$/', $name, $m) && (int) $m[1] >= 1) {
            $off = ((int) $m[1] - 1) * self::PER_FILE;
            foreach (DB::run('SELECT a.slug, c.slug AS cs FROM attractions a JOIN countries c ON c.id = a.country_id ORDER BY a.id LIMIT ' . self::PER_FILE . ' OFFSET ' . $off)->fetchAll() as $a) {
                $urls[] = "/things-to-do/{$a['cs']}/{$a['slug']}";
            }
        }
        if ($name === 'blog') {
            $urls[] = '/blog';
            foreach (DB::run('SELECT p.slug FROM posts p WHERE ' . \App\Repos\Posts::LIVE . ' ORDER BY p.publish_at DESC')->fetchAll(\PDO::FETCH_COLUMN) as $slug) {
                $urls[] = '/blog/' . $slug;
            }
            foreach (\App\Repos\Posts::terms('category') as $c) {
                if ((int) $c['live_posts'] > 0) {
                    $urls[] = '/blog/category/' . $c['slug'];
                }
            }
        }
        if (preg_match('/^restaurants-(\d{1,3})$/', $name, $m) && (int) $m[1] >= 1) {
            $off = ((int) $m[1] - 1) * self::PER_FILE;
            foreach (DB::run('SELECT r.slug, c.slug AS cs FROM restaurants r JOIN countries c ON c.id = r.country_id ORDER BY r.id LIMIT ' . self::PER_FILE . ' OFFSET ' . $off)->fetchAll() as $r) {
                $urls[] = "/restaurants/{$r['cs']}/{$r['slug']}";
            }
        }
        if (!$urls) {
            http_response_code(404);
            return;
        }
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        $base = Seo::base();
        foreach ($urls as $u) {
            echo '<url><loc>' . htmlspecialchars($base . $u, ENT_XML1) . "</loc></url>\n";
        }
        echo "</urlset>\n";
    }

    private function open(): bool
    {
        if (!Seo::indexing()) {
            http_response_code(404);
            header('Content-Type: text/plain');
            echo "Not published: search engine listing is switched off.\n";
            return false;
        }
        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=21600');
        return true;
    }
}
