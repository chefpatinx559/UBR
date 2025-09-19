<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Like;
use App\Models\Profile;
use App\Models\Notification;
use App\Models\User;

class LikeController extends Controller
{
public function like(Request $request, User $profile)
{
    $user = $request->user();
    $user->likes()->attach($profile->id);

    if ($profile->likes()->where('liked_user_id', $user->id)->exists()) {
        Notification::create([
            'user_id' => $user->id,
            'message' => 'C\'est un match avec ' . $profile->name . ' !',
        ]);
        Notification::create([
            'user_id' => $profile->id,
            'message' => 'C\'est un match avec ' . $user->name . ' !',
        ]);

        return response()->json(['message' => 'C\'est un match !', 'profile' => $profile]);
    }

    return response()->json(['message' => 'Profil aimé avec succès.']);
}
public function getProfilesToLike(Request $request)
{
    $user = $request->user();

    // Récupère les IDs des utilisateurs déjà likés par l'utilisateur connecté
    $likedUserIds = $user->likes()->pluck('liked_id');

    // Récupère les profils des autres utilisateurs qui n'ont pas encore été likés
    $profiles = Profile::with('user')
        ->where('user_id', '!=', $user->id)
        ->whereNotIn('user_id', $likedUserIds)
        ->inRandomOrder()
        ->limit(10) // Limite le nombre de profils à afficher
        ->get();

    return response()->json($profiles);
}
    
}