<?php

namespace App\Livewire\Admin;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationBell extends Component
{
    public bool $compact = false;

    public function markAsRead(string $notificationId): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $notification = $user->notifications()->where('id', $notificationId)->first();
        if (! $notification) {
            return;
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $data = $notification->data ?? [];
        $roleName = strtolower($user->role?->name ?? '');
        $isAdmin = $user->role_id == 1 || in_array($roleName, ['admin', 'superadmin', 'hr'], true);
        $targetRoute = $isAdmin ? 'admin.application' : 'recruiter.application';

        $params = [];
        if (! empty($data['applicant_name'])) {
            $params['search'] = $data['applicant_name'];
        }

        $this->redirectRoute($targetRoute, $params, navigate: false);
    }

    public function markAllAsRead(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $user->unreadNotifications()->update(['read_at' => now()]);
    }

    public function render()
    {
        $user = Auth::user();
        $roleName = strtolower($user?->role?->name ?? '');
        $isAdmin = $user && ($user->role_id == 1 || in_array($roleName, ['admin', 'superadmin', 'hr'], true));

        $unreadCount = $user ? $user->unreadNotifications()->count() : 0;
        $notifications = $user
            ? $user->notifications()->latest()->limit(15)->get()
            : collect();

        return view('livewire.admin.notification-bell', [
            'unreadCount' => $unreadCount,
            'unreadBadge' => $unreadCount > 99 ? '99+' : (string) $unreadCount,
            'notifications' => $notifications,
            'allApplicantsUrl' => route($isAdmin ? 'admin.application' : 'recruiter.application'),
        ]);
    }
}
