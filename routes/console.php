<?php

use App\Models\Task;
use App\Notifications\WorkNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('bindrule:install', function () {
    $this->call('migrate', ['--force' => true]);
    $this->call('db:seed', ['--force' => true]);
    $path = storage_path('app/private/initial-credentials.txt');
    $this->info('Bindrule is installed.');
    if (is_file($path)) {
        $this->warn('Initial passwords are in storage/app/private/initial-credentials.txt');
    }
})->purpose('Migrate and seed the Bindrule office system');

Artisan::command('work:remind', function () {
    $tasks = Task::query()
        ->with('assignee.user')
        ->whereIn('status', ['open', 'in_progress'])
        ->whereDate('due_on', '<=', now()->addDay()->toDateString())
        ->get();

    $sent = 0;
    foreach ($tasks as $task) {
        $user = $task->assignee?->user;
        if (! $user) {
            continue;
        }
        $key = 'task-reminder:'.$task->id.':'.now()->toDateString();
        if (! Cache::add($key, true, now()->endOfDay())) {
            continue;
        }
        $user->notify(new WorkNotification(
            'Task due',
            $task->task_no.' — '.$task->title,
            $task->case_id ? route('cases.show', $task->case_id) : route('tasks.index'),
        ));
        $sent++;
    }

    $this->info($sent.' reminder'.($sent === 1 ? '' : 's').' sent.');
})->purpose('Notify employees about due and overdue tasks');

Schedule::command('work:remind')->dailyAt('08:00')->timezone('Asia/Karachi');
