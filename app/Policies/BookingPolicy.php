<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use App\Support\Authorization\Permissions;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permissions::BookingsView);
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->can(Permissions::BookingsView);
    }

    public function create(User $user): bool
    {
        return $user->can(Permissions::BookingsCreate);
    }

    public function update(User $user, Booking $booking): bool
    {
        return $user->can(Permissions::BookingsUpdate);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $user->can(Permissions::BookingsCancel) || $user->can(Permissions::ConsultationComplete);
    }

    public function delete(User $user, Booking $booking): bool
    {
        return $user->can(Permissions::BookingsDelete);
    }

    public function arrive(User $user, Booking $booking): bool
    {
        return $user->can(Permissions::QueueArrive);
    }

    public function reorder(User $user, Booking $booking): bool
    {
        return $user->can(Permissions::QueueReorder);
    }

    public function startConsultation(User $user, Booking $booking): bool
    {
        return $user->can(Permissions::ConsultationStart);
    }

    public function completeConsultation(User $user, Booking $booking): bool
    {
        return $user->can(Permissions::ConsultationComplete);
    }
}
