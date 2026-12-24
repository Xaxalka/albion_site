<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\ArmorItem;
use App\Models\User;
use App\Models\Weapon;
use Database\Seeders\ArmorSeeder;
use Database\Seeders\BranchSkillPlaceholderSeeder;
use Database\Seeders\WeaponSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        app()->isProduction() ? $this->seedProductionAdmin() : $this->seedLocalAdmins();

        // Sample catalogue for an empty database; never mixed into imported data
        if (Weapon::doesntExist() && ArmorItem::doesntExist()) {
            $this->call([WeaponSeeder::class, ArmorSeeder::class]);
        }

        if (Activity::doesntExist()) {
            $this->call(ActivitySeeder::class);
        }

        Artisan::call('albion:import-skills', ['--if-empty' => true]);
        $this->call(BranchSkillPlaceholderSeeder::class);
    }

    /**
     * The repository is public, so production never gets the well-known local
     * accounts: its only admin comes from ADMIN_EMAIL and ADMIN_PASSWORD.
     */
    private function seedProductionAdmin(): void
    {
        $email = config('app.admin.email');
        $password = config('app.admin.password');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD не заданы: администратор не создан.');

            return;
        }

        User::firstOrCreate(['email' => $email], [
            'name' => 'Admin',
            'password' => Hash::make($password),
            'is_admin' => true,
        ])->forceFill(['is_admin' => true, 'email_verified_at' => now()])->save();
    }

    private function seedLocalAdmins(): void
    {
        $supportsUsername = Schema::hasColumn('users', 'username');

        // Create baseline users without overwriting manually managed roles
        $testUser = [
            'name' => 'Test User',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'is_admin' => true,
        ];

        $adminUser = [
            'name' => 'Admin',
            'password' => Hash::make('admin'),
            'email_verified_at' => now(),
            'is_admin' => true,
        ];

        $xaxalkaUser = [
            'name' => 'xaxalka',
            'password' => Hash::make('asddsa123321'),
            'email_verified_at' => now(),
            'is_admin' => true,
        ];

        if ($supportsUsername) {
            $testUser['username'] = 'testuser';
            $adminUser['username'] = 'admin';
            $xaxalkaUser['username'] = 'xaxalka';
        }

        // Ensure baseline accounts keep their admin status even if they already exist
        User::updateOrCreate(['email' => 'test@example.com'], $testUser);
        User::updateOrCreate(['email' => 'admin@example.com'], $adminUser);
        User::updateOrCreate(['email' => 'xaxalka@example.com'], $xaxalkaUser);
    }
}
