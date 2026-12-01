<?php

namespace App\Policies;

use App\Models\ChurchContent;
use App\Models\User;
use App\Support\Perimeter;

class ChurchContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, ChurchContent $model): bool
    {
        return Perimeter::allows($user, 'CHURCH', null, $model->getAttribute('church_id'));
    }

    /** @param array<string, mixed> $data */
    public function create(User $user, array $data): bool
    {
        return Perimeter::allows($user, 'CHURCH', null, $data['church_id'] ?? null);
    }

    public function update(User $user, ChurchContent $model): bool
    {
        return $this->view($user, $model);
    }

    public function delete(User $user, ChurchContent $model): bool
    {
        return $this->view($user, $model);
    }
}
