<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Modules\Website\Models\Settings;

class SiteSettings
{
    private const CACHE_KEY = 'site-settings:v1';

    /**
     * Resolve the domain whose overrides apply to the current request.
     */
    public function domain(): string
    {
        $host = app()->bound('request') ? (string) request()->getHost() : '';

        if ($host === '') {
            $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        }

        return strtolower($host !== '' ? $host : 'localhost');
    }

    /**
     * All settings for the current domain, with domain rows overriding globals.
     *
     * @return array<string, string|null>
     */
    public function all(): array
    {
        try {
            $rows = Cache::remember(self::CACHE_KEY, now()->addMinutes(5), function () {
                return Settings::query()
                    ->select(['key', 'domain', 'value'])
                    ->get()
                    ->toArray();
            });
        } catch (\Throwable) {
            // Error pages and fresh installs must still render when the
            // settings table, database, or cache store is unavailable.
            return [];
        }

        $global = [];
        $domain = [];

        foreach ($rows as $row) {
            if ($row['domain'] === null) {
                $global[$row['key']] = $row['value'];
            } elseif (strtolower((string) $row['domain']) === $this->domain()) {
                $domain[$row['key']] = $row['value'];
            }
        }

        return array_merge($global, $domain);
    }

    /**
     * Read a single setting for the current domain.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->all(), $key, $default);
    }

    /**
     * Forget cached settings after an admin update.
     */
    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);

        // Staff appearance settings are cached separately.
        Cache::forget('app.theme');
        Cache::forget('app.logo');
    }
}
