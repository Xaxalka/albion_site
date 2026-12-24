<?php

use App\Models\Mob;
use App\Models\User;
use App\Models\Weapon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->actingAs(User::factory()->create());
});

function makeMobs(int $count, array $attributes = []): void
{
    foreach (range(1, $count) as $i) {
        $name = sprintf('%s %03d', $attributes['faction'] ?? 'Mob', $i);
        Mob::create($attributes + ['unique_name' => $name, 'slug' => Str::slug($name), 'name' => $name, 'tier' => 4, 'fame' => $i]);
    }
}

test('mobs are split into pages and keep the filters', function () {
    makeMobs(30, ['faction' => 'UNDEAD']);
    makeMobs(5, ['faction' => 'KEEPER']);

    $this->get('/mobs?faction=UNDEAD')->assertOk()
        ->assertSee('30')
        ->assertSee('UNDEAD 024')
        ->assertDontSee('UNDEAD 025')
        ->assertSee('faction=UNDEAD&amp;page=2', false);

    $this->get('/mobs?faction=UNDEAD&page=2')->assertOk()->assertSee('UNDEAD 030')->assertDontSee('KEEPER 0');
    $this->get('/mobs?faction=UNDEAD&page=99')->assertRedirect(url('/mobs?faction=UNDEAD&page=2'));
});

test('the home page shows real mobs and gear', function () {
    makeMobs(8);

    $this->get('/wiki')->assertOk()
        ->assertSee('Mob 008')
        ->assertDontSee('Mob 002')
        ->assertSee('Broadsword')
        ->assertDontSee('Morgana Knight');

    Weapon::where('slug', 'broadsword')->first()->update(['name' => 'Fresh Name']);
    $this->get('/wiki')->assertSee('Fresh Name');
});

test('an empty catalog does not break the pages', function () {
    $this->get('/mobs')->assertOk();
    $this->get('/wiki')->assertOk();
});
