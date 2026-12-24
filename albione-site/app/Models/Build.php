<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Build extends Model
{
    public const MODES = ['pvp', 'pve', 'zvz', 'gathering'];

    public const PARTIES = ['solo', 'group'];

    protected $fillable = ['name', 'description', 'mode', 'party', 'weapon_id', 'head_id', 'chest_id', 'feet_id', 'skills'];

    protected $casts = ['skills' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function weapon(): BelongsTo
    {
        return $this->belongsTo(Weapon::class);
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(ArmorItem::class, 'head_id');
    }

    public function chest(): BelongsTo
    {
        return $this->belongsTo(ArmorItem::class, 'chest_id');
    }

    public function feet(): BelongsTo
    {
        return $this->belongsTo(ArmorItem::class, 'feet_id');
    }

    /**
     * The author and administrators may change a build.
     */
    public function isEditableBy(?User $user): bool
    {
        return $user !== null && ($user->is($this->user) || $user->isAdmin());
    }

    /**
     * Pieces in display order: slot => [item, url].
     */
    public function pieces(): array
    {
        return [
            'weapon' => [$this->weapon, $this->weapon ? route('weapons.show', $this->weapon->slug) : null],
            'head' => [$this->head, $this->head ? route('armor.show', $this->head->slug) : null],
            'chest' => [$this->chest, $this->chest ? route('armor.show', $this->chest->slug) : null],
            'feet' => [$this->feet, $this->feet ? route('armor.show', $this->feet->slug) : null],
        ];
    }
}
