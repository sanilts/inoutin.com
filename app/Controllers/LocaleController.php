<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\Locale;

/** POST /locale: the visitor picks their country and currency at the bottom of a page */
final class LocaleController
{
    public function save(): void
    {
        // a same-site form only (no session needed, so ordinary visitors still get no sign-in cookie)
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($origin === '' || parse_url($origin, PHP_URL_HOST) . (parse_url($origin, PHP_URL_PORT) ? ':' . parse_url($origin, PHP_URL_PORT) : '') !== $host) {
            http_response_code(403);
            echo 'Please use the form on the page.';
            return;
        }
        $back = (string) ($_POST['back'] ?? '/');
        if (!preg_match('~^/(?!/)[^\s\\\\]*$~', $back)) {
            $back = '/';
        }
        $cc = strtoupper((string) ($_POST['country'] ?? ''));
        if ($cc === 'AUTO') {
            Locale::forget();
            redirect($back);
        }
        $cur = Locale::supported((string) ($_POST['currency'] ?? '')) ?? Locale::currency();
        Locale::choose(preg_match('/^[A-Z]{2}$/', $cc) && $cc !== 'XX' ? $cc : null, $cur);
        redirect($back);
    }
}
