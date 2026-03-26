<?php

namespace App\Policies;

use App\Models\Test;
use App\Models\User;

class TestPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Recruiter'], true);
    }

    public function view(User $user, Test $test): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Recruiter'], true);
    }

    public function update(User $user, Test $test): bool
    {
        return in_array($user->role, ['Admin', 'Recruiter'], true);
    }

    public function delete(User $user, Test $test): bool
    {
        return in_array($user->role, ['Admin', 'Recruiter'], true);
    }

    public function invite(User $user, Test $test): bool
    {
        return in_array($user->role, ['Admin', 'Recruiter'], true);
    }
}
