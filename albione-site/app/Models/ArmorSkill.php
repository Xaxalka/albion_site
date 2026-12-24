<?php

namespace App\Models;

use App\Models\Concerns\HasGameText;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArmorSkill extends Model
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
        'is_passive',
        'armor_item_id',
        'name',
        'description',
        'author_notes',
    ];

    protected $casts = [
        'is_passive' => 'boolean',
    ];

    public function armorItem()
    {
        return $this->belongsTo(ArmorItem::class);
    }

    public function media()
    {
        return $this->morphMany(SkillMedia::class, 'skillable');
    }
}
