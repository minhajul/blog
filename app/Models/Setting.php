<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SiteSection;
use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
    ];

    protected $casts = [
        'value' => 'json',
    ];

    /**
     * Whether each site section is shown, keyed by section. Sections are shown until they are
     * switched off.
     *
     * @return array<string, bool>
     */
    public static function sectionVisibility(): array
    {
        $sections = collect(SiteSection::cases());

        $stored = self::query()
            ->whereIn('key', $sections->map->settingKey())
            ->pluck('value', 'key');

        return $sections
            ->mapWithKeys(fn (SiteSection $section): array => [
                $section->value => (bool) $stored->get($section->settingKey(), true),
            ])
            ->all();
    }

    /**
     * The section visibility for public pages and page menus. Every section is shown when settings
     * can't be read, because every page, including the error pages, needs this for its menu.
     *
     * @return array<string, bool>
     */
    public static function publicSectionVisibility(): array
    {
        return rescue(
            fn (): array => self::sectionVisibility(),
            fn (): array => array_fill_keys(SiteSection::values(), true),
        );
    }

    public static function isSectionEnabled(SiteSection $section): bool
    {
        return self::publicSectionVisibility()[$section->value];
    }

    /**
     * The names of the public routes that belong to hidden sections.
     *
     * @return list<string>
     */
    public static function hiddenRoutes(): array
    {
        $visibility = self::publicSectionVisibility();

        return collect(SiteSection::cases())
            ->reject(fn (SiteSection $section): bool => $visibility[$section->value])
            ->map(fn (SiteSection $section): ?string => $section->routeName())
            ->filter()
            ->values()
            ->all();
    }

    public static function setSectionEnabled(SiteSection $section, bool $isEnabled): void
    {
        self::query()->updateOrCreate(['key' => $section->settingKey()], ['value' => $isEnabled]);
    }
}
