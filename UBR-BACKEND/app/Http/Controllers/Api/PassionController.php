<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Passion;
use Illuminate\Http\Request;

class PassionController extends Controller
{
    // Récupère toutes les passions disponibles
    public function index()
    {
        $passions = Passion::all();
        return response()->json($passions);
    }

    // Met à jour les passions de l'utilisateur
    public function update(Request $request)
    {
        $validated = $request->validate([
            'passions' => 'array',
            'passions.*' => 'integer|exists:passions,id',
        ]);

        $user = $request->user();
        $user->passions()->sync($validated['passions']);

        return response()->json(['message' => 'Passions mises à jour avec succès.', 'passions' => $user->passions]);
    }
}