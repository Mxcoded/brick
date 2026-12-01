<?php

use App\Support\SiteSettings;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

if (! function_exists('site_settings')) {
    /**
     * @return array<string, string|null>
     */
    function site_settings(): array
    {
        return app(SiteSettings::class)->all();
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SiteSettings::class)->get($key, $default);
    }
}

if (! function_exists('setting_enabled')) {
    function setting_enabled(string $key): bool
    {
        return filter_var(setting($key, false), FILTER_VALIDATE_BOOLEAN);
    }
}

if (! function_exists('site_title')) {
    function site_title(?string $pageTitle = null): string
    {
        $hotel = (string) setting('hotel_name', 'Your Hotel');
        $city = (string) setting('city', '');
        $title = trim((string) ($pageTitle ?? '')) ?: 'Home';
        $template = (string) setting('title_template', '{title} | {hotel_name}');

        $resolved = str_replace(
            ['{title}', '{hotel_name}', '{city}'],
            [$title, $hotel, $city],
            $template
        );

        return trim(preg_replace('/\s*\|\s*$/', '', $resolved) ?: $title) ?: "{$title} | {$hotel}";
    }
}

if (! function_exists('setting_image_url')) {
    /**
     * Resolve a settings image path to an absolute URL.
     *
     * Stored uploads use the public disk; legacy public assets keep working.
     */
    function setting_image_url(mixed $value, string $fallback = 'images/site-share.png'): string
    {
        $path = is_string($value) ? trim($value) : '';

        if ($path === '') {
            return asset($fallback);
        }

        if (Str::startsWith($path, ['http://', 'https://', '//'])) {
            return $path;
        }

        if (Str::startsWith($path, ['images/', 'favicon.ico', 'site.webmanifest'])) {
            return asset($path);
        }

        return Storage::url($path);
    }
}

if (! function_exists('flush_site_settings')) {
    function flush_site_settings(): void
    {
        app(SiteSettings::class)->flush();
    }
}
