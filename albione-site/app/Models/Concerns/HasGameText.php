<?php

namespace App\Models\Concerns;

/**
 * Localised texts and casting numbers shared by all kinds of skills.
 */
trait HasGameText
{
    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'ru' && filled($this->name_ru) ? $this->name_ru : (string) $this->name;
    }

    public function getDisplayDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'ru' && filled($this->description_ru) ? $this->description_ru : $this->description;
    }

    /**
     * Cooldown, energy, casting time and range that are worth showing.
     *
     * @return array<string, string> translation key => formatted value
     */
    public function castingStats(): array
    {
        $stats = [];

        foreach (['cooldown' => 's', 'energy' => null, 'cast_time' => 's', 'range' => 'm'] as $field => $unit) {
            $value = (float) $this->{$field};

            // Some skills cost a share of all energy, stored as 0.06 for 6%
            if ($field === 'energy' && $value > 0 && $value < 1) {
                $stats[$field] = round($value * 100, 1).'%';

                continue;
            }

            if ($value > 0) {
                $number = rtrim(rtrim(number_format($value, 2, app()->getLocale() === 'ru' ? ',' : '.', ''), '0'), ',.');
                $stats[$field] = $unit ? $number.' '.__('ui.units.'.$unit) : $number;
            }
        }

        return $stats;
    }
}
