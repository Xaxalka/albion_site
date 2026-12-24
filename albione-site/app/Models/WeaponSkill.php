<?php

namespace App\Models;

use App\Models\Concerns\HasGameText;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeaponSkill extends Model
{
    use HasFactory, HasGameText;

    protected $fillable = [
        'identifier',
        'name_ru',
        'description_ru',
        'cooldown',
        'energy',
        'cast_time',
        'range',
        'icon',
        'weapon_id',
        'name',
        'description',
        'author_notes',
    ];

    public function weapon()
    {
        return $this->belongsTo(Weapon::class);
    }

    public function media()
    {
        return $this->morphMany(SkillMedia::class, 'skillable');
    }
}
