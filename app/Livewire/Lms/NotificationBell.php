<?php

namespace App\Livewire\Lms;

use App\Models\LmsNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class NotificationBell extends Component
{
    public function markAsRead(int $notificationId): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $notification = LmsNotification::query()
            ->where('user_id', $user->id)
            ->find($notificationId);

        if ($notification && ! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        if ($notification?->action_url) {
            $this->redirect($notification->action_url);
        }
    }

    public function markAllAsRead(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        LmsNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function render(): View
    {
        $user = Auth::user();

        $notifications = $user
            ? LmsNotification::query()
                ->where('user_id', $user->id)
                ->latest()
                ->limit(10)
                ->get()
            : collect();

        $unreadCount = $user
            ? LmsNotification::query()
                ->where('user_id', $user->id)
                ->whereNull('read_at')
                ->count()
            : 0;

        return view('livewire.lms.notification-bell', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }
}
