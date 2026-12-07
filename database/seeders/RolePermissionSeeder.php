<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = config('access.permissions');
        foreach ($permissions as $name => $description) {
            Permission::query()->updateOrCreate(['name' => $name], ['description' => $description]);
        }

        $all = Permission::query()->pluck('id', 'name');

        foreach (config('access.roles') as $slug => $role) {
            $model = Role::query()->updateOrCreate(['slug' => $slug], ['name' => $role['name']]);
            $names = $role['permissions'] === '*' ? $all->keys() : collect($role['permissions']);
            $model->permissions()->sync($names->map(fn ($name) => $all[$name])->all());
        }
    }
}
