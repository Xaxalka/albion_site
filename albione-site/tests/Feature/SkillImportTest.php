<?php

use App\Models\ArmorItem;
use App\Models\Branch;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponLine;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $line = WeaponLine::create(['name' => 'Axe', 'slug' => 'axe']);
    $branch = Branch::create(['key' => 'axe', 'name' => 'Axe']);
    $icon = fn (string $id) => "https://render.albiononline.com/v1/item/{$id}@0.png";
    $this->axe = Weapon::create(['weapon_line_id' => $line->id, 'branch_id' => $branch->id, 'name' => 'Greataxe', 'slug' => 'greataxe', 'icon' => $icon('T4_2H_AXE')]);
    $this->halberd = Weapon::create(['weapon_line_id' => $line->id, 'branch_id' => $branch->id, 'name' => 'Halberd', 'slug' => 'halberd', 'icon' => $icon('T4_2H_HALBERD')]);
    $this->robe = ArmorItem::create(['name' => 'Scholar Robe', 'slug' => 'robe', 'material' => 'cloth', 'slot' => 'chest', 'icon' => $icon('T4_ARMOR_CLOTH_SET1')]);
    $branch->skills()->create(['slot' => 'Q', 'name' => 'None', 'is_placeholder' => true]);
    $this->branch = $branch;
});

test('weapons and armor get the skills of the game', function () {
    $this->artisan('albion:import-skills')->assertSuccessful();

    expect($this->branch->skills()->where('slot', 'Q')->count())->toBe(3);
    expect($this->branch->skills()->where('is_placeholder', true)->exists())->toBeFalse();
    expect($this->axe->weaponSkill->name)->toBe('Whirlwind');
    expect($this->halberd->weaponSkill->name)->not->toBe('Whirlwind');

    $this->actingAs(User::factory()->create())->withSession(['locale' => 'ru']);
    $this->get('/weapons/greataxe')->assertOk()->assertSee('Ураган')->assertSee('Разрывающий удар')->assertSee('Перезарядка 25 с')->assertSee('Глубокие раны');
    $this->get('/weapon-lines/axe')->assertOk()->assertSee('Адреналин');
    $this->get('/armor/robe')->assertOk()->assertSee('Ледяной щит')->assertSee('Пассивные навыки');
});

test('a repeated import changes nothing and keeps handmade skills', function () {
    $this->robe->armorSkills()->create(['name' => 'My own skill']);
    $this->axe->weaponSkill()->create(['name' => 'My own E']);

    $this->artisan('albion:import-skills')->assertSuccessful();
    $counts = [$this->branch->skills()->count(), $this->robe->armorSkills()->count()];
    $this->artisan('albion:import-skills')->assertSuccessful();

    expect([$this->branch->skills()->count(), $this->robe->armorSkills()->count()])->toBe($counts);
    expect($this->robe->armorSkills()->where('name', 'My own skill')->exists())->toBeTrue();
    expect($this->axe->weaponSkill()->sole()->name)->toBe('My own E');
});

test('no text in the data has an unfilled number', function () {
    $data = json_decode(file_get_contents(database_path('data/skills.json')), true);

    foreach ($data['skills'] as $id => $skill) {
        expect($skill['name_en'].$skill['name_ru'].$skill['description_en'].$skill['description_ru'])->not->toMatch('/[${}\[\]]/', $id);
    }
});

test('skills show an animated diagram, and an uploaded picture is added to it', function () {
    $this->artisan('albion:import-skills')->assertSuccessful();
    $this->actingAs(User::factory()->create())->withSession(['locale' => 'ru']);

    $this->get('/weapons/greataxe')->assertOk()->assertSee('data-scene', false)->assertSee('js/skill-scene.js', false)->assertSee('Клетка 5 м');
    $before = substr_count($this->get('/weapon-lines/axe')->assertOk()->getContent(), 'data-scene=');
    expect($before)->toBe(8);

    $this->branch->skills()->where('slot', 'Q')->first()->media()->create(['path' => 'https://example.com/strike.gif', 'disk' => 'url', 'type' => 'gif', 'original_name' => 'strike.gif']);
    App\Support\CatalogCache::invalidate();

    $page = $this->get('/weapon-lines/axe')->assertOk()->assertSee('https://example.com/strike.gif')->getContent();
    expect(substr_count($page, 'data-scene='))->toBe($before);
    $this->get('/weapons/greataxe')->assertOk()->assertSee('https://example.com/strike.gif');
});

test('every active skill has a diagram with translated effects', function () {
    app()->setLocale('ru');
    $skills = json_decode(file_get_contents(database_path('data/skills.json')), true)['skills'];

    foreach (array_filter($skills, fn ($skill) => ! $skill['passive']) as $id => $skill) {
        $scene = App\Support\SkillScenes::find($id);
        expect($scene['ev'] ?? [])->not->toBeEmpty($id);
        expect(implode(' ', App\Support\SkillScenes::effects($scene)))->not->toContain('ui.scene');
    }
});

test('the address of a wiki GIF follows from the skill name', function () {
    expect(App\Support\WikiPreview::url('Rending Strike'))->toBe('https://wiki.albiononline.com/data/images/d/d4/Rending_Strike.gif');
    expect(App\Support\WikiPreview::url('Blood Bandit'))->toBe('https://wiki.albiononline.com/data/images/5/55/Blood_Bandit.gif');
    expect(App\Support\WikiPreview::url(null))->toBeNull();
    expect(App\Support\WikiPreview::candidates('Rending Strike'))->toHaveCount(1);
    expect(App\Support\WikiPreview::candidates('Rending Spin')[1])->toEndWith('/Rending_Swing.gif');
    expect(App\Support\WikiPreview::candidates('Well Of Life')[1])->toEndWith('/Well_of_Life.gif');
});

test('a share of energy is shown as a percentage', function () {
    expect((new App\Models\Skill(['energy' => 0.06]))->castingStats())->toBe(['energy' => '6%']);
    expect((new App\Models\Skill(['energy' => 1.6]))->castingStats())->toBe(['energy' => '1.6']);
});

test('a recording in the gifs folder is found by either name', function () {
    $folder = sys_get_temp_dir().'/gifs-'.uniqid();
    mkdir($folder);
    foreach (['Силовое поле.gif', 'mend_wounds.MP4', 'README.txt'] as $file) {
        touch("{$folder}/{$file}");
    }
    $find = fn (string $en, string $ru) => App\Support\OwnPreview::find(new App\Models\Skill(['name' => $en, 'name_ru' => $ru]), $folder);

    expect($find('Force Field', 'Силовое поле')['video'])->toBeFalse();
    expect($find('Mend Wounds', 'Исцеление ран'))->toMatchArray(['video' => true, 'url' => asset('gifs/mend_wounds.MP4')]);
    expect($find('Purge', 'Чистка'))->toBeNull();
    Illuminate\Support\Facades\File::deleteDirectory($folder);
});
