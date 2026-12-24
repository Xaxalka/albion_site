<?php

use App\Models\Mob;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponLine;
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
        ->assertSee('Warrior Weapons')
        ->assertDontSee('Morgana Knight');

    WeaponLine::where('slug', 'warrior-weapons')->first()->update(['name' => 'Fresh Name']);
    $this->get('/wiki')->assertSee('Fresh Name');
});

test('an empty catalog does not break the pages', function () {
    $this->get('/mobs')->assertOk();
    $this->get('/wiki')->assertOk();
});

test('search finds items by english and russian names', function () {
    makeMobs(1);
    Weapon::where('slug', 'claymore')->first()->update(['name_ru' => 'Клеймор']);

    $this->get('/search?q=claym')->assertOk()->assertSee('/weapons/claymore');
    $this->get('/search?q='.urlencode('Клейм'))->assertSee('/weapons/claymore');
    $this->get('/search?q=Mob')->assertSee('/mobs/mob-001');
    $this->get('/search?q=%25')->assertDontSee('/weapons/claymore');
    $this->get('/search')->assertOk();
});

test('catalog pages open', function (string $path) {
    $this->get($path)->assertOk();
})->with(['/weapons', '/weapons?weapon_line_id=1', '/weapons/claymore', '/weapon-lines/warrior-weapons', '/armor?material=cloth&slot=head', '/activities']);

test('the old weapon lines address leads to weapons', function () {
    $this->get('/weapon-lines')->assertRedirect('/weapons');
});

test('a mob page opens with stats, abilities and loot', function () {
    makeMobs(1, ['faction' => 'UNDEAD', 'hitpoints_max' => 1200]);
    $mob = Mob::firstOrFail();
    $mob->spells()->create(['unique_name' => 'BITE', 'name' => 'Bite']);
    $mob->lootEntries()->create(['entry_type' => 'Harvestable', 'reference_name' => 'HIDE_FOREST']);

    $this->get("/mobs/{$mob->slug}")->assertOk()->assertSee('1200')->assertSee('Bite')->assertSee('Forest Hide');
});

test('loot chances above one are shown as an average', function () {
    makeMobs(1);
    $loot = Mob::firstOrFail()->lootEntries();
    $loot->create(['entry_type' => 'LootListReference', 'reference_name' => 'T8_ESSENCE_LOOT', 'chance' => 5.0123]);
    $loot->create(['entry_type' => 'LootListReference', 'reference_name' => 'T8_RUNE', 'chance' => 0.046]);

    $this->get('/mobs/mob-001')->assertOk()->assertSee('×5 on average')->assertSee('4.6%')->assertDontSee('501%');
});
