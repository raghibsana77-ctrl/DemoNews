<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Security;

final class AdminProfileController extends BaseController
{
    public function index(): void
    {
        $user = Auth::requireUser();
        $stmt = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM posts WHERE author_id = ?'
        );
        $stmt->execute([$user['id']]);
        $this->adminView('admin/profile', [
            'pageTitle' => 'My profile',
            'profile' => $user,
            'postCount' => (int) $stmt->fetchColumn(),
        ]);
    }

    public function update(): void
    {
        $user = Auth::requireUser();
        Csrf::require();
        try {
            \App\Models\User::update((int) $user['id'], [
                'name' => input('name'),
                'email' => input('email'),
                'role' => $user['role'],
                'bio' => input('bio'),
                'is_active' => 1,
            ]);
            Audit::log('profile.update', 'user', (int) $user['id']);
            flash('success', 'Profile updated.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/profile');
    }

    public function password(): void
    {
        $user = Auth::requireUser();
        Csrf::require();
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        if (!password_verify($current, $user['password_hash'])) {
            flash('error', 'Your current password is incorrect.');
            redirect('/admin/profile');
        }
        if ($new !== $confirm) {
            flash('error', 'The new passwords do not match.');
            redirect('/admin/profile');
        }
        try {
            \App\Models\User::setPassword((int) $user['id'], $new);
            Csrf::rotate();
            Audit::log('profile.password', 'user', (int) $user['id']);
            flash('success', 'Password changed.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/profile');
    }
}
