<?php

namespace App\Policies;

use App\Enums\AdminRole;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;

class EventRegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && (! $this->belongsToPilot($user) || $user->can_view_registrations);
    }

    public function exportAny(User $user): bool
    {
        return $this->viewAny($user) && (! $this->belongsToPilot($user) || $user->can_export_registrations);
    }

    public function viewForEvent(User $user, Event $event): bool
    {
        return (new EventPolicy)->view($user, $event)
            && (! $event->requiresRegistrationPermission() || $user->can_view_registrations);
    }

    public function exportForEvent(User $user, Event $event): bool
    {
        return $this->viewForEvent($user, $event)
            && (! $event->requiresRegistrationPermission() || $user->can_export_registrations);
    }

    public function delete(User $user, EventRegistration $registration): bool
    {
        return $this->viewForEvent($user, $registration->event);
    }

    private function belongsToPilot(User $user): bool
    {
        return $user->adminRole() === AdminRole::ChurchAdmin && $user->church !== null
            && $user->church->slug === config('foursquare.revapp_pilot_church_slug');
    }
}
