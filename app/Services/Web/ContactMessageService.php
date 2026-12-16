<?php

namespace App\Services\Web;

use App\Contracts\Repositories\Admin\ContactMessageRepositoryInterface;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Stores messages sent from the public Contact Us page.
 */
class ContactMessageService
{
    public function __construct(private ContactMessageRepositoryInterface $messages) {}

    public function submit(array $data, Request $request): ContactMessage
    {
        return $this->messages->create([
            'user_id' => $request->user()?->id,
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'organization' => filled($data['organization'] ?? null) ? trim($data['organization']) : null,
            'subject' => filled($data['subject'] ?? null) ? trim($data['subject']) : null,
            'message' => trim($data['message']),
            'status' => 'new',
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
    }
}
