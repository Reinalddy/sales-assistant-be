<?php

namespace App\Policies;

use App\Models\CustomerLead;
use App\Models\User;

class CustomerLeadPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isMarketing();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, CustomerLead $customerLead): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isMarketing() && $customerLead->user_id === $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->isMarketing();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, CustomerLead $customerLead): bool
    {
        return $user->isMarketing() && $customerLead->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, CustomerLead $customerLead): bool
    {
        return $user->isAdmin();
    }
}
