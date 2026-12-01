<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /**
     * Physical deletion of orders is strictly forbidden for all roles, including admin.
     */
    public function delete(User $user, Order $order): bool
    {
        return false;
    }

    /**
     * Bulk physical deletion of orders is strictly forbidden for all roles.
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Force deletion is strictly forbidden.
     */
    public function forceDelete(User $user, Order $order): bool
    {
        return false;
    }
}
