<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('stock.view') || $user->can('stock.manage');
    }

    public function view(User $user, Category $category): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('stock.manage');
    }

    public function reorder(User $user): bool
    {
        return $user->can('stock.manage');
    }

    public function update(User $user, Category $category): bool
    {
        return $user->can('stock.manage');
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->can('stock.manage');
    }
}
