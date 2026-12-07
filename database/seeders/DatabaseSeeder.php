<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        AuditLogger::$enabled = false;

        $this->call([
            RolePermissionSeeder::class,
            ServiceCatalogueSeeder::class,
            OfficeBaselineSeeder::class,
        ]);

        $this->account(
            'Managing Partner',
            'partner@bindrule.local',
            'managing_partner',
            'TAX',
            'Managing Partner',
        );
        $this->account(
            'System Administrator',
            'it@bindrule.local',
            'it_admin',
            'ADM',
            'System Administrator',
        );

        AuditLogger::$enabled = true;
        AuditLogger::record('system.seeded', null, 'Baseline office data seeded.');
    }

    private function account(string $name, string $email, string $role, string $departmentCode, string $designation): void
    {
        if (User::query()->where('email', $email)->exists()) {
            return;
        }

        $department = Department::query()->where('code', $departmentCode)->first();
        $title = Designation::query()->firstOrCreate(
            ['name' => $designation, 'department_id' => $department?->id],
        );
        [$first, $last] = array_pad(explode(' ', $name, 2), 2, 'User');

        $employee = Employee::query()->create([
            'employee_no' => 'EMP-'.$departmentCode,
            'department_id' => $department?->id,
            'designation_id' => $title->id,
            'first_name' => $first,
            'last_name' => $last,
            'email' => $email,
            'employment_type' => 'permanent',
            'status' => 'active',
            'joining_date' => '2026-12-01',
        ]);

        $password = Str::password(20);
        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'status' => 'active',
            'must_change_password' => true,
        ]);
        $employee->update(['user_id' => $user->id]);
        $user->roles()->sync([
            \App\Models\Role::query()->where('slug', $role)->value('id') => [
                'created_at' => now(),
            ],
        ]);

        $path = storage_path('app/private/initial-credentials.txt');
        File::ensureDirectoryExists(dirname($path));
        File::append($path, $email.' '.$password.PHP_EOL);
        chmod($path, 0600);
    }
}
