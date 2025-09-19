<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    /**
     * Obtenir toutes les notifications de l'utilisateur
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $type = $request->get('type');
        $unreadOnly = $request->get('unread_only', false);

        $query = Notification::where('user_id', $user->id)
            ->orderBy('created_at', 'desc');

        if ($type && $type !== 'all') {
            $query->where('type', $type);
        }

        if ($unreadOnly) {
            $query->where('read_at', null);
        }

        $notifications = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $notifications
        ]);
    }

    /**
     * Marquer une notification comme lue
     */
    public function markAsRead(Request $request, $notificationId)
    {
        $user = Auth::user();
        
        $notification = Notification::where('id', $notificationId)
            ->where('user_id', $user->id)
            ->first();

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification non trouvée'
            ], 404);
        }

        $notification->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Notification marquée comme lue'
        ]);
    }

    /**
     * Marquer toutes les notifications comme lues
     */
    public function markAllAsRead(Request $request)
    {
        $user = Auth::user();
        $type = $request->get('type');

        $query = Notification::where('user_id', $user->id)
            ->whereNull('read_at');

        if ($type) {
            $query->where('type', $type);
        }

        $updated = $query->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => "{$updated} notifications marquées comme lues"
        ]);
    }

    /**
     * Compter les notifications non lues
     */
    public function countUnread()
    {
        $user = Auth::user();
        
        $counts = Notification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->select('type', DB::raw('count(*) as count'))
            ->groupBy('type')
            ->pluck('count', 'type');

        $totalUnread = $counts->sum();

        return response()->json([
            'success' => true,
            'data' => [
                'total_unread' => $totalUnread,
                'by_type' => $counts->toArray()
            ]
        ]);
    }
}