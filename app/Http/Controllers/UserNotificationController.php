<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserNotificationController extends Controller
{
    public function open(Request $request, Notification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);

        $notification->markAsRead();

        $target = $notification->action_url ?: $notification->external_url;

        if (! $target) {
            return back();
        }

        // Blog notifications historically store the public /blogs/{id} path.
        // Authenticated users should open the dashboard detail route, which also
        // allows the author to view a post that is no longer publicly listed.
        if (preg_match('#^/blogs/(\d+)$#', $target, $matches)) {
            return redirect()->route('blogs.show', ['id' => $matches[1]]);
        }

        // Relative destinations stay inside Mali Setu. Absolute destinations are
        // limited to http(s) URLs created by the notification system.
        if (str_starts_with($target, '/')) {
            return redirect($target);
        }

        if (filter_var($target, FILTER_VALIDATE_URL)
            && in_array(parse_url($target, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return redirect()->away($target);
        }

        return back();
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->unread()
            ->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
