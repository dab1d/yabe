<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    // R401 / US32: the owner's notifications, newest first (filter and order use notification_user_idx).
    public function index(User $user): View
    {
        return view('notifications.index', [
            'notifications' => $user->notifications()->latestFirst()->with(['auction', 'bid.auction'])->get(),
        ]);
    }

    public function markAsRead(Notification $notification): RedirectResponse
    {
        $notification->is_read = true;
        $notification->save();

        return back()->with('success', 'Notification marked as read.');
    }
}
