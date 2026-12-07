<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'lead_no', 'client_id', 'name', 'phone', 'email', 'source', 'interested_service_id',
        'status', 'owner_employee_id', 'follow_up_on', 'outcome_notes',
    ];

    protected function casts(): array
    {
        return ['follow_up_on' => 'date'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'interested_service_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'owner_employee_id');
    }
}
