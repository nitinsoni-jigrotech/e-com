<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        if ($user->is_admin) {
            return true;
        }

        return $order->user_id !== null && (int) $order->user_id === (int) $user->id;
    }
}
