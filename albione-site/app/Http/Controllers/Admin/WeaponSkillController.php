<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SkillMedia;
use App\Models\Weapon;
use App\Models\WeaponSkill;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class WeaponSkillController extends Controller
{
    public function edit(int $weaponId)
    {
        $weapon = Weapon::with('weaponSkill.media')->findOrFail($weaponId);
        $skill = $weapon->weaponSkill ?: new WeaponSkill(['weapon_id' => $weapon->id]);

        return view('admin.weapon-skills.edit', compact('weapon', 'skill'));
    }

    public function update(Request $request, int $weaponId)
    {
        $weapon = Weapon::with('weaponSkill.media')->findOrFail($weaponId);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'name_ru' => ['nullable', 'string', 'max:255'],
            'description_ru' => ['nullable', 'string'],
            'author_notes' => ['nullable', 'string'],
            'media_upload' => ['nullable', 'file', 'mimes:png,jpg,jpeg,gif', 'max:5120'],
            'media_url' => ['nullable', 'url:http,https', 'max:2048', function ($attribute, $value, $fail) {
                if (! SkillMedia::parseLink($value)) {
                    $fail('Подходят ссылки на YouTube, Giphy или картинку (png, jpg, webp, gif).');
                }
            }],
        ]);

        $skill = $weapon->weaponSkill
            ? tap($weapon->weaponSkill)->update($validated)
            : $weapon->weaponSkill()->create($validated);

        $this->storeMediaIfPresent($skill, $request);

        return redirect()->route('admin.weapons.edit', $weapon->id)->with('status', 'Навык E сохранён.');
    }

    /**
     * Persist uploaded file or external URL to the skill_media table.
     */
    protected function storeMediaIfPresent(WeaponSkill $skill, Request $request): void
    {
        /** @var UploadedFile|null $file */
        $file = $request->file('media_upload');

        if ($file) {
            $path = $file->store('skill-media', 'public');

            $skill->media()->create([
                'path' => $path,
                'disk' => 'public',
                'original_name' => $file->getClientOriginalName(),
                'type' => $file->extension() === 'gif' ? 'gif' : 'image',
                'is_private' => false,
            ]);
        }

        $url = $request->input('media_url');

        if ($url) {
            $skill->media()->create([
                ...SkillMedia::parseLink($url),
                'disk' => 'url',
                'original_name' => $url,
                'is_private' => false,
            ]);
        }
    }
}
