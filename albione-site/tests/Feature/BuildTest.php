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
