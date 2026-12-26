<?php

namespace App\Policies;

use App\Models\Material;
use App\Models\User;

class MaterialPolicy
{
    public function update(User $user, Material $material): bool
    {
        return $user->is_active && ($user->isAdmin() || ($user->isTeacher() && $user->id === $material->uploaded_by));
    }

    public function delete(User $user, Material $material): bool
    {
        return $this->update($user, $material);
    }
}
