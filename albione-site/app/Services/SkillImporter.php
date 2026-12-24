<?php

namespace App\Services;

use App\Models\ArmorItem;
use App\Models\Branch;
use App\Models\Weapon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Fills the skills of weapons and armor from database/data/skills.json.
 *
 * Skills written by hand have no identifier; the import never touches them.
 */
class SkillImporter
{
    private array $skills;

    private array $items;

    public function import(): array
    {
        $data = json_decode((string) file_get_contents(database_path('data/skills.json')), true);

        if (! isset($data['items'], $data['skills'])) {
            throw new RuntimeException('database/data/skills.json is missing or damaged.');
        }

        ['items' => $this->items, 'skills' => $this->skills] = $data;

        return DB::transaction(function () {
            $summary = ['line_skills' => 0, 'weapon_skills' => 0, 'armor_skills' => 0];

            foreach (Weapon::with(['branch', 'weaponLine', 'weaponSkill'])->get()->groupBy('weapon_line_id') as $weapons) {
                $summary['line_skills'] += $this->importLine($weapons);
                $summary['weapon_skills'] += $weapons->filter(fn (Weapon $weapon) => $this->importOwnSkill($weapon))->count();
            }

            foreach (ArmorItem::all() as $item) {
                $summary['armor_skills'] += $this->importArmor($item);
            }

            return $summary;
        });
    }

    /**
     * Q, W and passive skills are shared by the weapons of a line.
     */
    private function importLine(Collection $weapons): int
    {
        $known = $weapons->filter(fn (Weapon $weapon) => isset($this->items[$weapon->gameIdentifier()]));
        $line = $weapons->first()->weaponLine;

        if ($known->isEmpty() || ! $line) {
            return 0;
        }

        $branch = $line->branch ?: Branch::create(['key' => $line->slug, 'name' => $line->name, 'description' => $line->description]);
        $owners = [];

        foreach ($known as $weapon) {
            foreach ($this->items[$weapon->gameIdentifier()] as [$slot, $identifier]) {
                if (in_array($slot, ['Q', 'W', 'P'], true) && isset($this->skills[$identifier])) {
                    $owners["{$slot}|{$identifier}"][] = $weapon->gameIdentifier();
                }
            }
        }

        foreach (array_keys($owners) as $sort => $key) {
            [$slot, $identifier] = explode('|', $key);
            $branch->skills()->updateOrCreate(['identifier' => $identifier], [
                ...$this->attributes($identifier),
                'slot' => $slot,
                'sort' => $sort,
                'is_placeholder' => false,
                'only_for' => count($owners[$key]) === $known->count() ? null : $owners[$key],
            ]);
        }

        $kept = array_map(fn ($key) => explode('|', $key)[1], array_keys($owners));
        $branch->skills()->whereNotNull('identifier')->whereNotIn('identifier', $kept)->delete();
        $branch->skills()->where('is_placeholder', true)->delete();

        return count($owners);
    }

    /**
     * The E skill belongs to one weapon.
     */
    private function importOwnSkill(Weapon $weapon): bool
    {
        $identifier = collect($this->items[$weapon->gameIdentifier()] ?? [])->first(fn ($row) => $row[0] === 'E')[1] ?? null;

        if (! isset($this->skills[$identifier ?? '']) || ($weapon->weaponSkill && ! $weapon->weaponSkill->identifier)) {
            return false;
        }

        $weapon->weaponSkill()->updateOrCreate([], $this->attributes($identifier));

        return true;
    }

    private function importArmor(ArmorItem $item): int
    {
        $rows = array_values(array_filter(
            $this->items[$item->gameIdentifier()] ?? [],
            fn ($row) => isset($this->skills[$row[1]]),
        ));

        foreach ($rows as [, $identifier]) {
            $item->armorSkills()->updateOrCreate(['identifier' => $identifier], [
                ...$this->attributes($identifier),
                'is_passive' => $this->skills[$identifier]['passive'],
            ]);
        }

        if ($rows) {
            $item->armorSkills()->whereNotNull('identifier')->whereNotIn('identifier', array_column($rows, 1))->delete();
        }

        return count($rows);
    }

    private function attributes(string $identifier): array
    {
        $skill = $this->skills[$identifier];

        return [
            'identifier' => $identifier,
            'name' => $skill['name_en'],
            'name_ru' => $skill['name_ru'],
            'description' => $skill['description_en'],
            'description_ru' => $skill['description_ru'],
            'icon' => 'https://render.albiononline.com/v1/spell/'.rawurlencode($skill['name_en']).'.png?size=217&locale=en',
            'cooldown' => $skill['cooldown'] ?? null,
            'energy' => $skill['energy'] ?? null,
            'cast_time' => $skill['cast_time'] ?? null,
            'range' => $skill['range'] ?? null,
        ];
    }
}
