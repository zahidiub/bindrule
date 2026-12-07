<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientTaxProfile extends Model
{
    use RecordsAudit;

    protected $fillable = ['client_id', 'ntn', 'ntn_hash', 'filer_status', 'notes'];

    protected $hidden = ['ntn', 'notes'];

    protected function casts(): array
    {
        return [
            'ntn' => 'encrypted',
            'notes' => 'encrypted',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
