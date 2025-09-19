<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function createOrUpdate(Request $request)
    {
        $validatedData = $request->validate([
            // Informations personnelles
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'birthdate' => 'nullable|date|before:today',
            'gender' => 'nullable|string|in:male,female',
            'city' => 'nullable|string|max:255',
            'profession' => 'nullable|string|max:255',
            'education' => 'nullable|string|max:255',
            
            // Informations spirituelles
            'denomination' => 'nullable|string|max:255',
            'practice' => 'nullable|string|max:255',
            'church' => 'nullable|string|max:255',
            'conversion' => 'nullable|string|max:255',
            
            // À propos
            'about' => 'nullable|string|max:500',
            'looking_for' => 'nullable|string|max:500',
            'interests' => 'nullable|array',
            'interests.*' => 'string|max:255',
            
            // Préférences de recherche
            'age_min' => 'nullable|integer|min:18|max:99',
            'age_max' => 'nullable|integer|min:18|max:99',
            'distance' => 'nullable|integer|min:5|max:500',
            'preferred_denomination' => 'nullable|string|max:255',
            'spiritual_level' => 'nullable|string|max:255',
            
            // Paramètres de confidentialité
            'profile_visible' => 'nullable|boolean',
            'match_notifications' => 'nullable|boolean',
            'non_match_messages' => 'nullable|boolean',
        ]);

        $user = $request->user();

        // Mettre à jour les champs de base de l'utilisateur
        $userData = [];
        if (isset($validatedData['first_name'])) $userData['first_name'] = $validatedData['first_name'];
        if (isset($validatedData['last_name'])) $userData['last_name'] = $validatedData['last_name'];
        if (isset($validatedData['birthdate'])) {
            $userData['birthday'] = $validatedData['birthdate'];
            $userData['age'] = \Carbon\Carbon::parse($validatedData['birthdate'])->age;
        }
        if (isset($validatedData['gender'])) $userData['gender'] = $validatedData['gender'];
        if (isset($validatedData['city'])) $userData['city'] = $validatedData['city'];
        if (isset($validatedData['profession'])) $userData['profession'] = $validatedData['profession'];
        if (isset($validatedData['education'])) $userData['education_level'] = $validatedData['education'];
        if (isset($validatedData['denomination'])) $userData['denomination'] = $validatedData['denomination'];
        if (isset($validatedData['church'])) $userData['church_engagement'] = $validatedData['church'];
        if (isset($validatedData['conversion'])) $userData['conversion_years'] = $validatedData['conversion'];
        if (isset($validatedData['about'])) $userData['description'] = $validatedData['about'];

        if (!empty($userData)) {
            $user->update($userData);
        }

        // Créer ou mettre à jour le profil détaillé
        $profile = $user->profile;
        if (!$profile) {
            $profile = $user->profile()->create([]);
        }

        $profileData = [];
        if (isset($validatedData['practice'])) $profileData['practice_frequency'] = $validatedData['practice'];
        if (isset($validatedData['looking_for'])) $profileData['seeking'] = $validatedData['looking_for'];
        if (isset($validatedData['age_min'])) $profileData['preferred_min_age'] = $validatedData['age_min'];
        if (isset($validatedData['age_max'])) $profileData['preferred_max_age'] = $validatedData['age_max'];
        if (isset($validatedData['distance'])) $profileData['max_distance'] = $validatedData['distance'];
        if (isset($validatedData['preferred_denomination'])) $profileData['preferred_denomination'] = $validatedData['preferred_denomination'];
        if (isset($validatedData['spiritual_level'])) $profileData['spiritual_level'] = $validatedData['spiritual_level'];
        if (isset($validatedData['profile_visible'])) $profileData['profile_visible'] = $validatedData['profile_visible'];
        if (isset($validatedData['match_notifications'])) $profileData['match_notifications'] = $validatedData['match_notifications'];
        if (isset($validatedData['non_match_messages'])) $profileData['message_notifications'] = $validatedData['non_match_messages'];

        if (!empty($profileData)) {
            $profile->update($profileData);
        }

        // Gérer les passions/intérêts
        if (isset($validatedData['interests'])) {
            $user->passions()->sync($validatedData['interests']);
        }

        return response()->json([
            'message' => 'Profil mis à jour avec succès !',
            'profile' => $user->load(['photos', 'profile', 'passions']),
        ]);
    }

    public function index(Request $request)
    {
        $profiles = User::where('id', '!=', $request->user()->id)
                      ->with('photos')
                      ->get();

        return response()->json($profiles);
    }
    
    public function show(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => $user->load(['photos', 'profile']),
            'completion_percentage' => 85,
            'stats' => [
                'profiles_visited' => 247,
                'likes_sent' => 89,
                'matches_obtained' => 23,
                'messages_exchanged' => 156,
                'days_active' => 45,
            ]
        ]);
    }
    public function getStats(Request $request)
{
    $user = $request->user();

    // Calcul du nombre de likes envoyés
    $likesSent = $user->likes()->count();

    // Calcul du nombre de matchs
    // On va compter les likes mutuels
    $matchesObtained = $user->likes()
                            ->whereHas('likes', function ($query) use ($user) {
                                $query->where('users.id', $user->id);
                            })
                            ->count();

    // Le reste des statistiques est un peu plus complexe et demande une logique
    // que nous n'avons pas encore implémentée. On va les garder statiques pour l'instant.
    $profilesVisited = 0;
    $messagesExchanged = 0;

    return response()->json([
        'profiles_visited' => $profilesVisited,
        'likes_sent' => $likesSent,
        'matches_obtained' => $matchesObtained,
        'messages_exchanged' => $messagesExchanged,
        'days_active' => now()->diffInDays($user->created_at),
    ]);
}

    public function search(Request $request)
{
    $query = User::where('id', '!=', $request->user()->id)
                 ->with('photos');

    // Filtrer par âge
    if ($request->has('age_min') && $request->has('age_max')) {
        $ageMin = $request->input('age_min');
        $ageMax = $request->input('age_max');
        $query->whereBetween('age', [$ageMin, $ageMax]);
    }

    // Filtrer par ville
    if ($request->has('city')) {
        $city = $request->input('city');
        $query->where('location', 'like', '%' . $city . '%');
    }

    // Filtrer par dénomination
    if ($request->has('denomination')) {
        $denomination = $request->input('denomination');
        $query->where('denomination', $denomination);
    }

    // Récupérer le nombre total de profils trouvés
    $totalProfilesFound = $query->count();

    // Récupérer les profils filtrés
    $profiles = $query->get();

    return response()->json([
        'total_profiles_found' => $totalProfilesFound,
        'profiles' => $profiles,
    ]);
}
    public function reject(Request $request, User $profile)
{
    $user = $request->user();

    // Vérifie si le profil n'a pas déjà été rejeté
    if (!$user->rejectedProfiles()->where('rejected_user_id', $profile->id)->exists()) {
        $user->rejectedProfiles()->attach($profile->id);
        return response()->json(['message' => 'Profil rejeté avec succès.'], 200);
    }

    return response()->json(['message' => 'Ce profil a déjà été rejeté.'], 409);
}

    public function showU(Request $request)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json(['error' => 'Utilisateur non trouvé'], 404);
            }
            
            // Charger les relations de manière sécurisée
            $user->load(['photos', 'profile', 'passions']);
            
            // Calculer le pourcentage de complétude du profil
            $completionPercentage = $this->calculateProfileCompletion($user);
            
            return response()->json([
                'user' => $user,
                'completion_percentage' => $completionPercentage,
                'stats' => $this->getUserStats($user)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors du chargement du profil',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Calcule le pourcentage de complétude du profil
     */
    private function calculateProfileCompletion($user)
    {
        try {
            $fields = [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'birthday' => $user->birthday,
                'gender' => $user->gender,
                'city' => $user->city,
                'profession' => $user->profession,
                'denomination' => $user->denomination,
                'description' => $user->description,
                'photos' => $user->photos ? $user->photos->count() > 0 : false,
            ];
            
            $completedFields = array_filter($fields, function($value) {
                return !empty($value);
            });
            
            return round((count($completedFields) / count($fields)) * 100);
        } catch (\Exception $e) {
            // En cas d'erreur, retourner 0%
            return 0;
        }
    }
    
    /**
     * Récupère les statistiques de l'utilisateur
     */
    private function getUserStats($user)
    {
        return [
            'profiles_visited' => 0, // À implémenter
            'likes_sent' => $user->likes()->count(),
            'matches_obtained' => $this->getMatchesCount($user),
            'messages_exchanged' => $user->messages()->count() + $user->receivedMessages()->count(),
            'days_active' => now()->diffInDays($user->created_at),
        ];
    }
    
    /**
     * Calcule le nombre de matches
     */
    private function getMatchesCount($user)
    {
        return $user->likes()
            ->whereHas('likes', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            })
            ->count();
    }
}