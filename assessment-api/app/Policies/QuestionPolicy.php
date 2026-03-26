<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;

class QuestionPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Author', 'Recruiter'], true);
    }

    public function view(User $user, Question $question): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Author'], true);
    }

    public function update(User $user, Question $question): bool
    {
        return in_array($user->role, ['Admin', 'Author'], true);
    }

    public function delete(User $user, Question $question): bool
    {
        return in_array($user->role, ['Admin', 'Author'], true);
    }

    public function import(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Author'], true);
    }
}
