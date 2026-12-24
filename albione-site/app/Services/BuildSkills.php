<?php

namespace App\Services;

use App\Models\ArmorItem;
use App\Models\Build;
use App\Models\Weapon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Skills a player can pick for the items of a build.
 */
class BuildSkills
{
    // Groups of every piece and the key that casts the skill in the game
    public const GROUPS = [
        'weapon' => ['q' => 'Q', 'w' => 'W', 'e' => 'E', 'p' => null],
        'chest' => ['a' => 'R', 'p' => null],
        'head' => ['a' => 'D', 'p' => null],
        'feet' => ['a' => 'F', 'p' => null],
    ];

    /**
     * Relations the methods below read.
     */
    public const RELATIONS = [
        'weapon.branch.skills', 'weapon.weaponSkill', 'head.armorSkills', 'chest.armorSkills', 'feet.armorSkills',
    ];

    /**
     * @return array<string, Collection> group => skills
     */
    public static function options(string $slot, Weapon|ArmorItem|null $item): array
    {
        if (! $item) {
            return [];
        }

        if ($item instanceof ArmorItem) {
            [$passive, $active] = $item->armorSkills->sortBy('id')->partition('is_passive');

            return ['a' => $active->values(), 'p' => $passive->values()];
        }

        $shared = ($item->branch?->skills ?? collect())
            ->reject->is_placeholder
            ->filter(fn ($skill) => ! $skill->only_for || in_array($item->gameIdentifier(), $skill->only_for, true))
            ->sortBy('sort')
            ->groupBy('slot');

        return [
            'q' => $shared->get('Q', collect())->values(),
            'w' => $shared->get('W', collect())->values(),
            'e' => $item->weaponSkill ? collect([$item->weaponSkill]) : $shared->get('E', collect())->values(),
            'p' => $shared->get('P', collect())->values(),
        ];
    }

    /**
     * Stable name of a skill: a repeated import keeps it.
     */
    public static function key(Model $skill): string
    {
        return $skill->identifier ?: 'id:'.$skill->id;
    }

    /**
     * Skills picked in a build: slot => group => skill. A weapon has one E, so it needs no choice.
     */
    public static function chosen(Build $build): array
    {
        $chosen = [];

        foreach (array_keys(self::GROUPS) as $slot) {
            foreach (self::options($slot, $build->{$slot}) as $group => $skills) {
                $picked = $build->skills["{$slot}_{$group}"] ?? null;
                $skill = $skills->first(fn ($skill) => self::key($skill) === $picked)
                    ?? ($group === 'e' && $skills->count() === 1 ? $skills->first() : null);

                if ($skill) {
                    $chosen[$slot][$group] = $skill;
                }
            }
        }

        return $chosen;
    }

    /**
     * Keep only the picks that belong to the items of the build.
     */
    public static function clean(Build $build, array $picks): ?array
    {
        $kept = [];

        foreach (array_keys(self::GROUPS) as $slot) {
            foreach (self::options($slot, $build->{$slot}) as $group => $skills) {
                $pick = $picks["{$slot}_{$group}"] ?? null;

                if (is_string($pick) && $skills->contains(fn ($skill) => self::key($skill) === $pick)) {
                    $kept["{$slot}_{$group}"] = $pick;
                }
            }
        }

        return $kept ?: null;
    }

    /**
     * Choices for the form, ready for JSON.
     */
    public static function payload(string $slot, Weapon|ArmorItem|null $item): array
    {
        return collect(self::options($slot, $item))
            ->filter->isNotEmpty()
            ->map(fn (Collection $skills, string $group) => [
                'name' => "{$slot}_{$group}",
                'key' => self::GROUPS[$slot][$group],
                'title' => __('ui.builds.skill_groups.'.$group),
                'fixed' => $group === 'e' && $skills->count() === 1,
                'skills' => $skills->map(fn ($skill) => [
                    'value' => self::key($skill),
                    'name' => $skill->display_name,
                    'icon' => $skill->icon,
                    'text' => $skill->display_description,
                    'stats' => collect($skill->castingStats())->map(fn ($value, $stat) => __('ui.skills.'.$stat).' '.$value)->implode(', '),
                ])->all(),
            ])
            ->values()
            ->all();
    }
}
