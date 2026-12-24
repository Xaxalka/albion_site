<?php

namespace App\Services;

use App\Models\Skill;
use App\Models\Weapon;

class WeaponSkillService
{
    public function getBranchSkillsForWeapon(int $weaponId): array
    {
        $weapon = Weapon::with('branch.skills.media')->findOrFail($weaponId);
        $skills = ($weapon->branch?->skills ?? collect())
            ->filter(fn ($skill) => ! $skill->only_for || in_array($weapon->gameIdentifier(), $skill->only_for, true));

        return [
            'qSkills' => $this->sortedSkills($skills, 'Q'),
            'wSkills' => $this->sortedSkills($skills, 'W'),
            'passives' => $this->sortedSkills($skills, 'P'),
            'eSkills' => $this->sortedSkills($skills, 'E'),
        ];
    }

    protected function sortedSkills($skills, string $slot)
    {
        return $skills
            ->where('slot', $slot)
            ->sortBy('sort')
            ->values();
    }
}
