<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class BlockController extends Controller
{
    public function block(Request $request, User $profile)
    {
        $user = $request->user();

        // Vérifie si le profil n'est pas déjà bloqué
        if (!$user->blocks()->where('blocked_id', $profile->id)->exists()) {
            $user->blocks()->attach($profile->id);
            return response()->json(['message' => 'Profil bloqué avec succès.'], 200);
        }

        return response()->json(['message' => 'Ce profil est déjà bloqué.'], 409);
    }

    public function unblock(Request $request, User $profile)
    {
        $user = $request->user();

        // Détache la relation de blocage
        $user->blocks()->detach($profile->id);

        return response()->json(['message' => 'Profil débloqué avec succès.'], 200);
    }

    public function index(Request $request)
    {
        $blockedUsers = $request->user()->blocks;

        return response()->json($blockedUsers);
    }
}