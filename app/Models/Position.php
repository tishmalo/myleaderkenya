<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Position extends Model implements AuditableContract
{
    use AuditsChanges;
    use HasFactory;

    protected $fillable = ['name', 'description', 'sort_order', 'campaign_spending_limit'];

    protected $casts = [
        'sort_order' => 'integer',
        'campaign_spending_limit' => 'decimal:2',
    ];

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
