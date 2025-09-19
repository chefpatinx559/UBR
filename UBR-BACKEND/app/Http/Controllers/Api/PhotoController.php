<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Photo;

class PhotoController extends Controller
{
    public function upload(Request $request)
    {
        $validatedData = $request->validate([
            'photo' => 'required|image|max:2048', // 2MB max
        ]);

        $path = $request->file('photo')->store('photos', 'public');

        $photo = Photo::create([
            'user_id' => $request->user()->id,
            'path' => $path,
        ]);

        return response()->json(['message' => 'Photo uploaded successfully!', 'photo' => $photo]);
    }
    public function index(Request $request)
    {
        $photos = $request->user()->photos;

        return response()->json($photos);
    }
    public function destroy(Request $request, Photo $photo)
{
    // On vérifie que la photo appartient bien à l'utilisateur
    if ($request->user()->id !== $photo->user_id) {
        return response()->json(['message' => 'Non autorisé.'], 403);
    }

    Storage::disk('public')->delete($photo->path);
    $photo->delete();

    return response()->json(['message' => 'Photo supprimée avec succès.']);
}
}