<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The parts of the site that can be switched on or off from the dashboard settings.
 */
enum SiteSection: string
{
    case EXPERIENCES = 'experiences';
    case PROJECTS = 'projects';
    case SKILLS = 'skills';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::EXPERIENCES => 'Experiences',
            self::PROJECTS => 'Projects',
            self::SKILLS => 'Skills & expertise',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::EXPERIENCES => 'The Experience page and its menu link.',
            self::PROJECTS => 'The Projects page and its menu link.',
            self::SKILLS => 'The skills section on the About page.',
        };
    }

    /**
     * The public page this section controls, or null when it is only part of another page.
     */
    public function routeName(): ?string
    {
        return match ($this) {
            self::EXPERIENCES => 'experiences',
            self::PROJECTS => 'projects',
            self::SKILLS => null,
        };
    }

    /**
     * The key this section's visibility is stored under in the settings table.
     */
    public function settingKey(): string
    {
        return "sections.{$this->value}";
    }
}
