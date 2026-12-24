<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Chosen skills by group, such as {"weapon_q": "RENDINGSTRIKE", "head_a": "..."}
        Schema::table('builds', fn (Blueprint $table) => $table->json('skills')->nullable());
    }

    public function down(): void
    {
        Schema::table('builds', fn (Blueprint $table) => $table->dropColumn('skills'));
    }
};
