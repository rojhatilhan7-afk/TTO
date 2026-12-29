<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        // Yalnızca hiç kullanıcı yoksa ilk yönetici oluşturulur (mevcut kullanıcılar korunur).
        if (User::count() === 0) {
            User::create([
                'name' => 'Sistem Yöneticisi',
                'email' => env('ADMIN_EMAIL', 'admin@tto.local'),
                'password' => env('ADMIN_PASSWORD', 'Tto12345!'),
                'role_id' => Role::where('slug', 'super-admin')->value('id'),
                'is_active' => true,
            ]);
        }
    }
}
