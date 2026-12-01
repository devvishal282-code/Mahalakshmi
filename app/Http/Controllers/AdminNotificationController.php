<?php

namespace App\Http\Controllers;

use App\Models\AdminNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminNotificationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $notifications = AdminNotification::query()
            ->with('product:id,name')
            ->latest('created_at')
            ->latest('id')
            ->paginate(12);

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('admin.notifications.partials.groups', [
                    'notifications' => $notifications->getCollection(),
                ])->render(),
                'next_page_url' => $notifications->nextPageUrl(),
            ]);
        }

        $unreadAdminNotificationCount = AdminNotification::query()
            ->whereNull('read_at')
            ->count();

        return view('admin.notifications.index', compact('notifications', 'unreadAdminNotificationCount'));
    }

    public function show(AdminNotification $notification): RedirectResponse
    {
        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return redirect()->route('admin.notifications.index');
    }

    public function markAllAsRead(): RedirectResponse
    {
        AdminNotification::query()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()
            ->route('admin.notifications.index')
            ->with('status', 'All notifications marked as read.');
    }
}
