<?php

namespace App\Support;

/**
 * Data of the animated skill diagrams, built by tools/build_skills.py.
 */
class SkillScenes
{
    private static ?array $scenes = null;

    public static function find(?string $identifier): ?array
    {
        if (! $identifier) {
            return null;
        }

        self::$scenes ??= is_file($path = database_path('data/skill-scenes.json'))
            ? (json_decode((string) file_get_contents($path), true) ?: [])
            : [];

        return self::$scenes[$identifier] ?? null;
    }

    /**
     * What the skill does, in words, for the line under the diagram.
     *
     * @return string[]
     */
    public static function effects(array $scene): array
    {
        $timed = ['stun', 'root', 'silence', 'slow', 'fear', 'haste', 'shield', 'invisible', 'immune'];

        return collect($scene['fx'])->map(function ($value, $effect) use ($timed) {
            $label = __('ui.scene.effects.'.$effect);

            if (! in_array($effect, $timed, true) || $value < 0.1) {
                return $label;
            }

            $seconds = number_format($value, 1, app()->getLocale() === 'ru' ? ',' : '.', '');

            return $label.' '.preg_replace('/[.,]0$/', '', $seconds).' '.__('ui.units.s');
        })->values()->all();
    }
}
