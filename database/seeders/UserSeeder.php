<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'email' => 'admin@example.com',
                'name' => 'Admin SiPustaka',
                'password' => 'password',
                'role' => 'admin',
            ],
            [
                'email' => 'user@example.com',
                'name' => 'User SiPustaka',
                'password' => 'password',
                'role' => 'user',
            ],
        ];

        foreach ($users as $attributes) {
            $user = User::firstOrNew(['email' => $attributes['email']]);
            $user->forceFill([
                'name' => $attributes['name'],
                'password' => $attributes['password'],
                'role' => $attributes['role'],
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        }
    }
}
