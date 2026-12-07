<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttributionController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CaseController;
use App\Http\Controllers\CashbookController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\PerformanceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserAdminController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::middleware(['auth', 'account.active', 'password.current', 'mfa'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');
    Route::get('/mfa/enroll', [MfaController::class, 'enroll'])->name('mfa.enroll');
    Route::post('/mfa/enroll', [MfaController::class, 'confirm'])->middleware('throttle:mfa')->name('mfa.confirm');
    Route::get('/mfa/recovery', [MfaController::class, 'recovery'])->name('mfa.recovery');
    Route::get('/mfa/challenge', [MfaController::class, 'challenge'])->name('mfa.challenge');
    Route::post('/mfa/challenge', [MfaController::class, 'verify'])->middleware('throttle:mfa')->name('mfa.verify');

    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/notifications/{id}/read', [DashboardController::class, 'readNotification'])->name('notifications.read');

    Route::resource('clients', ClientController::class)->except(['destroy']);
    Route::post('/clients/{client}/deactivate', [ClientController::class, 'deactivate'])->name('clients.deactivate');
    Route::post('/clients/{client}/communications', [ClientController::class, 'storeCommunication'])->name('clients.communications.store');
    Route::post('/clients/{client}/appointments', [ClientController::class, 'storeAppointment'])->name('clients.appointments.store');

    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
    Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');

    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
    Route::post('/services/{service}/fees', [ServiceController::class, 'updateFee'])->name('services.fees');

    Route::resource('cases', CaseController::class)->parameters(['cases' => 'serviceCase'])->except(['destroy', 'edit']);
    Route::post('/cases/{serviceCase}/assign', [CaseController::class, 'assign'])->name('cases.assign');
    Route::post('/cases/{serviceCase}/checklist/{item}', [CaseController::class, 'checklist'])->name('cases.checklist');
    Route::post('/cases/{serviceCase}/transition', [CaseController::class, 'transition'])->name('cases.transition');
    Route::post('/cases/{serviceCase}/notes', [CaseController::class, 'note'])->name('cases.notes');
    Route::post('/cases/{serviceCase}/documents', [DocumentController::class, 'store'])->name('cases.documents.store');
    Route::post('/cases/{serviceCase}/discounts', [DiscountController::class, 'store'])->name('discounts.store');
    Route::post('/cases/{serviceCase}/invoice', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::post('/cases/{serviceCase}/attribution', [AttributionController::class, 'store'])->name('attribution.store');

    Route::get('/documents/{document}', [DocumentController::class, 'download'])->name('documents.download');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::post('/tasks/{task}/status', [TaskController::class, 'status'])->name('tasks.status');

    Route::get('/discounts', [DiscountController::class, 'index'])->name('discounts.index');
    Route::post('/discounts/{discount}/decide', [DiscountController::class, 'decide'])->name('discounts.decide');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{invoice}/receipts', [InvoiceController::class, 'receive'])->name('receipts.store');
    Route::post('/invoices/{invoice}/credit-notes', [InvoiceController::class, 'credit'])->name('credit-notes.store');

    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::post('/employees/{employee}/offboard', [EmployeeController::class, 'offboard'])->name('employees.offboard');
    Route::post('/employees/{employee}/notes', [EmployeeController::class, 'note'])->name('employees.notes');
    Route::post('/employees/{employee}/training', [EmployeeController::class, 'training'])->name('employees.training');

    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');

    Route::get('/leave', [LeaveController::class, 'index'])->name('leave.index');
    Route::post('/leave', [LeaveController::class, 'store'])->name('leave.store');
    Route::post('/leave/{leave}/decide', [LeaveController::class, 'decide'])->name('leave.decide');

    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::post('/expenses/{expense}/decide', [ExpenseController::class, 'decide'])->name('expenses.decide');

    Route::get('/cashbook', [CashbookController::class, 'index'])->name('cashbook.index');
    Route::post('/cashbook', [CashbookController::class, 'store'])->name('cashbook.store');

    Route::get('/performance', [PerformanceController::class, 'index'])->name('performance.index');
    Route::post('/performance', [PerformanceController::class, 'store'])->name('performance.store');
    Route::post('/performance/{review}/finalize', [PerformanceController::class, 'finalize'])->name('performance.finalize');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/audit', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');
    Route::get('/settings', [SettingController::class, 'index'])->middleware('permission:settings.manage')->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');

    Route::get('/users', [UserAdminController::class, 'index'])->middleware('permission:users.manage')->name('users.index');
    Route::post('/users', [UserAdminController::class, 'store'])->middleware('permission:users.manage')->name('users.store');
    Route::post('/users/{user}/status', [UserAdminController::class, 'status'])->middleware('permission:users.manage')->name('users.status');
    Route::post('/users/{user}/password', [UserAdminController::class, 'password'])->middleware('permission:users.manage')->name('users.password');
});
