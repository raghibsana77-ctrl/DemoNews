<?php

declare(strict_types=1);

namespace App\Core;

final class Setting
{
    /** @var array<string,string>|null */
    private static ?array $cache = null;

    /** @return array<string,string> */
    public static function defaults(): array
    {
        return [
            'site_name' => 'BharatPulse',
            'tagline' => 'India. In focus.',
            'description' => 'Independent, clear-eyed reporting from every corner of India.',
            'footer_text' => 'BharatPulse brings you trustworthy news, sharp analysis and stories that matter from across India.',
            'contact_email' => 'newsroom@example.com',
            'contact_phone' => '+91 98765 43210',
            'address' => 'New Delhi, India',
            'facebook' => '',
            'twitter' => '',
            'instagram' => '',
            'youtube' => '',
            'telegram' => '',
            'whatsapp' => '',
            'comments_enabled' => '1',
            'newsletter_enabled' => '1',
            'breaking_enabled' => '1',
            'ads_enabled' => '0',
            'ad_header' => '',
            'homepage_note' => '',
            'analytics_domain' => '',
            'timezone_label' => 'IST',
        ];
    }

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        try {
            $rows = Database::pdo()->query('SELECT `key`, `value` FROM settings')->fetchAll();
            $values = self::defaults();
            foreach ($rows as $row) {
                $values[$row['key']] = (string) $row['value'];
            }
            return self::$cache = $values;
        } catch (\Throwable) {
            return self::$cache = self::defaults();
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();
        return $all[$key] ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('UPDATE settings SET `value` = ? WHERE `key` = ?');
        $stmt->execute([$value, $key]);
        if ($stmt->rowCount() === 0) {
            $exists = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE `key` = ?');
            $exists->execute([$key]);
            if ((int) $exists->fetchColumn() === 0) {
                $insert = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?)');
                $insert->execute([$key, $value]);
            }
        }
        self::$cache = null;
    }

    public static function seedDefaults(): void
    {
        $pdo = Database::pdo();
        $exists = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE `key` = ?');
        $insert = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?)');
        foreach (self::defaults() as $key => $value) {
            $exists->execute([$key]);
            if ((int) $exists->fetchColumn() === 0) {
                $insert->execute([$key, $value]);
            }
        }
        self::$cache = null;
    }
}
