<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Notifications\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class NotificationController extends Controller
{
    /**
     * GET /notifications?category=courses|consults|community|referral|general&filter=unread&page=1
     * category na ho = "All" tab.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = $request->query('filter') === 'unread' ? $user->unreadNotifications() : $user->notifications();

        // notifications.type = "{category}.{kind}" (AppNotification / ForumReplyNotification::databaseType)
        if (in_array($request->query('category'), AppNotification::CATEGORIES, true)) {
            $query->where('type', 'like', $request->query('category') . '.%');
        }

        $page = $query->paginate(min(max((int) $request->query('per_page', 20), 1), 50));

        return response()->json([
            'status'       => true,
            'data'         => $page->getCollection()->map(fn ($n) => [
                'id'         => $n->id,
                'category'   => explode('.', $n->type)[0] ?? 'general',
                ...$n->data,
                'is_read'    => $n->read_at !== null,
                'read_at'    => $n->read_at,
                'created_at' => $n->created_at,
            ]),
            'unread_count' => $user->unreadNotifications()->count(),
            'pagination'   => [
                'current_page' => $page->currentPage(),
                'last_page'    => $page->lastPage(),
                'per_page'     => $page->perPage(),
                'total'        => $page->total(),
            ],
        ]);
    }

    /** GET /notifications/unread-count (app badge ke liye) */
    public function unreadCount(Request $request)
    {
        return response()->json(['status' => true, 'unread_count' => $request->user()->unreadNotifications()->count()]);
    }

    /** POST /notifications/{id}/read */
    public function markRead(Request $request, string $id)
    {
        $request->user()->notifications()->whereKey($id)->firstOrFail()->markAsRead();

        return response()->json(['status' => true]);
    }

    /** POST /notifications/read-all */
    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['status' => true]);
    }

    /** DELETE /notifications/{id} */
    public function destroy(Request $request, string $id)
    {
        $request->user()->notifications()->whereKey($id)->delete();

        return response()->json(['status' => true]);
    }

    /**
     * POST /device-token {token, platform: android|ios}
     * App login ke baad aur jab bhi FCM token refresh ho, call kare.
     */
    public function storeDeviceToken(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token'    => 'required|string|max:512',
            'platform' => 'nullable|in:android,ios',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
        }

        // Same device par doosra user login kare to token naye user ka ho jaye
        DeviceToken::updateOrCreate(
            ['token' => $request->token],
            ['user_id' => $request->user()->id, 'platform' => $request->platform]
        );

        return response()->json(['status' => true, 'message' => 'Device token saved.']);
    }

    /** DELETE /device-token {token}: logout se pehle call karein */
    public function destroyDeviceToken(Request $request)
    {
        $validator = Validator::make($request->all(), ['token' => 'required|string']);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
        }

        DeviceToken::where('token', $request->token)->where('user_id', $request->user()->id)->delete();

        return response()->json(['status' => true, 'message' => 'Device token removed.']);
    }
}
