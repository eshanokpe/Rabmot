<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notifications;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        // Not $notifications: AppServiceProvider sets that name on every view.
        $notificationsIndex = Notifications::forAdmin()->latest()->paginate(20);
        $unreadCount   = Notifications::forAdmin()->whereNull('read_at')->count();

        return view('admin.pages.notifications.index', compact('notificationsIndex', 'unreadCount'));
    }

    public function getNotifications(): JsonResponse
    {
        $notifications = Notifications::forAdmin()->whereNull('read_at')
            ->latest()
            ->take(10)
            ->get(['id', 'title', 'message', 'read_at', 'created_at']);

        $unreadNotificationsCount = Notifications::forAdmin()->whereNull('read_at')->count();

        return response()->json([
            'notifications'            => $notifications,
            'unreadNotificationsCount' => $unreadNotificationsCount,
        ]);
    }

    public function markAsRead($id)
    {
        $notification = Notifications::forAdmin()->findOrFail($id);
        $notification->markAsRead();

        return view('admin.pages.notifications.show', compact('notification'));
    }
}
