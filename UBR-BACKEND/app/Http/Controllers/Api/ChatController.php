<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\User;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    /**
     * Obtenir les conversations de l'utilisateur
     */
    public function getConversations(Request $request)
    {
        $user = Auth::user();
        
        $conversations = DB::table('messages')
            ->select([
                DB::raw('CASE 
                    WHEN sender_id = ? THEN receiver_id 
                    ELSE sender_id 
                END as other_user_id'),
                DB::raw('MAX(created_at) as last_message_at'),
                DB::raw('COUNT(CASE WHEN receiver_id = ? AND read_at IS NULL THEN 1 END) as unread_count')
            ])
            ->where(function($query) use ($user) {
                $query->where('sender_id', $user->id)
                      ->orWhere('receiver_id', $user->id);
            })
            ->setBindings([$user->id, $user->id, $user->id, $user->id])
            ->groupBy('other_user_id')
            ->orderBy('last_message_at', 'desc')
            ->get();

        // Ajouter les informations des utilisateurs
        $conversations = $conversations->map(function ($conversation) use ($user) {
            $otherUser = User::with(['profile', 'photos'])->find($conversation->other_user_id);
            
            if (!$otherUser) {
                return null;
            }

            // Récupérer le dernier message
            $lastMessage = Message::where(function($query) use ($user, $conversation) {
                $query->where('sender_id', $user->id)
                      ->where('receiver_id', $conversation->other_user_id)
                      ->orWhere('sender_id', $conversation->other_user_id)
                      ->where('receiver_id', $user->id);
            })
            ->orderBy('created_at', 'desc')
            ->first();

            $primaryPhoto = $otherUser->photos()->where('is_primary', true)->first();

            return [
                'conversation_id' => $conversation->other_user_id,
                'other_user' => [
                    'id' => $otherUser->id,
                    'name' => $otherUser->name,
                    'age' => $otherUser->profile ? \Carbon\Carbon::parse($otherUser->profile->birthday)->age : null,
                    'city' => $otherUser->profile->city ?? '',
                    'photo' => $primaryPhoto ? $primaryPhoto->path : null,
                    'is_online' => $otherUser->last_active_at && $otherUser->last_active_at->isAfter(now()->subMinutes(15))
                ],
                'last_message' => $lastMessage ? [
                    'id' => $lastMessage->id,
                    'content' => $lastMessage->content,
                    'sender_id' => $lastMessage->sender_id,
                    'is_from_me' => $lastMessage->sender_id === $user->id,
                    'created_at' => $lastMessage->created_at,
                    'read_at' => $lastMessage->read_at
                ] : null,
                'unread_count' => $conversation->unread_count,
                'last_message_at' => $conversation->last_message_at
            ];
        })->filter();

        return response()->json([
            'success' => true,
            'data' => $conversations->values()
        ]);
    }

    /**
     * Obtenir les messages d'une conversation
     */
    public function getMessages(Request $request, $otherUserId)
    {
        $user = Auth::user();
        
        // Vérifier que l'utilisateur peut accéder à cette conversation
        $canAccess = Message::where(function($query) use ($user, $otherUserId) {
            $query->where('sender_id', $user->id)
                  ->where('receiver_id', $otherUserId)
                  ->orWhere('sender_id', $otherUserId)
                  ->where('receiver_id', $user->id);
        })->exists();

        if (!$canAccess) {
            return response()->json([
                'success' => false,
                'message' => 'Conversation non trouvée'
            ], 404);
        }

        $messages = Message::where(function($query) use ($user, $otherUserId) {
            $query->where('sender_id', $user->id)
                  ->where('receiver_id', $otherUserId)
                  ->orWhere('sender_id', $otherUserId)
                  ->where('receiver_id', $user->id);
        })
        ->orderBy('created_at', 'asc')
        ->paginate(50);

        // Marquer les messages comme lus
        Message::where('sender_id', $otherUserId)
            ->where('receiver_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'data' => $messages
        ]);
    }

    /**
     * Envoyer un message
     */
    public function sendMessage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'receiver_id' => 'required|exists:users,id',
            'content' => 'required|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors()
            ], 400);
        }

        $user = Auth::user();
        $receiverId = $request->receiver_id;

        // Vérifier que l'utilisateur peut envoyer un message
        if (!$this->canSendMessage($user, $receiverId)) {
            return response()->json([
                'success' => false,
                'message' => 'Vous ne pouvez pas envoyer de message à cet utilisateur'
            ], 403);
        }

        $message = Message::create([
            'sender_id' => $user->id,
            'receiver_id' => $receiverId,
            'content' => $request->content,
            'read_at' => null
        ]);

        // Envoyer une notification au destinataire
        $this->sendMessageNotification($receiverId, $user->id, $request->content);

        return response()->json([
            'success' => true,
            'message' => 'Message envoyé',
            'data' => $message
        ]);
    }

    /**
     * Marquer un message comme lu
     */
    public function markAsRead(Request $request, $messageId)
    {
        $user = Auth::user();
        
        $message = Message::where('id', $messageId)
            ->where('receiver_id', $user->id)
            ->first();

        if (!$message) {
            return response()->json([
                'success' => false,
                'message' => 'Message non trouvé'
            ], 404);
        }

        $message->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Message marqué comme lu'
        ]);
    }

    /**
     * Marquer tous les messages d'une conversation comme lus
     */
    public function markConversationAsRead(Request $request, $otherUserId)
    {
        $user = Auth::user();
        
        $updated = Message::where('sender_id', $otherUserId)
            ->where('receiver_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => "{$updated} messages marqués comme lus"
        ]);
    }

    /**
     * Supprimer un message
     */
    public function deleteMessage(Request $request, $messageId)
    {
        $user = Auth::user();
        
        $message = Message::where('id', $messageId)
            ->where('sender_id', $user->id) // Seul l'expéditeur peut supprimer
            ->first();

        if (!$message) {
            return response()->json([
                'success' => false,
                'message' => 'Message non trouvé'
            ], 404);
        }

        $message->delete();

        return response()->json([
            'success' => true,
            'message' => 'Message supprimé'
        ]);
    }

    /**
     * Obtenir les statistiques de messagerie
     */
    public function getStats()
    {
        $user = Auth::user();
        
        $stats = [
            'total_conversations' => DB::table('messages')
                ->where(function($query) use ($user) {
                    $query->where('sender_id', $user->id)
                          ->orWhere('receiver_id', $user->id);
                })
                ->distinct()
                ->count(DB::raw('CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END')),
            
            'unread_messages' => Message::where('receiver_id', $user->id)
                ->whereNull('read_at')
                ->count(),
            
            'messages_sent_today' => Message::where('sender_id', $user->id)
                ->whereDate('created_at', today())
                ->count(),
            
            'messages_received_today' => Message::where('receiver_id', $user->id)
                ->whereDate('created_at', today())
                ->count(),
            
            'total_messages_sent' => Message::where('sender_id', $user->id)->count(),
            
            'total_messages_received' => Message::where('receiver_id', $user->id)->count()
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Rechercher dans les messages
     */
    public function searchMessages(Request $request)
    {
        $user = Auth::user();
        $query = $request->get('q', '');
        $conversationId = $request->get('conversation_id');

        if (empty($query)) {
            return response()->json([
                'success' => false,
                'message' => 'Terme de recherche requis'
            ], 400);
        }

        $messagesQuery = Message::where(function($q) use ($user) {
            $q->where('sender_id', $user->id)
              ->orWhere('receiver_id', $user->id);
        })
        ->where('content', 'LIKE', "%{$query}%");

        // Filtrer par conversation si spécifié
        if ($conversationId) {
            $messagesQuery->where(function($q) use ($user, $conversationId) {
                $q->where('sender_id', $user->id)
                  ->where('receiver_id', $conversationId)
                  ->orWhere('sender_id', $conversationId)
                  ->where('receiver_id', $user->id);
            });
        }

        $messages = $messagesQuery->with(['sender', 'receiver'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $messages
        ]);
    }

    /**
     * Vérifier si l'utilisateur peut envoyer un message
     */
    private function canSendMessage($user, $receiverId)
    {
        // Vérifier si les utilisateurs sont matchés
        $isMatched = DB::table('likes as l1')
            ->join('likes as l2', function($join) {
                $join->on('l1.liker_id', '=', 'l2.liked_id')
                     ->on('l1.liked_id', '=', 'l2.liker_id');
            })
            ->where('l1.liker_id', $user->id)
            ->where('l1.liked_id', $receiverId)
            ->exists();

        if (!$isMatched) {
            return false;
        }

        // Vérifier si l'utilisateur n'est pas bloqué
        $isBlocked = $user->blocks()->where('blocked_id', $receiverId)->exists();
        if ($isBlocked) {
            return false;
        }

        // Vérifier si l'utilisateur n'a pas été rejeté
        $isRejected = $user->rejectedProfiles()->where('rejected_user_id', $receiverId)->exists();
        if ($isRejected) {
            return false;
        }

        return true;
    }

    /**
     * Envoyer une notification de message
     */
    private function sendMessageNotification($receiverId, $senderId, $messageContent)
    {
        $receiver = User::find($receiverId);
        $sender = User::find($senderId);

        if (!$receiver || !$sender) {
            return;
        }

        // Créer une notification
        \App\Models\Notification::create([
            'user_id' => $receiverId,
            'type' => 'message',
            'title' => 'Nouveau message',
            'message' => "{$sender->name}: " . substr($messageContent, 0, 50) . "...",
            'data' => json_encode([
                'sender_id' => $senderId,
                'sender_name' => $sender->name,
                'message_preview' => $messageContent
            ]),
            'read_at' => null
        ]);

        // Ici on pourrait ajouter l'envoi de push notification
    }
}
