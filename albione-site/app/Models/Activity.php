<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $fillable = ['name', 'name_ru', 'description', 'description_ru', 'image', 'sort'];

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'ru' && filled($this->name_ru) ? $this->name_ru : $this->name;
    }

    public function getDisplayDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'ru' && filled($this->description_ru) ? $this->description_ru : $this->description;
    }
}
