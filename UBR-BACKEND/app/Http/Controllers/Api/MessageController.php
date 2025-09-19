<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Message;
use App\Models\Like; 

class MessageController extends Controller
{
    public function sendMessage(Request $request)
    {
        $validatedData = $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'content' => 'required|string',
        ]);

        $senderId = $request->user()->id;
        $receiverId = $validatedData['receiver_id'];

        // Vérification du "match" avant d'autoriser l'envoi du message
        $isMatch = Like::where(function($query) use ($senderId, $receiverId) {
            $query->where('liker_id', $senderId)->where('liked_id', $receiverId);
        })->where(function($query) use ($senderId, $receiverId) {
            $query->where('liker_id', $receiverId)->where('liked_id', $senderId);
        })->exists();

        if (!$isMatch) {
            return response()->json(['message' => 'You can only send messages to users you have matched with.'], 403);
        }

        $message = Message::create([
            'sender_id' => $senderId,
            'receiver_id' => $receiverId,
            'content' => $validatedData['content'],
        ]);

        return response()->json(['message' => 'Message sent successfully!', 'data' => $message]);
    }
    
    public function getMessages(Request $request, $other_user_id)
    {
        $currentUserId = $request->user()->id;

        // Récupère les messages entre les deux utilisateurs
        $messages = Message::where(function($query) use ($currentUserId, $other_user_id) {
            $query->where('sender_id', $currentUserId)->where('receiver_id', $other_user_id);
        })->orWhere(function($query) use ($currentUserId, $other_user_id) {
            $query->where('sender_id', $other_user_id)->where('receiver_id', $currentUserId);
        })->orderBy('created_at', 'asc')->get();

        return response()->json($messages);
    }
}