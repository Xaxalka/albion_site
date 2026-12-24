<?php

namespace App\Models\Concerns;

trait HasGameIdentifier
{
    /**
     * Name of the item in the game files, such as T4_2H_AXE. The icon address
     * holds it; the note left by the gear import is the fallback.
     */
    public function gameIdentifier(): ?string
    {
        foreach ([(string) $this->icon, (string) $this->author_notes] as $source) {
            if (preg_match('#(?:/item/|OpenAlbion identifier: )(T\d_[A-Z0-9_]+)#', $source, $match)) {
                return $match[1];
            }
        }

        return null;
    }
}
