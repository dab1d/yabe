<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    // R401 / US32: the owner's notifications, newest first (filter and order use notification_user_idx).
    public function index(Request $request, User $user): View|JsonResponse
    {
        $expectsJson = $request->expectsJson();
        $notifications = $user->notifications()
            ->latestFirst()
            ->withAuctionRelations()
            ->when($expectsJson && $request->boolean('preview'), fn ($query) => $query->limit(Notification::PROFILE_PREVIEW_LIMIT))
            ->get();

        if ($expectsJson) {
            return response()->json([
                'unread' => $user->notifications()->where('is_read', false)->count(),
                'html' => view('notifications.list', ['notifications' => $notifications])->render(),
            ]);
        }

        return view('notifications.index', [
            'notifications' => $notifications,
        ]);
    }

    public function markAsRead(Notification $notification): RedirectResponse
    {
        $notification->is_read = true;
        $notification->save();

        return back(fallback: route('users.notifications', $notification->id_user))
            ->with('success', 'Notification marked as read.');
    }
}
