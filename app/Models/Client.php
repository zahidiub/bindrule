<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Client extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'client_no', 'type', 'legal_name', 'preferred_name', 'identifier_type', 'identifier',
        'identifier_hash', 'email', 'phone', 'phone_hash', 'address', 'city', 'preferred_contact',
        'source', 'referral_name', 'owner_employee_id', 'status', 'consent_at', 'privacy_notice_at',
        'communication_preferences',
    ];

    protected $hidden = ['identifier', 'phone', 'communication_preferences'];

    protected function casts(): array
    {
        return [
            'identifier' => 'encrypted',
            'phone' => 'encrypted',
            'communication_preferences' => 'encrypted:array',
            'consent_at' => 'datetime',
            'privacy_notice_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'owner_employee_id');
    }

    public function taxProfile(): HasOne
    {
        return $this->hasOne(ClientTaxProfile::class);
    }

    public function cases(): HasMany
    {
        return $this->hasMany(ServiceCase::class);
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
