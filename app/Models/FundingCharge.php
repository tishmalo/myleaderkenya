<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class FundingCharge extends Model implements AuditableContract
{
    use AuditsChanges;

    public const APPLIES_TO = [
        'contribution' => 'Contributions',
        'withdrawal' => 'Withdrawals',
    ];

    protected $fillable = ['name', 'applies_to', 'type', 'value', 'is_active', 'sort_order'];

    protected $casts = [
        'value' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function scopeFor(Builder $query, string $appliesTo): Builder
    {
        return $query->where('applies_to', $appliesTo);
    }

    public function amountFor(float $gross): float
    {
        return $this->type === 'percent'
            ? round($gross * ((float) $this->value / 100), 2)
            : round((float) $this->value, 2);
    }

    public function label(): string
    {
        return $this->type === 'percent'
            ? rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.').'%'
            : 'KES '.number_format((float) $this->value, 2);
    }
}
