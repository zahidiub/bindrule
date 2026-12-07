<?php

namespace Tests;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\OfficeBaselineSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ServiceCatalogueSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function seedOffice(): void
    {
        $this->seed([
            RolePermissionSeeder::class,
            ServiceCatalogueSeeder::class,
            OfficeBaselineSeeder::class,
        ]);
    }

    protected function userWithRole(string $role): User
    {
        $this->seedOffice();

        $employee = Employee::query()->create([
            'employee_no' => 'EMP-'.Str::upper(Str::random(6)),
            'first_name' => 'Test',
            'last_name' => Str::headline($role),
            'employment_type' => 'permanent',
            'status' => 'active',
            'joining_date' => now()->toDateString(),
        ]);

        $user = User::factory()->create([
            'name' => $employee->name,
            'password' => 'Correct#Horse1',
        ]);
        $employee->update(['user_id' => $user->id]);
        $user->roles()->sync([Role::query()->where('slug', $role)->value('id')]);

        return $user->fresh();
    }
}
