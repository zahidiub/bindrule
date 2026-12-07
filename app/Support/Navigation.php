<?php

namespace App\Support;

use App\Models\User;

final class Navigation
{
    /**
     * @return array<int, array{label: string, route: string, active: string, permission: string|array<int, string>}>
     */
    public static function items(): array
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return [];
        }

        $items = [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'permission' => 'dashboard.view'],
            ['label' => 'Clients', 'route' => 'clients.index', 'active' => 'clients.*', 'permission' => 'clients.view'],
            ['label' => 'Leads', 'route' => 'leads.index', 'active' => 'leads.*', 'permission' => 'leads.view'],
            ['label' => 'Tax cases', 'route' => 'cases.index', 'active' => 'cases.*', 'permission' => ['cases.view_all', 'cases.view_assigned']],
            ['label' => 'Tasks', 'route' => 'tasks.index', 'active' => 'tasks.*', 'permission' => 'tasks.view'],
            ['label' => 'Services', 'route' => 'services.index', 'active' => 'services.*', 'permission' => 'services.view'],
            ['label' => 'Discounts', 'route' => 'discounts.index', 'active' => 'discounts.*', 'permission' => 'discounts.view'],
            ['label' => 'Invoices', 'route' => 'invoices.index', 'active' => 'invoices.*', 'permission' => 'billing.view'],
            ['label' => 'Employees', 'route' => 'employees.index', 'active' => 'employees.*', 'permission' => 'employees.view'],
            ['label' => 'Attendance', 'route' => 'attendance.index', 'active' => 'attendance.*', 'permission' => ['hr.attendance', 'performance.view_own']],
            ['label' => 'Leave', 'route' => 'leave.index', 'active' => 'leave.*', 'permission' => ['hr.leave', 'performance.view_own']],
            ['label' => 'Expenses', 'route' => 'expenses.index', 'active' => 'expenses.*', 'permission' => ['finance.view', 'expenses.submit', 'expenses.approve']],
            ['label' => 'Cashbook', 'route' => 'cashbook.index', 'active' => 'cashbook.*', 'permission' => 'finance.view'],
            ['label' => 'Performance', 'route' => 'performance.index', 'active' => 'performance.*', 'permission' => ['performance.view_own', 'performance.view_team']],
            ['label' => 'Reports', 'route' => 'reports.index', 'active' => 'reports.*', 'permission' => ['reports.management', 'reports.operations', 'reports.tax', 'reports.finance', 'reports.hr']],
            ['label' => 'Audit log', 'route' => 'audit.index', 'active' => 'audit.*', 'permission' => 'audit.view'],
            ['label' => 'Users', 'route' => 'users.index', 'active' => 'users.*', 'permission' => 'users.manage'],
            ['label' => 'Settings', 'route' => 'settings.index', 'active' => 'settings.*', 'permission' => 'settings.manage'],
        ];

        return array_values(array_filter($items, function (array $item) use ($user) {
            $permissions = (array) $item['permission'];
            foreach ($permissions as $permission) {
                if ($user->hasPermission($permission)) {
                    return true;
                }
            }

            return false;
        }));
    }
}
