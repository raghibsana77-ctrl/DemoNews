<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $cached = null;
    private static bool $loaded = false;

    public static function attempt(string $email, string $password): array
    {
        $email = mb_strtolower(trim($email));
        $pdo = Database::pdo();
        $window = max(1, Config::int('LOGIN_WINDOW_MINUTES', 15));
        $max = max(3, Config::int('LOGIN_MAX_ATTEMPTS', 5));
        $since = gmdate('Y-m-d H:i:s', time() - ($window * 60));
        $emailHash = hash_hmac('sha256', $email, Config::appKey());
        $ipHash = Security::hashIp();

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email_hash = ? AND ip_hash = ? AND success = 0 AND attempted_at >= ?'
        );
        $stmt->execute([$emailHash, $ipHash, $since]);
        $emailFailures = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip_hash = ? AND success = 0 AND attempted_at >= ?'
        );
        $stmt->execute([$ipHash, $since]);
        $ipFailures = (int) $stmt->fetchColumn();

        if ($emailFailures >= $max || $ipFailures >= ($max * 4)) {
            return ['ok' => false, 'error' => "Too many attempts. Please wait {$window} minutes and try again."];
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $dummy = '$2y$12$Q9wZ2hWJfP8y3T5nB1c0eOa8lP7kM4sV6xR2uY9dC1bN0gH5jK3qS';
        $verified = $user ? password_verify($password, $user['password_hash']) : password_verify($password, $dummy);

        if (!$user || !$verified || (int) $user['is_active'] !== 1) {
            $insert = $pdo->prepare(
                'INSERT INTO login_attempts (email_hash, ip_hash, success, attempted_at) VALUES (?, ?, 0, ?)'
            );
            $insert->execute([$emailHash, $ipHash, now()]);
            return ['ok' => false, 'error' => 'Email or password is incorrect.'];
        }

        if (password_needs_rehash($user['password_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT)) {
            $update = $pdo->prepare('UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?');
            $update->execute([Security::hashPassword($password), now(), $user['id']]);
        }

        $insert = $pdo->prepare(
            'INSERT INTO login_attempts (email_hash, ip_hash, success, attempted_at) VALUES (?, ?, 1, ?)'
        );
        $insert->execute([$emailHash, $ipHash, now()]);

        // Keep the table small without needing a cron job.
        $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([
            gmdate('Y-m-d H:i:s', time() - 7 * 86400),
        ]);

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['_created'] = time();
        $_SESSION['_last_activity'] = time();
        Csrf::rotate();

        $update = $pdo->prepare('UPDATE users SET last_login_at = ?, updated_at = ? WHERE id = ?');
        $update->execute([now(), now(), $user['id']]);

        self::$cached = null;
        self::$loaded = false;
        Audit::log('auth.login', 'user', (int) $user['id']);
        return ['ok' => true, 'error' => '', 'user' => $user];
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$cached;
        }
        self::$loaded = true;
        $id = (int) ($_SESSION['user_id'] ?? 0);
        if ($id < 1) {
            return self::$cached = null;
        }
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user || (int) $user['is_active'] !== 1) {
            unset($_SESSION['user_id']);
            return self::$cached = null;
        }
        return self::$cached = $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        if ($permission === 'admin') {
            return $user['role'] === 'admin';
        }
        if ($user['role'] === 'admin') {
            return true;
        }
        return in_array($permission, ['dashboard', 'content', 'media', 'comments', 'subscribers', 'messages', 'pages'], true);
    }

    public static function requireUser(): array
    {
        $user = self::user();
        if (!$user) {
            $_SESSION['_intended'] = Router::currentPath();
            flash('warning', 'Please sign in to continue.');
            redirect('/admin/login');
        }
        return $user;
    }

    public static function requirePermission(string $permission): array
    {
        $user = self::requireUser();
        if (!self::can($permission)) {
            http_response_code(403);
            View::renderAdminError(403, 'Access denied', 'Your account does not have permission to open this section.');
        }
        return $user;
    }

    public static function logout(): void
    {
        $user = self::user();
        if ($user) {
            Audit::log('auth.logout', 'user', (int) $user['id']);
        }
        self::$cached = null;
        self::$loaded = true;
        Security::destroySession();
    }

    public static function intendedPath(): string
    {
        $path = (string) ($_SESSION['_intended'] ?? '/admin');
        unset($_SESSION['_intended']);
        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return '/admin';
        }
        return $path;
    }

    public static function roleLabel(string $role): string
    {
        return $role === 'admin' ? 'Administrator' : 'Editor';
    }
}
