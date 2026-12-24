<?php

namespace App\Http\Controllers;

use App\Models\ArmorItem;
use App\Models\Build;
use App\Models\Weapon;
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

        $builds = Build::with(self::RELATIONS)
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
        return view('builds.show', ['build' => $build->load(self::RELATIONS)]);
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

        $build->update($this->validated($request));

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
        return view('builds.form', [
            'build' => $build,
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
