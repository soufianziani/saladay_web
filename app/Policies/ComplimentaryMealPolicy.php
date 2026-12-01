<?php

namespace App\Policies;

use App\Models\ComplimentaryMeal;
use App\Models\User;

class ComplimentaryMealPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function view(User $user, ComplimentaryMeal $meal): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->is_active && ($user->isAdmin() || $user->isCashier());
    }

    public function reprint(User $user, ComplimentaryMeal $meal): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function update(User $user, ComplimentaryMeal $meal): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function cancel(User $user, ComplimentaryMeal $meal): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function delete(User $user, ComplimentaryMeal $meal): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, ComplimentaryMeal $meal): bool
    {
        return false;
    }
}
