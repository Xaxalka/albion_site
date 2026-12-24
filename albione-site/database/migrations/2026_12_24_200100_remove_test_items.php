<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Deletes the two items that were typed in while testing the admin panel, and
 * their line when nothing else is left in it. Matches the exact rows only.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('armor_items')->where(['name' => 'ASD', 'slug' => 'ASDDSA'])->delete();
        DB::table('weapons')->where(['name' => 's', 'slug' => 's'])->delete();

        $line = DB::table('weapon_lines')->where('slug', 'mage-weapons')->first();

        if ($line && DB::table('weapons')->where('weapon_line_id', $line->id)->doesntExist()) {
            DB::table('branches')->where('key', 'mage-weapons')->delete();
            DB::table('weapon_lines')->where('id', $line->id)->delete();
        }
    }

    public function down(): void
    {
        // The rows held no real data; the original dump is in the git history
    }
};
