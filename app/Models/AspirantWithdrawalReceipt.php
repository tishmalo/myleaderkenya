<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AspirantWithdrawalReceipt extends Model
{
    protected $fillable = ['aspirant_withdrawal_id', 'file_path', 'original_name', 'note', 'uploaded_by'];

    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(AspirantWithdrawal::class, 'aspirant_withdrawal_id');
    }

    public function fileUrl(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }
}
