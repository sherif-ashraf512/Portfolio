<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The owner-editable public facts: contact email, WhatsApp number, social links.
 * Stored as one row ("site"), so reads cost a single query.
 */
class SiteSettings
{
    private const KEY = 'site';

    private const DEFAULTS = [
        'email' => null,
        'whatsapp' => null,
        'socials' => [],
    ];

    /** @return array{email: ?string, whatsapp: ?string, socials: array<int, array{platform: string, url: string}>} */
    public function all(): array
    {
        $stored = Setting::query()->find(self::KEY)?->value ?? [];

        return array_replace(self::DEFAULTS, $stored);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function update(array $data): array
    {
        $merged = array_replace($this->all(), array_intersect_key($data, self::DEFAULTS));

        Setting::query()->updateOrCreate(['key' => self::KEY], ['value' => $merged]);

        return $merged;
    }
}
