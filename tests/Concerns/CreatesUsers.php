<?php

namespace Tests\Concerns;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

trait CreatesUsers
{
    protected function userWithRole(string $slug = 'yonetici', array $attributes = []): User
    {
        if (! Role::where('slug', $slug)->exists()) {
            $this->seed(RolePermissionSeeder::class);
        }

        return User::factory()->create(array_merge([
            'role_id' => Role::where('slug', $slug)->value('id'),
            'is_active' => true,
        ], $attributes));
    }

    protected function actingAsRole(string $slug = 'yonetici'): User
    {
        $user = $this->userWithRole($slug);
        $this->actingAs($user);

        return $user;
    }
}
