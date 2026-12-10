<?php
declare(strict_types=1);

/*
 * Give a member admin rights (or take them away). They must have signed up on the site first.
 *   php bin/make-admin.php you@example.com
 *   php bin/make-admin.php you@example.com --remove
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

$email = strtolower(trim((string) ($argv[1] ?? '')));
if ($email === '') {
    fwrite(STDERR, "Usage: php bin/make-admin.php email [--remove]\n");
    exit(1);
}
$role = in_array('--remove', $argv, true) ? 'member' : 'admin';
$n = App\Core\DB::run('UPDATE users SET role = ? WHERE email = ?', [$role, $email])->rowCount();
$exists = App\Core\DB::run('SELECT COUNT(*) FROM users WHERE email = ?', [$email])->fetchColumn();
if (!$exists) {
    fwrite(STDERR, "No member with that email. Sign up on the site first, then run this again.\n");
    exit(1);
}
echo $role === 'admin' ? "{$email} is now an admin. Sign in and open /admin\n" : "{$email} is no longer an admin.\n";
