<?php

namespace App\Support;

/**
 * Address of the GIF the Albion Online Wiki may have for a skill.
 *
 * MediaWiki stores a file under the first digits of the md5 of its name, so the
 * address follows from the English name. Whether the file exists is only known
 * once the browser loads it; the page keeps the diagram until then.
 */
class WikiPreview
{
    // Names under which the wiki keeps a skill when they differ from the game
    private const OTHER_NAMES = [
        'Chain Missile' => 'Chain Missle',
        'Devastating Combo' => 'Devistating Combo',
        'Earth Shatter' => 'Take Cover!',
        'Hush' => 'Hush (Active)',
        'Rending Spin' => 'Rending Swing',
    ];

    /**
     * Addresses to try, the most likely one first.
     *
     * @return string[]
     */
    public static function candidates(?string $name): array
    {
        if (blank($name)) {
            return [];
        }

        return collect([$name, self::OTHER_NAMES[$name] ?? null, str_replace([' Of ', ' The '], [' of ', ' the '], $name), str_replace(' of ', ' Of ', $name)])
            ->filter()
            ->unique()
            ->map(fn (string $candidate) => self::url($candidate))
            ->values()
            ->all();
    }

    /**
     * Page of the skill on the wiki.
     */
    public static function page(string $name): string
    {
        return 'https://wiki.albiononline.com/wiki/'.rawurlencode(str_replace(' ', '_', $name));
    }

    public static function url(?string $name): ?string
    {
        if (blank($name)) {
            return null;
        }

        $file = str_replace(' ', '_', ucfirst(trim($name))).'.gif';
        $hash = md5($file);

        return sprintf('https://wiki.albiononline.com/data/images/%s/%s/%s', $hash[0], substr($hash, 0, 2), rawurlencode($file));
    }
}
