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
