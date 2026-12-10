<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repos\Users;
use App\Services\Settings;

/** Privacy notice, terms of use and review guidelines. Company details come from /admin/settings. */
final class PageController
{
    private function legal(): array
    {
        return [
            'operator' => Settings::get('legal_operator', '') ?: 'the operator of inoutin.com',
            'address'  => (string) Settings::get('legal_address', ''),
            'email'    => (string) (Settings::get('legal_email', '') ?: Settings::get('privacy_email', '')),
            'privacy'  => (string) (Settings::get('privacy_email', '') ?: Settings::get('legal_email', '')),
            'law'      => (string) Settings::get('legal_law', ''),
            'version'  => Users::TERMS_VERSION,
        ];
    }

    public function privacy(): void
    {
        View::render('pages/privacy', ['title' => 'Privacy notice | inoutin', 'description' => 'How inoutin collects, uses and protects personal data.'] + $this->legal());
    }

    public function terms(): void
    {
        View::render('pages/terms', ['title' => 'Terms of use | inoutin', 'description' => 'The rules for using inoutin and its member accounts.'] + $this->legal());
    }

    public function guidelines(): void
    {
        View::render('pages/review-guidelines', ['title' => 'How reviews work | inoutin', 'description' => 'Who can write reviews on inoutin, what is allowed, and how we check them.'] + $this->legal());
    }
}
