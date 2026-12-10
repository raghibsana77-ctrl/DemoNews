<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Database;
use App\Core\DemoSeeder;
use App\Core\Security;
use App\Core\Setting;
use App\Models\User;

final class SetupController extends BaseController
{
    public function form(): void
    {
        if ($this->isLocked()) {
            redirect('/admin/login');
        }
        // The database does not exist yet, so render directly instead of going
        // through BaseController::view() (which queries navigation tables).
        \App\Core\View::render('setup', [
            'pageTitle' => 'Set up your newsroom',
            'bodyClass' => 'auth-page setup-page',
            'noindex' => true,
            'navCategories' => [],
            'footerPages' => [],
            'breakingTicker' => [],
        ], 'auth');
    }

    public function install(): void
    {
        Csrf::require();
        if ($this->isLocked()) {
            redirect('/admin/login');
        }

        $siteName = input('site_name', 'BharatPulse');
        $tagline = input('tagline', 'India. In focus.');
        $name = input('name');
        $email = input('email');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        $demo = isset($_POST['demo']);

        $errors = [];
        if (mb_strlen($siteName) < 2) {
            $errors[] = 'Give your newsroom a name.';
        }
        if (mb_strlen($name) < 2) {
            $errors[] = 'Enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        $pw = Security::validatePassword($password);
        if (!$pw['ok']) {
            $errors[] = $pw['error'];
        }
        if ($password !== $confirm) {
            $errors[] = 'The two passwords do not match.';
        }

        if ($errors) {
            remember_old(['site_name' => $siteName, 'tagline' => $tagline, 'name' => $name, 'email' => $email]);
            flash('error', implode(' ', $errors));
            redirect('/setup');
        }

        try {
            if (!Database::isInstalled()) {
                Database::install();
            }
            Database::install(); // idempotent; also handles a partially-created database
            Setting::seedDefaults();
            Setting::set('site_name', mb_substr($siteName, 0, 80));
            Setting::set('tagline', mb_substr($tagline !== '' ? $tagline : 'India. In focus.', 0, 120));

            if ((int) Database::pdo()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
                flash('error', 'Setup has already been completed.');
                redirect('/admin/login');
            }

            $userId = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => 'admin',
                'bio' => 'Editor at ' . $siteName . '.',
                'is_active' => 1,
            ]);

            if ($demo) {
                DemoSeeder::run($userId);
            } else {
                DemoSeeder::seedPagesOnly();
            }

            clear_old();
            flash('success', 'Your newsroom is ready. Sign in with the administrator account you just created.');
            redirect('/admin/login');
        } catch (\Throwable $e) {
            error_log('[BharatPulse setup] ' . $e->getMessage());
            remember_old(['site_name' => $siteName, 'tagline' => $tagline, 'name' => $name, 'email' => $email]);
            $message = 'Setup could not finish. ';
            if (\App\Core\Config::bool('APP_DEBUG')) {
                $message .= $e->getMessage();
            } else {
                $message .= 'Check your database credentials and file permissions, then try again.';
            }
            flash('error', $message);
            redirect('/setup');
        }
    }

    private function isLocked(): bool
    {
        try {
            if (!Database::isInstalled()) {
                return false;
            }
            return (int) Database::pdo()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
        } catch (\Throwable) {
            return false;
        }
    }
}
