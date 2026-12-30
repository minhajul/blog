<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SiteSection;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
final class SettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(2),
            'value' => true,
        ];
    }

    /**
     * Hide the given section from the public site.
     */
    public function hiddenSection(SiteSection $section): static
    {
        return $this->state(fn (): array => [
            'key' => $section->settingKey(),
            'value' => false,
        ]);
    }
}
