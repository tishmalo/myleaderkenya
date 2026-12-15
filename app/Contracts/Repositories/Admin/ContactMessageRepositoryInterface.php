<?php

namespace App\Contracts\Repositories\Admin;

use App\Models\ContactMessage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ContactMessageRepositoryInterface
{
    public function create(array $data): ContactMessage;

    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator;

    public function countsByStatus(): array;

    public function update(ContactMessage $message, array $data): void;

    public function delete(ContactMessage $message): void;
}
