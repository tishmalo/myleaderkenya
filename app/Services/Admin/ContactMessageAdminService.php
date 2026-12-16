<?php

namespace App\Services\Admin;

use App\Contracts\Repositories\Admin\ContactMessageRepositoryInterface;
use App\Models\ContactMessage;
use App\Models\User;

/**
 * The admin inbox for Contact Us messages.
 */
class ContactMessageAdminService
{
    public function __construct(private ContactMessageRepositoryInterface $messages) {}

    public function inbox(array $filters): array
    {
        return [
            'messages' => $this->messages->paginate($filters),
            'counts' => $this->messages->countsByStatus(),
            'statuses' => ContactMessage::STATUSES,
            'filters' => $filters,
        ];
    }

    /**
     * Opening a new message marks it read.
     */
    public function open(ContactMessage $message, User $admin): ContactMessage
    {
        if ($message->status === 'new') {
            $this->messages->update($message, ['status' => 'read', 'read_at' => now(), 'handled_by' => $admin->id]);
        }

        return $message->load(['user:id,name', 'handler:id,name']);
    }

    public function update(ContactMessage $message, array $data, User $admin): void
    {
        $fields = ['handled_by' => $admin->id];

        if (array_key_exists('status', $data)) {
            $fields['status'] = $data['status'];
            $fields['read_at'] = $data['status'] === 'new' ? null : ($message->read_at ?? now());
        }

        if (array_key_exists('admin_note', $data)) {
            $fields['admin_note'] = $data['admin_note'];
        }

        $this->messages->update($message, $fields);
    }

    public function delete(ContactMessage $message): void
    {
        $this->messages->delete($message);
    }
}
