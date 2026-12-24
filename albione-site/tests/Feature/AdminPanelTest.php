<?php

use App\Http\Middleware\EnsureAdmin;
use App\Models\Activity;
use App\Models\ArmorItem;
use App\Models\Skill;
use App\Models\SkillMedia;
use App\Models\User;
use App\Models\Weapon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->key = str_repeat('k', 40);
    $this->armor = ArmorItem::firstOrFail();
    $this->skill = $this->armor->armorSkills()->create(['name' => 'Heal']);
});

function asAdmin($test)
{
    return $test->actingAs(User::where('email', 'admin@example.com')->firstOrFail())
        ->withSession([EnsureAdmin::ACCESS_KEY_SESSION => $test->key]);
}

test('every admin page opens', function (string $path) {
    $path = str_replace(['{armor}', '{skill}'], [$this->armor->id, $this->skill->id], $path);

    asAdmin($this)->get("/admin/{$this->key}/{$path}")->assertOk();
})->with([
    'weapon-lines', 'weapon-lines/create', 'weapon-lines/1/edit', 'weapon-lines/1/skills/create', 'line-skills/1/edit',
    'weapons', 'weapons/create', 'weapons/1/edit', 'weapons/1/skill',
    'activities', 'activities/create', 'activities/1/edit',
    'armor', 'armor/create', 'armor/{armor}/edit', 'armor/{armor}/skills/create', 'armor-skills/{skill}/edit',
]);

test('an edit is visible on the public page at once', function () {
    $weapon = Weapon::firstOrFail();
    asAdmin($this)->get(route('weapons.show', $weapon->slug))->assertSee($weapon->name);

    $this->put("/admin/{$this->key}/weapons/{$weapon->id}", [
        'weapon_line_id' => $weapon->weapon_line_id,
        'name' => 'Renamed Blade',
        'slug' => $weapon->slug,
    ])->assertRedirect();

    $this->get(route('weapons.show', $weapon->slug))->assertSee('Renamed Blade');
    $this->get(route('weapons.index'))->assertSee('Renamed Blade');
});

test('armor and weapon lines can be deleted', function () {
    asAdmin($this)->delete("/admin/{$this->key}/armor/{$this->armor->id}")->assertRedirect();
    $this->delete("/admin/{$this->key}/weapon-lines/1")->assertRedirect();

    $this->assertDatabaseMissing('armor_items', ['id' => $this->armor->id]);
    $this->assertDatabaseMissing('weapon_lines', ['id' => 1]);
});

test('an uploaded picture can be previewed and deleted', function () {
    Storage::fake('local');

    $response = asAdmin($this)->postJson('/api/media/upload', [
        'type' => 'image',
        'file' => UploadedFile::fake()->image('icon.png'),
        'skillable_id' => $this->skill->id,
        'skillable_type' => 'armor-skill',
    ])->assertCreated();

    $this->get($response->json('preview'))->assertOk();
    $this->deleteJson('/api/media/'.$response->json('id'))->assertOk();
    expect(SkillMedia::count())->toBe(0);
});

test('a youtube link is stored as an embed and can be deleted', function () {
    $response = asAdmin($this)->postJson('/api/media/upload', [
        'type' => 'video',
        'media_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'skillable_id' => $this->skill->id,
        'skillable_type' => 'armor-skill',
    ])->assertCreated();

    expect($response->json('preview'))->toBe('https://www.youtube.com/embed/dQw4w9WgXcQ');
    $this->deleteJson('/api/media/'.$response->json('id'))->assertOk();
});

test('a youtube link saved for the E skill is a video', function () {
    asAdmin($this)->put("/admin/{$this->key}/weapons/1/skill", [
        'name' => 'Leap',
        'media_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
    ])->assertSessionHasNoErrors();

    expect(SkillMedia::firstOrFail()->type)->toBe('video');
    $this->get(route('weapons.show', Weapon::find(1)->slug))->assertSee('<iframe', false);
});

test('unsafe files and links are rejected', function (array $payload) {
    asAdmin($this)->postJson('/api/media/upload', $payload + [
        'skillable_id' => $this->skill->id,
        'skillable_type' => 'armor-skill',
    ])->assertUnprocessable();
})->with([
    'html file' => fn () => ['type' => 'image', 'file' => UploadedFile::fake()->createWithContent('x.html', '<script>1</script>')],
    'script link' => fn () => ['type' => 'gif', 'media_url' => 'javascript:alert(1)//.gif'],
    'fake youtube' => fn () => ['type' => 'video', 'media_url' => 'https://evil.test/?youtube.com'],
]);

test('ordinary users cannot manage media', function () {
    $this->actingAs(User::factory()->create())->postJson('/api/media/upload', [
        'type' => 'video',
        'media_url' => 'https://youtu.be/dQw4w9WgXcQ',
        'skillable_id' => $this->skill->id,
        'skillable_type' => 'armor-skill',
    ])->assertForbidden();
});

test('production never gets the local admin accounts', function () {
    User::query()->delete();
    app()->detectEnvironment(fn () => 'production');
    config(['app.admin' => ['email' => 'owner@example.com', 'password' => 'long-secret-value']]);

    (new DatabaseSeeder)->setContainer(app())->__invoke();

    expect(User::pluck('email')->all())->toBe(['owner@example.com']);
    expect(User::first()->isAdmin())->toBeTrue();
});

test('an administrator manages activities', function () {
    asAdmin($this)->post("/admin/{$this->key}/activities", ['name' => 'Arena', 'image' => 'javascript:alert(1)'])->assertSessionHasErrors('image');
    $this->post("/admin/{$this->key}/activities", ['name' => 'Arena'])->assertSessionHasNoErrors();
    $this->get('/activities')->assertSee('Arena');

    $id = Activity::where('name', 'Arena')->value('id');
    $this->put("/admin/{$this->key}/activities/{$id}", ['name' => 'Crystal Arena'])->assertRedirect();
    $this->get('/activities')->assertSee('Crystal Arena');
    $this->delete("/admin/{$this->key}/activities/{$id}")->assertRedirect();
    $this->assertDatabaseMissing('activities', ['id' => $id]);
});

test('a filled placeholder skill appears on the site', function () {
    $skill = Skill::where('is_placeholder', true)->firstOrFail();
    $line = $skill->branch->key;
    asAdmin($this)->put("/admin/{$this->key}/line-skills/{$skill->id}", ['slot' => $skill->slot, 'name' => 'New Shiny Skill'])->assertRedirect();

    $this->get("/weapon-lines/{$line}")->assertSee('New Shiny Skill');
});

test('russian texts can be edited', function () {
    asAdmin($this)->put("/admin/{$this->key}/armor/{$this->armor->id}", [
        'name' => 'Robe', 'name_ru' => 'Новая мантия', 'material' => 'cloth', 'slot' => 'chest', 'slug' => 'robe',
    ])->assertSessionHasNoErrors();

    $this->withSession(['locale' => 'ru'])->get('/armor/robe')->assertSee('Новая мантия');
});
