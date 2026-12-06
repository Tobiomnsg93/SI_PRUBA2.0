<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $user->isTu() || $booking->user_id === $user->id;
    }

    public function update(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id;
    }

    public function validate(User $user, Booking $booking): bool
    {
        return $user->isTu() && $booking->status === 'menunggu';
    }
}
