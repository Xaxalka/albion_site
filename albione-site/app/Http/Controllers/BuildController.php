<?php

namespace App\Http\Controllers;

use App\Models\ArmorItem;
use App\Models\Build;
use App\Models\Weapon;
use App\Services\BuildSkills;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BuildController extends Controller
{
    private const RELATIONS = ['user', 'weapon', 'head', 'chest', 'feet'];

    public function index(Request $request): View
    {
        $mode = in_array($request->query('mode'), Build::MODES, true) ? $request->query('mode') : null;
        $party = in_array($request->query('party'), Build::PARTIES, true) ? $request->query('party') : null;
        $mine = $request->boolean('mine');

        $builds = Build::with([...self::RELATIONS, ...BuildSkills::RELATIONS])
            ->when($mode, fn ($query) => $query->where('mode', $mode))
            ->when($party, fn ($query) => $query->where('party', $party))
            ->when($mine, fn ($query) => $query->where('user_id', $request->user()->id))
            ->latest()
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('builds.index', compact('builds', 'mode', 'party', 'mine'));
    }

    public function show(Build $build): View
    {
        $build->load([
            'user', 'weapon.branch.skills.media', 'weapon.weaponSkill.media',
            'head.armorSkills.media', 'chest.armorSkills.media', 'feet.armorSkills.media',
        ]);

        return view('builds.show', ['build' => $build, 'chosen' => BuildSkills::chosen($build)]);
    }

    /**
     * Skills to choose from once another item is picked in the form.
     */
    public function skills(string $slot, int $id): JsonResponse
    {
        $item = $slot === 'weapon'
            ? Weapon::with(['branch.skills', 'weaponSkill'])->findOrFail($id)
            : ArmorItem::with('armorSkills')->where('slot', $slot)->findOrFail($id);

        return response()->json(BuildSkills::payload($slot, $item));
    }

    public function create(Request $request): View
    {
        // A link may bring a ready set; the form only selects options that exist
        return $this->form(new Build(array_map('intval', array_filter(
            $request->only(['weapon_id', 'head_id', 'chest_id', 'feet_id']),
            'is_numeric',
        ))));
    }

    public function store(Request $request): RedirectResponse
    {
        $build = new Build($this->validated($request));
        $build->skills = BuildSkills::clean($build, (array) $request->input('skills'));
        $build->user()->associate($request->user())->save();

        return redirect()->route('builds.show', $build)->with('status', __('ui.builds.created'));
    }

    public function edit(Request $request, Build $build): View
    {
        abort_unless($build->isEditableBy($request->user()), 403);

        return $this->form($build);
    }

    public function update(Request $request, Build $build): RedirectResponse
    {
        abort_unless($build->isEditableBy($request->user()), 403);

        $build->fill($this->validated($request))->unsetRelations();
        $build->skills = BuildSkills::clean($build, (array) $request->input('skills'));
        $build->save();

        return redirect()->route('builds.show', $build)->with('status', __('ui.builds.updated'));
    }

    public function destroy(Request $request, Build $build): RedirectResponse
    {
        abort_unless($build->isEditableBy($request->user()), 403);

        $build->delete();

        return redirect()->route('builds.index')->with('status', __('ui.builds.deleted'));
    }

    private function form(Build $build): View
    {
        // After a validation error the form shows what was picked, not what is stored
        $picked = (clone $build)->unsetRelations();

        foreach (['weapon_id', 'head_id', 'chest_id', 'feet_id'] as $field) {
            $picked->{$field} = is_numeric(old($field, $build->{$field})) ? (int) old($field, $build->{$field}) : null;
        }

        return view('builds.form', [
            'build' => $build,
            'groups' => collect(BuildSkills::GROUPS)->map(fn ($groups, $slot) => BuildSkills::payload($slot, $picked->{$slot}))->all(),
            'weapons' => Weapon::orderBy('name')->get(),
            'armor' => ArmorItem::orderBy('name')->get()->groupBy('slot'),
        ]);
    }

    private function validated(Request $request): array
    {
        $armor = fn (string $slot) => ['nullable', 'integer', Rule::exists('armor_items', 'id')->where('slot', $slot)];

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:3000'],
            'mode' => ['required', Rule::in(Build::MODES)],
            'party' => ['required', Rule::in(Build::PARTIES)],
            'weapon_id' => ['required', 'integer', 'exists:weapons,id'],
            'head_id' => $armor('head'),
            'chest_id' => $armor('chest'),
            'feet_id' => $armor('feet'),
        ], [], __('ui.builds.fields'));
    }
}
