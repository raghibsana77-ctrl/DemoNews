<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Security;
use App\Models\User;

final class AdminUserController extends BaseController
{
    public function index(): void
    {
        Auth::requirePermission('users');
        $this->adminView('admin/users/index', [
            'pageTitle' => 'Team',
            'items' => User::all(),
        ]);
    }

    public function save(): void
    {
        $actor = Auth::requirePermission('users');
        Csrf::require();
        $id = (int) input('id');
        $role = input('role', 'editor');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($id === (int) $actor['id']) {
            if ($role !== 'admin' || $isActive !== 1) {
                flash('error', 'You cannot remove your own administrator access or deactivate your own account.');
                redirect('/admin/users');
            }
        }

        if ($id && $role !== 'admin') {
            $existing = User::find($id);
            if ($existing && $existing['role'] === 'admin') {
                $admins = (int) \App\Core\Database::pdo()->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
                if ($admins <= 1) {
                    flash('error', 'The last administrator must remain an administrator.');
                    redirect('/admin/users');
                }
            }
        }

        try {
            if ($id) {
                User::update($id, [
                    'name' => input('name'),
                    'email' => input('email'),
                    'role' => $role,
                    'bio' => input('bio'),
                    'is_active' => $isActive,
                ]);
                Audit::log('user.update', 'user', $id, ['role' => $role]);
                flash('success', 'Team member updated.');
            } else {
                $newId = User::create([
                    'name' => input('name'),
                    'email' => input('email'),
                    'password' => (string) ($_POST['password'] ?? ''),
                    'role' => $role,
                    'bio' => input('bio'),
                    'is_active' => $isActive,
                ]);
                Audit::log('user.create', 'user', $newId, ['role' => $role]);
                flash('success', 'Team member added.');
            }
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/users');
    }

    public function password(int $id): void
    {
        Auth::requirePermission('users');
        Csrf::require();
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');
        if ($password !== $confirm) {
            flash('error', 'The two passwords do not match.');
            redirect('/admin/users');
        }
        try {
            User::setPassword($id, $password);
            Audit::log('user.password', 'user', $id);
            flash('success', 'Password changed. Share it with the team member through a secure channel.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/users');
    }

    public function delete(int $id): void
    {
        $actor = Auth::requirePermission('users');
        Csrf::require();
        try {
            User::delete($id, (int) $actor['id']);
            Audit::log('user.delete', 'user', $id);
            flash('success', 'Team member removed.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/users');
    }
}
