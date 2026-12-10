<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Setting;

final class AdminSettingController extends BaseController
{
    private const KEYS = [
        'site_name', 'tagline', 'description', 'footer_text', 'contact_email', 'contact_phone',
        'address', 'facebook', 'twitter', 'instagram', 'youtube', 'telegram', 'whatsapp',
        'comments_enabled', 'newsletter_enabled', 'breaking_enabled', 'ads_enabled',
        'ad_header', 'homepage_note', 'timezone_label',
    ];

    public function index(): void
    {
        Auth::requirePermission('settings');
        $this->adminView('admin/settings/index', [
            'pageTitle' => 'Settings',
            'settings' => Setting::all(),
        ]);
    }

    public function save(): void
    {
        Auth::requirePermission('settings');
        Csrf::require();
        $errors = [];
        if (mb_strlen(input('site_name')) < 2) {
            $errors[] = 'Site name is required.';
        }
        if (!filter_var(input('contact_email'), FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid contact email.';
        }
        foreach (['facebook', 'twitter', 'instagram', 'youtube', 'telegram', 'whatsapp'] as $social) {
            $value = input($social);
            if ($value !== '' && !preg_match('#^https?://#i', $value)) {
                $errors[] = ucfirst($social) . ' should be a full https:// link.';
            }
        }
        if ($errors) {
            flash('error', implode(' ', $errors));
            redirect('/admin/settings');
        }

        foreach (self::KEYS as $key) {
            if (in_array($key, ['comments_enabled', 'newsletter_enabled', 'breaking_enabled', 'ads_enabled'], true)) {
                Setting::set($key, isset($_POST[$key]) ? '1' : '0');
            } else {
                Setting::set($key, mb_substr(input($key), 0, $key === 'footer_text' || $key === 'description' ? 1000 : 500));
            }
        }
        Audit::log('settings.update', 'settings');
        flash('success', 'Settings saved.');
        redirect('/admin/settings');
    }
}
