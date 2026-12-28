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
        $unreadCount = auth()->user()->unreadNotifications()->get();
        $notifications = auth()->user()->unreadNotifications()->latest('created_at')->take(5)->get();

        return view('layouts.app', compact('notifications', 'unreadCount'));
    }
}
