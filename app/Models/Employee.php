<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'employee_no', 'user_id', 'department_id', 'designation_id', 'manager_id',
        'first_name', 'last_name', 'email', 'phone', 'phone_hash', 'cnic', 'cnic_hash',
        'address', 'emergency_contact', 'employment_type', 'status', 'joining_date',
        'probation_end', 'confirmation_date', 'exit_date',
    ];

    protected $hidden = ['phone', 'cnic', 'emergency_contact'];

    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'cnic' => 'encrypted',
            'emergency_contact' => 'encrypted',
            'joining_date' => 'date',
            'probation_end' => 'date',
            'confirmation_date' => 'date',
            'exit_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(EmploymentHistory::class);
    }

    public function getNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'probation'], true);
    }
}
