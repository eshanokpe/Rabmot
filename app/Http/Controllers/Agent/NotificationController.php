<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Notifications;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $notificationsIndex = Notifications::forAgent(Auth::guard('agent')->id())->latest()->latest('id')->paginate(20);

        return view('agent.notifications.index', compact('notificationsIndex'));
    }

    /** Opening a notification from the bell also marks it read. */
    public function markAsRead($id)
    {
        return $this->show($id);
    }

    public function show($id)
    {
        $notification = Notifications::forAgent(Auth::guard('agent')->id())->findOrFail($id);
        $notification->markAsRead();

        return view('agent.notifications.show', compact('notification'));
    }
}
