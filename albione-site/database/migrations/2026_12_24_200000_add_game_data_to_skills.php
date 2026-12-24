<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['skills', 'weapon_skills', 'armor_skills'];

    private const COLUMNS = ['identifier', 'name_ru', 'description_ru', 'cooldown', 'energy', 'cast_time', 'range'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('identifier')->nullable()->index();
                $table->string('name_ru')->nullable();
                $table->text('description_ru')->nullable();
                $table->decimal('cooldown', 8, 2)->nullable();
                $table->decimal('energy', 8, 2)->nullable();
                $table->decimal('cast_time', 8, 2)->nullable();
                $table->decimal('range', 8, 2)->nullable();
            });
        }

        Schema::table('skills', function (Blueprint $table) {
            // Q, W, E and P for passive skills
            $table->string('slot', 8)->change();
            // Items that have the skill, when it is not shared by the whole line
            $table->json('only_for')->nullable();
        });

        Schema::table('weapon_skills', fn (Blueprint $table) => $table->string('icon')->nullable());
        Schema::table('armor_skills', function (Blueprint $table) {
            $table->string('icon')->nullable();
            $table->boolean('is_passive')->default(false);
        });
    }

    public function down(): void
    {
        // Imported rows can be recreated at any time; handmade ones stay
        foreach (self::TABLES as $name) {
            DB::table($name)->whereNotNull('identifier')->delete();
        }

        Schema::table('skills', fn (Blueprint $table) => $table->dropColumn('only_for'));
        Schema::table('weapon_skills', fn (Blueprint $table) => $table->dropColumn('icon'));
        Schema::table('armor_skills', fn (Blueprint $table) => $table->dropColumn(['icon', 'is_passive']));

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['identifier']);
                $table->dropColumn(self::COLUMNS);
            });
        }
    }
};
