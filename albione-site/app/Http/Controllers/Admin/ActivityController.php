<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index()
    {
        return view('admin.activities.index', ['activities' => Activity::orderBy('sort')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.activities.form', ['activity' => new Activity]);
    }

    public function store(Request $request)
    {
        Activity::create($this->validated($request));

        return redirect()->route('admin.activities.index')->with('status', 'Активность добавлена.');
    }

    public function edit(int $id)
    {
        return view('admin.activities.form', ['activity' => Activity::findOrFail($id)]);
    }

    public function update(Request $request, int $id)
    {
        Activity::findOrFail($id)->update($this->validated($request));

        return redirect()->route('admin.activities.index')->with('status', 'Активность сохранена.');
    }

    public function destroy(int $id)
    {
        Activity::findOrFail($id)->delete();

        return redirect()->route('admin.activities.index')->with('status', 'Активность удалена.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_ru' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'description_ru' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'url:http,https', 'max:2048'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        $data['sort'] ??= 0;

        return $data;
    }
}
