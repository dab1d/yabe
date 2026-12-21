<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotificationController extends Controller
{
    // R401 / US32: the owner's notifications, newest first (filter and order use notification_user_idx).
    public function index(Request $request, User $user): View|JsonResponse
    {
        $expectsJson = $request->expectsJson();
        $preview = $expectsJson && $request->boolean('preview');
        $notifications = $user->notifications()
            ->notSnoozed()
            ->latestFirst()
            ->withAuctionRelations()
            ->when($preview, fn ($query) => $query->limit(Notification::PROFILE_PREVIEW_LIMIT))
            ->get();

        $data = ['notifications' => $notifications, 'user' => $user];
        if (! $preview) {
            // US63: one row per snoozed type, with the time it comes back
            $data['snoozedTypes'] = $user->notifications()
                ->snoozed()
                ->selectRaw('type, max(snoozed_until) AS snoozed_until')
                ->groupBy('type')
                ->orderBy('type')
                ->get();
        }

        if ($expectsJson) {
            return response()->json([
                'unread' => $user->notifications()->notSnoozed()->where('is_read', false)->count(),
                'html' => view('notifications.list', $data)->render(),
            ]);
        }

        return view('notifications.index', $data);
    }

    public function markAsRead(Notification $notification): RedirectResponse
    {
        $notification->is_read = true;
        $notification->save();

        return back(fallback: route('users.notifications', $notification->id_user))
            ->with('success', 'Notification marked as read.');
    }

    // R403 / US63: hides this notification's type for a while; the ones that arrive meanwhile inherit the snooze (BR13).
    public function snooze(Request $request, Notification $notification): RedirectResponse
    {
        $data = $request->validate([
            'hours' => ['required', 'integer', Rule::in(array_keys(Notification::SNOOZE_OPTIONS))],
        ]);

        // database time, like the scopes and the BR13 trigger; hours is one of the whitelisted integers
        Notification::query()
            ->where('id_user', $notification->id_user)
            ->where('type', $notification->type)
            ->update(['snoozed_until' => DB::raw("CURRENT_TIMESTAMP + INTERVAL '1 hour' * ".(int) $data['hours'])]);

        return back(fallback: route('users.notifications', $notification->id_user))
            ->with('success', $notification->label().' notifications snoozed for '.Notification::SNOOZE_OPTIONS[(int) $data['hours']].'.');
    }

    // R404 / US63: shows a snoozed type again, with the notifications hidden meanwhile.
    public function unsnooze(User $user, string $type): RedirectResponse
    {
        $user->notifications()->where('type', $type)->update(['snoozed_until' => null]);

        return back(fallback: route('users.notifications', $user))
            ->with('success', Notification::LABELS[$type].' notifications are shown again.');
    }
}
