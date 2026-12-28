<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.app', self::notificationMenu(auth()->user()));
    }

    public static function notificationMenu(\App\Models\User $user): array
    {
        return [
            'unreadCount' => $user->unreadNotifications()->count(),
            'notifications' => $user->unreadNotifications()->reorder()->latest()->orderByDesc('id')->limit(5)->get(),
        ];
    }
}
