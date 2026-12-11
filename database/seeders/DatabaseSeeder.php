<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@talitacumi.test'],
            [
                'name' => 'Administrador Talita Cumi',
                'first_name' => 'Administrador',
                'last_name' => 'Talita Cumi',
                'email_verified_at' => now(),
                'password' => 'Admin12345!',
            ],
        );
    }
}
