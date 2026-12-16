<?php

namespace App\Repositories\Admin;

use App\Contracts\Repositories\Admin\ContactMessageRepositoryInterface;
use App\Models\ContactMessage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContactMessageRepository implements ContactMessageRepositoryInterface
{
    public function create(array $data): ContactMessage
    {
        return ContactMessage::create($data);
    }

    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $status = $filters['status'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        return ContactMessage::query()
            ->with('handler:id,name')
            ->when($status && array_key_exists($status, ContactMessage::STATUSES), fn ($q) => $q->where('status', $status))
            ->when(! $status, fn ($q) => $q->where('status', '!=', 'archived'))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhere('message', 'like', $like));
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countsByStatus(): array
    {
        $counts = ContactMessage::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(array_keys(ContactMessage::STATUSES))
            ->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)])
            ->all();
    }

    public function update(ContactMessage $message, array $data): void
    {
        $message->update($data);
    }

    public function delete(ContactMessage $message): void
    {
        $message->delete();
    }
}
