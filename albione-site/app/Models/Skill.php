<?php

namespace App\Models;

use App\Models\Concerns\HasGameText;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Skill extends Model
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
        'only_for',
        'branch_id',
        'slot',
        'name',
        'description',
        'icon',
        'sort',
        'is_placeholder',
    ];

    protected $casts = [
        'is_placeholder' => 'boolean',
        'only_for' => 'array',
    ];

    public function media()
    {
        return $this->morphMany(SkillMedia::class, 'skillable');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
