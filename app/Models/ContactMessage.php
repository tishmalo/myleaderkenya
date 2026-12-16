<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A message sent from the public Contact Us page.
 */
class ContactMessage extends Model
{
    public const STATUSES = ['new' => 'New', 'read' => 'Read', 'archived' => 'Archived'];

    protected $fillable = [
        'user_id', 'name', 'email', 'phone', 'organization', 'subject', 'message',
        'status', 'admin_note', 'handled_by', 'read_at', 'ip_address', 'user_agent',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
