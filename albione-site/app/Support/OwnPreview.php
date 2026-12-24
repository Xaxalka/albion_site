<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Recordings of skills put into public/gifs. A file is named after the skill,
 * in English or Russian, with spaces or underscores: "Force Field.gif".
 */
class OwnPreview
{
    private const VIDEO = ['mp4', 'webm'];

    private const IMAGE = ['gif', 'webp'];

    /**
     * @return array{url: string, video: bool}|null
     */
    public static function find(Model $skill, ?string $folder = null): ?array
    {
        $files = self::files($folder ?? public_path('gifs'));

        foreach ([$skill->name_ru, $skill->name] as $name) {
            if (filled($name) && $file = $files[self::normalise($name)] ?? null) {
                return [
                    'url' => asset('gifs/'.rawurlencode($file)),
                    'video' => in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::VIDEO, true),
                ];
            }
        }

        return null;
    }

    /**
     * @return array<string, string> normalised skill name => file name
     */
    private static function files(string $folder): array
    {
        return once(function () use ($folder) {
            $files = [];

            foreach (is_dir($folder) ? scandir($folder) : [] as $file) {
                if (in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), [...self::IMAGE, ...self::VIDEO], true)) {
                    $files[self::normalise(preg_replace('/\.[^.]+$/', '', $file))] = $file;
                }
            }

            return $files;
        });
    }

    /**
     * Windows does not allow ":" or "?" in names, and people skip case and "ё".
     */
    private static function normalise(string $name): string
    {
        return preg_replace('/[^\p{L}\p{N}]+/u', '', str_replace('ё', 'е', mb_strtolower($name)));
    }
}
