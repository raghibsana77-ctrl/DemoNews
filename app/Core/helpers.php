<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Setting;

/** Escape text for HTML output. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an absolute application URL (APP_URL may include a subdirectory). */
function url(string $path = ''): string
{
    $base = rtrim(Config::get('APP_URL', ''), '/');
    if ($path === '') {
        return $base . '/';
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $local = Config::root('public/' . ltrim($path, '/'));
    $version = is_file($local) ? (string) filemtime($local) : '1';
    return url($path) . '?v=' . $version;
}

function media_url(int|string|null $id, string $slug = ''): string
{
    if (!$id) {
        return '';
    }
    $suffix = $slug !== '' ? '/' . rawurlencode($slug) : '';
    return url('media/' . (int) $id . $suffix);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function setting(string $key, string $default = ''): string
{
    return Setting::get($key, $default);
}

function site_name(): string
{
    return setting('site_name', Config::get('APP_NAME', 'BharatPulse'));
}

function site_tagline(): string
{
    return setting('tagline', 'India. In focus.');
}

function now(): string
{
    return gmdate('Y-m-d H:i:s');
}

function format_date(?string $date, string $format = 'd M Y, h:i A'): string
{
    if (!$date) {
        return '';
    }
    try {
        $utc = new DateTimeImmutable($date, new DateTimeZone('UTC'));
        return $utc->setTimezone(new DateTimeZone(Config::get('APP_TIMEZONE', 'Asia/Kolkata')))->format($format);
    } catch (Throwable) {
        return $date;
    }
}

/** Convert a UTC database datetime into a value suitable for <input type="datetime-local">. */
function datetime_local(?string $utc): string
{
    if (!$utc) {
        return '';
    }
    try {
        $date = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
        return $date->setTimezone(new DateTimeZone(Config::get('APP_TIMEZONE', 'Asia/Kolkata')))->format('Y-m-d\TH:i');
    } catch (Throwable) {
        return '';
    }
}

/** Convert a datetime-local value (newsroom timezone) into UTC for storage. */
function local_datetime_to_utc(string $local): string
{
    if (trim($local) === '') {
        return '';
    }
    try {
        $date = new DateTimeImmutable($local, new DateTimeZone(Config::get('APP_TIMEZONE', 'Asia/Kolkata')));
        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    } catch (Throwable) {
        return '';
    }
}

function time_ago(?string $date): string
{    if (!$date) {
        return '';
    }
    try {
        $then = new DateTimeImmutable($date, new DateTimeZone('UTC'));
        $diff = time() - $then->getTimestamp();
    } catch (Throwable) {
        return '';
    }
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' min ago';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' hr ago';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . ' day' . (floor($diff / 86400) === 1 ? '' : 's') . ' ago';
    }
    return format_date($date, 'd M Y');
}

function reading_time(string $html): int
{
    $text = trim(strip_tags($html));
    $words = $text === '' ? 0 : count(preg_split('/\s+/', $text) ?: []);
    return max(1, (int) ceil($words / 220));
}

function excerpt_text(string $text, int $length = 180): string
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $length), " \t\n\r\0\x0B.,") . '…';
}

function redirect(string $path, int $status = 302): never
{
    header('Location: ' . (preg_match('#^https?://#i', $path) ? $path : url($path)), true, $status);
    exit;
}

function back(string $fallback = '/'): never
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host = parse_url(Config::get('APP_URL'), PHP_URL_HOST);
    $refHost = parse_url($referer, PHP_URL_HOST);
    if ($referer && $host && $refHost && strcasecmp($host, $refHost) === 0) {
        header('Location: ' . $referer);
        exit;
    }
    redirect($fallback);
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** @return array<int, array{type:string,message:string}> */
function flashes(): array
{
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($items) ? $items : [];
}

function old(string $key, string $default = ''): string
{
    return (string) ($_SESSION['_old'][$key] ?? $default);
}

function remember_old(array $input): void
{
    unset($input['_token'], $input['password'], $input['password_confirm']);
    $_SESSION['_old'] = $input;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function current_user(): ?array
{
    return Auth::user();
}

function is_admin(): bool
{
    return Auth::can('admin');
}

function can(string $permission): bool
{
    return Auth::can($permission);
}

function ip_hash(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return hash_hmac('sha256', $ip, Config::appKey());
}

function slugify(string $text): string
{
    $text = trim(mb_strtolower($text));
    if (function_exists('iconv')) {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($ascii !== false) {
            $text = strtolower($ascii);
        }
    }
    $text = preg_replace('/[^a-z0-9]+/u', '-', $text) ?? '';
    $text = trim($text, '-');
    if ($text === '') {
        $text = 'story-' . substr(bin2hex(random_bytes(3)), 0, 6);
    }
    return mb_substr($text, 0, 180);
}

function unique_slug(string $table, string $slug, ?int $ignoreId = null): string
{
    $base = $slug;
    $candidate = $base;
    $i = 2;
    $pdo = Database::pdo();
    while (true) {
        $sql = "SELECT COUNT(*) FROM {$table} WHERE slug = ?";
        $params = [$candidate];
        if ($ignoreId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $ignoreId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ((int) $stmt->fetchColumn() === 0) {
            return $candidate;
        }
        $candidate = $base . '-' . $i;
        $i++;
    }
}

function query_int(string $key, int $default = 1): int
{
    $value = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
    return $value !== null && $value !== false && $value > 0 ? (int) $value : $default;
}

function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function array_input(string $key): array
{
    $value = $_POST[$key] ?? [];
    return is_array($value) ? $value : [];
}

function checked(mixed $value): string
{
    return $value ? 'checked' : '';
}

function selected(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? 'selected' : '';
}

function category_placeholder_class(string $slug = ''): string
{
    $allowed = ['india', 'politics', 'business', 'technology', 'sports', 'entertainment', 'world', 'health', 'education', 'lifestyle'];
    return in_array($slug, $allowed, true) ? $slug : 'default';
}

/** @return array{total:int,pages:int,page:int,offset:int} */
function pagination(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $page = min(max(1, $page), $pages);
    return ['total' => $total, 'pages' => $pages, 'page' => $page, 'offset' => ($page - 1) * $perPage];
}

function page_url(int $page, array $query = []): string
{
    $query['page'] = $page;
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    return url(ltrim((string) $path, '/')) . '?' . http_build_query($query);
}

function status_label(string $status): string
{
    return match ($status) {
        'published' => 'Published',
        'draft' => 'Draft',
        'scheduled' => 'Scheduled',
        'archived' => 'Archived',
        'pending' => 'Pending',
        'approved' => 'Approved',
        'spam' => 'Spam',
        'active' => 'Active',
        'new' => 'New',
        'read' => 'Read',
        default => ucfirst($status),
    };
}

function content_type_label(string $type): string
{
    return match ($type) {
        'video' => 'Video',
        'audio' => 'Podcast',
        'pdf' => 'E-Paper',
        'photo' => 'Photo Story',
        default => 'News',
    };
}

function duration_label(?int $seconds): string
{
    if (!$seconds || $seconds < 1) {
        return '';
    }
    $m = intdiv($seconds, 60);
    $s = $seconds % 60;
    if ($m >= 60) {
        return intdiv($m, 60) . ':' . str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) $s, 2, '0', STR_PAD_LEFT);
    }
    return $m . ':' . str_pad((string) $s, 2, '0', STR_PAD_LEFT);
}

function human_size(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    $units = ['KB', 'MB', 'GB', 'TB'];
    $i = -1;
    do {
        $bytes /= 1024;
        $i++;
    } while ($bytes >= 1024 && $i < count($units) - 1);
    return round($bytes, 1) . ' ' . $units[$i];
}

/** Small inline SVG icon set (no external icon dependency). */
function bp_icon(string $name, string $class = ''): string
{
    $icons = [
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'play' => '<path d="M8 5v14l11-7z" fill="currentColor" stroke="none"/>',
        'mic' => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'back' => '<path d="M19 12H5M11 18l-6-6 6-6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'eye' => '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/>',
        'file' => '<path d="M6 2h8l4 4v16H6z"/><path d="M14 2v5h5M9 13h6M9 17h6"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="m4 17 5-5 4 4 3-3 4 4"/>',
        'video' => '<rect x="2" y="5" width="14" height="14" rx="2"/><path d="m16 10 6-3v10l-6-3z"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5M4 16v4h16v-4"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M17 4.5a3.5 3.5 0 0 1 0 7M17.5 14.5A6.5 6.5 0 0 1 22 20"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06A1.7 1.7 0 0 0 15 19.4a1.7 1.7 0 0 0-1 .6 1.7 1.7 0 0 0-.4 1.1V21a2 2 0 1 1-4 0v-.09A1.7 1.7 0 0 0 8.5 19.4a1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-.6-1 1.7 1.7 0 0 0-1.1-.4H3a2 2 0 1 1 0-4h.09A1.7 1.7 0 0 0 4.6 8.5a1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.7 1.7 0 0 0 9 4.6a1.7 1.7 0 0 0 1-.6 1.7 1.7 0 0 0 .4-1.1V3a2 2 0 1 1 4 0v.09A1.7 1.7 0 0 0 15.5 4.6a1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.7 1.7 0 0 0 19.4 9c.13.37.36.7.66.96.3.26.68.4 1.07.4H21a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.51.64Z"/>',
        'message' => '<path d="M21 15a3 3 0 0 1-3 3H8l-5 4V6a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="m4 20 4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10z"/><path d="m14 7 3 3"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14M10 11v6M14 11v6"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
        'external' => '<path d="M14 3h7v7M10 14 21 3M21 14v7H3V3h7"/>',
        'copy' => '<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/>',
        'download' => '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'activity' => '<path d="M3 12h4l2-7 4 14 2-7h6"/>',
        'newspaper' => '<path d="M4 5h13v16H5a2 2 0 0 1-2-2V6a1 1 0 0 1 1-1Z"/><path d="M17 8h3a1 1 0 0 1 1 1v10a2 2 0 0 1-2 2h-2M7 9h7M7 13h7M7 17h4"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7 0l2-2a5 5 0 0 0-7-7l-1 1M14 11a5 5 0 0 0-7 0l-2 2a5 5 0 0 0 7 7l1-1"/>',
        'home' => '<path d="m3 11 9-8 9 8"/><path d="M5 10v10h14V10M9 20v-6h6v6"/>',
        'folder' => '<path d="M3 6a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'whatsapp' => '<path d="M20 11.5a8.5 8.5 0 0 1-12.6 7.4L3 21l2.2-4.2A8.5 8.5 0 1 1 20 11.5Z"/><path d="M8.5 8.8c.2-.5.4-.5.7-.5h.5c.2 0 .4 0 .6.4l.7 1.6c.1.2.1.4 0 .6l-.5.7c-.1.1-.2.3 0 .6a7 7 0 0 0 3.4 3c.2.1.4.1.6-.1l.7-.8c.2-.2.3-.2.5-.1l1.6.8c.2.1.4.3.4.5 0 .3 0 1.2-.6 1.7-.6.6-1.4.9-2.4.6-1-.2-2.3-.8-3.8-2.2a9.5 9.5 0 0 1-2.4-4c-.2-.8 0-1.7.4-2.2Z"/>',
        'facebook' => '<path d="M14 21v-7h3l.5-3H14V9c0-1 .3-1.7 1.8-1.7H18V4.6c-.3 0-1.4-.1-2.6-.1-2.6 0-4.4 1.6-4.4 4.5V11H8v3h3v7z" fill="currentColor" stroke="none"/>',
        'x' => '<path d="m4 4 16 16M20 4 4 20"/>',
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>',
        'youtube' => '<rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3z" fill="currentColor" stroke="none"/>',
        'telegram' => '<path d="m21 3-3 18-6-5-4 4v-6L3 11z"/><path d="m3 11 18-8M8 14l10-7"/>',
        'alert' => '<path d="M12 3 2 21h20z"/><path d="M12 9v5M12 17.5v.1"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.1"/>',
    ];
    $path = $icons[$name] ?? $icons['info'];
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}
