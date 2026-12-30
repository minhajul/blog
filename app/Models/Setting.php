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
     * switched off, and also when settings can't be read: every public page, including the error
     * pages, needs this for its menu.
     *
     * @return array<string, bool>
     */
    public static function sectionVisibility(): array
    {
        $sections = collect(SiteSection::cases());

        $stored = rescue(
            fn () => self::query()
                ->whereIn('key', $sections->map->settingKey())
                ->pluck('value', 'key'),
            collect(),
        );

        return $sections
            ->mapWithKeys(fn (SiteSection $section): array => [
                $section->value => (bool) $stored->get($section->settingKey(), true),
            ])
            ->all();
    }

    public static function isSectionEnabled(SiteSection $section): bool
    {
        return self::sectionVisibility()[$section->value];
    }

    public static function setSectionEnabled(SiteSection $section, bool $isEnabled): void
    {
        self::query()->updateOrCreate(['key' => $section->settingKey()], ['value' => $isEnabled]);
    }
}
