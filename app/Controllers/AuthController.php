<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Security;

final class AuthController extends BaseController
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            redirect('/admin');
        }
        $this->view('auth/login', [
            'pageTitle' => 'Sign in — ' . site_name(),
            'metaDescription' => 'Staff sign-in.',
            'canonical' => url('admin/login'),
            'noindex' => true,
            'bodyClass' => 'auth-page',
        ], 'auth');
    }

    public function login(): void
    {
        Csrf::require();
        $email = input('email');
        $password = (string) ($_POST['password'] ?? '');
        if ($email === '' || $password === '') {
            flash('error', 'Enter your email and password.');
            remember_old(['email' => $email]);
            redirect('/admin/login');
        }

        $result = Auth::attempt($email, $password);
        if (!$result['ok']) {
            remember_old(['email' => $email]);
            flash('error', $result['error']);
            redirect('/admin/login');
        }

        clear_old();
        flash('success', 'Welcome back, ' . $result['user']['name'] . '.');
        redirect(Auth::intendedPath());
    }

    public function logout(): void
    {
        Csrf::require();
        Auth::logout();
        flash('success', 'You have been signed out.');
        redirect('/admin/login');
    }
}
