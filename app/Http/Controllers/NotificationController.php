<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(15);

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        $notification = $this->findOwnedNotification($request, $id);
        $notification->markAsRead();

        return back()->with('success', __('Notification marquée comme lue.'));
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', __('Toutes vos notifications ont été marquées comme lues.'));
    }

    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $this->findOwnedNotification($request, $id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? route($request->user()->role->dashboardRoute());

        return redirect()->to($url);
    }

    private function findOwnedNotification(Request $request, string $id): DatabaseNotification
    {
        return $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();
    }
}
