<?php

use App\Models\ArmorItem;
use App\Models\Build;
use App\Models\User;
use App\Models\Weapon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->author = User::factory()->create();
    $this->payload = [
        'name' => 'Solo Claymore',
        'description' => 'Jump in first',
        'mode' => 'pvp',
        'party' => 'solo',
        'weapon_id' => Weapon::where('slug', 'claymore')->value('id'),
        'head_id' => ArmorItem::where('slot', 'head')->value('id'),
    ];
});

test('a user creates, edits and deletes a build', function () {
    $this->actingAs($this->author)->post('/builds', $this->payload)->assertSessionHasNoErrors();
    $build = Build::firstOrFail();
    expect($build->user_id)->toBe($this->author->id);

    $this->get("/builds/{$build->id}")->assertOk()->assertSee('Solo Claymore')->assertSee('Jump in first');
    $this->get('/builds?mode=pvp&party=solo&mine=1')->assertOk()->assertSee('Solo Claymore');
    $this->get('/builds?mode=pve')->assertOk()->assertDontSee('Solo Claymore');
    $this->get('/wiki')->assertOk()->assertSee('Solo Claymore');
    $this->get("/builds/{$build->id}/edit")->assertOk();

    $this->put("/builds/{$build->id}", ['name' => 'Renamed'] + $this->payload)->assertRedirect();
    expect($build->fresh()->name)->toBe('Renamed');

    $this->delete("/builds/{$build->id}")->assertRedirect('/builds');
    expect(Build::count())->toBe(0);
});

test('only the author and administrators can change a build', function () {
    $this->actingAs($this->author)->post('/builds', $this->payload);
    $build = Build::firstOrFail();

    $this->actingAs(User::factory()->create());
    $this->get("/builds/{$build->id}/edit")->assertForbidden();
    $this->put("/builds/{$build->id}", $this->payload)->assertForbidden();
    $this->delete("/builds/{$build->id}")->assertForbidden();

    $this->actingAs(User::where('email', 'admin@example.com')->first())
        ->delete("/builds/{$build->id}")->assertRedirect();
});

test('armor must match its slot', function () {
    $this->actingAs($this->author)
        ->post('/builds', ['head_id' => ArmorItem::where('slot', 'feet')->value('id')] + $this->payload)
        ->assertSessionHasErrors('head_id');
});

test('a build survives deletion of its weapon', function () {
    $this->actingAs($this->author)->post('/builds', $this->payload);
    Weapon::where('slug', 'claymore')->first()->delete();

    $this->get('/builds/'.Build::value('id'))->assertOk();
    $this->get('/builds')->assertOk();
});

test('the set of the day opens the form with its items selected', function () {
    $this->actingAs($this->author)->get('/wiki')->assertOk()->assertSee('Set of the day');
    $id = $this->payload['weapon_id'];

    $this->get("/builds/create?weapon_id={$id}&name=ignored")->assertOk()
        ->assertSee("<option value=\"{$id}\" selected", false)
        ->assertDontSee('ignored');

    $this->post('/builds', $this->payload);
    $this->get('/wiki')->assertSee('Build of the day: Solo Claymore');
});

test('a build keeps the skills that belong to its items', function () {
    $weapon = Weapon::where('slug', 'claymore')->first();
    $weapon->update(['author_notes' => 'OpenAlbion identifier: T4_2H_CLAYMORE', 'icon' => null]);
    $this->artisan('albion:import-skills')->assertSuccessful();
    $this->actingAs($this->author)->withSession(['locale' => 'ru']);

    $groups = collect($this->getJson("/builds/skills/weapon/{$weapon->id}")->assertOk()->json())->keyBy('name');
    expect($groups->keys()->all())->toBe(['weapon_q', 'weapon_w', 'weapon_e', 'weapon_p']);
    $skill = $groups['weapon_q']['skills'][1];

    $this->post('/builds', ['skills' => ['weapon_q' => $skill['value'], 'weapon_w' => 'NOT_A_SKILL', 'head_a' => $skill['value'], 'other' => 'x']] + $this->payload)->assertSessionHasNoErrors();
    $build = Build::firstOrFail();
    expect($build->skills)->toBe(['weapon_q' => $skill['value']]);

    // The only E of the weapon is shown without a choice
    $this->get("/builds/{$build->id}")->assertOk()->assertSee($skill['name'])->assertSee($groups['weapon_e']['skills'][0]['name']);
    $this->get('/builds')->assertOk()->assertSee($skill['name']);
    $this->get("/builds/{$build->id}/edit")->assertOk()->assertSee($skill['value']);

    // Another weapon has other skills
    $other = Weapon::where('weapon_line_id', '!=', $weapon->weapon_line_id)->first();
    $this->put("/builds/{$build->id}", ['weapon_id' => $other->id, 'skills' => ['weapon_q' => $skill['value']]] + $this->payload)->assertSessionHasNoErrors();
    expect($build->fresh()->skills)->toBeNull();
});

test('skills are only listed for an item of the asked slot', function () {
    $this->actingAs($this->author);
    $feet = ArmorItem::where('slot', 'feet')->value('id');
    $this->getJson("/builds/skills/head/{$feet}")->assertNotFound();
    $this->getJson('/builds/skills/ring/1')->assertNotFound();
});
