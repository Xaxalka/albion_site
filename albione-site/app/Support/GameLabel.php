<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Readable names for the raw values that come with the imported mobs.
 */
class GameLabel
{
    private const LABELS = [
        'MORGANA' => ['en' => 'Morgana', 'ru' => 'Моргана'],
        'HERETIC' => ['en' => 'Heretic', 'ru' => 'Еретики'],
        'UNDEAD' => ['en' => 'Undead', 'ru' => 'Нежить'],
        'KEEPER' => ['en' => 'Keeper', 'ru' => 'Хранители'],
        'DEMON' => ['en' => 'Demon', 'ru' => 'Демоны'],
        'AVALONIAN' => ['en' => 'Avalonian', 'ru' => 'Авалонцы'],
        'hostile' => ['en' => 'Hostile', 'ru' => 'Агрессивный'],
        'neutral' => ['en' => 'Neutral', 'ru' => 'Нейтральный'],
        'melee' => ['en' => 'Melee', 'ru' => 'Ближний бой'],
        'magic' => ['en' => 'Magic', 'ru' => 'Магия'],
        'ranged' => ['en' => 'Ranged', 'ru' => 'Дальний бой'],
        'normal' => ['en' => 'Normal', 'ru' => 'Обычный'],
        'standard' => ['en' => 'Standard', 'ru' => 'Стандартный'],
        'veteran' => ['en' => 'Veteran', 'ru' => 'Ветеран'],
        'elite' => ['en' => 'Elite', 'ru' => 'Элитный'],
        'boss' => ['en' => 'Boss', 'ru' => 'Босс'],
        'miniboss' => ['en' => 'Miniboss', 'ru' => 'Мини-босс'],
        'none' => ['en' => 'None', 'ru' => 'Нет'],
        'CRITTER' => ['en' => 'Creatures', 'ru' => 'Существа'],
        'hidemob' => ['en' => 'Hide animals', 'ru' => 'Звери со шкурой'],
    ];

    public static function of(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $label = self::LABELS[$value] ?? null;

        return $label ? ($label[app()->getLocale()] ?? $label['en']) : Str::headline(strtolower($value));
    }
}
