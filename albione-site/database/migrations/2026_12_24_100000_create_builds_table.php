<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('builds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->enum('mode', ['pvp', 'pve', 'zvz', 'gathering']);
            $table->enum('party', ['solo', 'group']);
            $table->foreignId('weapon_id')->nullable()->constrained('weapons')->nullOnDelete();
            $table->foreignId('head_id')->nullable()->constrained('armor_items')->nullOnDelete();
            $table->foreignId('chest_id')->nullable()->constrained('armor_items')->nullOnDelete();
            $table->foreignId('feet_id')->nullable()->constrained('armor_items')->nullOnDelete();
            $table->timestamps();

            $table->index(['mode', 'party']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('builds');
    }
};
