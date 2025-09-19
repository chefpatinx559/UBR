<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LocationController extends Controller
{
    /**
     * Mettre à jour la position de l'utilisateur
     */
    public function updateLocation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'city' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors()
            ], 400);
        }

        $user = Auth::user();
        $profile = $user->profile;

        if (!$profile) {
            return response()->json([
                'success' => false,
                'message' => 'Profil non trouvé'
            ], 404);
        }

        // Mettre à jour les coordonnées GPS
        $profile->update([
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'city' => $request->city ?? $profile->city,
            'country' => $request->country ?? $profile->country,
            'location_updated_at' => now()
        ]);

        // Mettre à jour la dernière activité
        $user->update(['last_active_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Position mise à jour avec succès',
            'data' => [
                'latitude' => $profile->latitude,
                'longitude' => $profile->longitude,
                'city' => $profile->city,
                'country' => $profile->country,
                'updated_at' => $profile->location_updated_at
            ]
        ]);
    }

    /**
     * Obtenir la position de l'utilisateur
     */
    public function getLocation()
    {
        $user = Auth::user();
        $profile = $user->profile;

        if (!$profile || !$profile->latitude || !$profile->longitude) {
            return response()->json([
                'success' => false,
                'message' => 'Position non disponible'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'latitude' => $profile->latitude,
                'longitude' => $profile->longitude,
                'city' => $profile->city,
                'country' => $profile->country,
                'updated_at' => $profile->location_updated_at
            ]
        ]);
    }

    /**
     * Calculer la distance entre l'utilisateur et un autre profil
     */
    public function calculateDistance(Request $request, $userId)
    {
        $user = Auth::user();
        $targetUser = User::with('profile')->findOrFail($userId);

        if (!$user->profile || !$user->profile->latitude || !$user->profile->longitude) {
            return response()->json([
                'success' => false,
                'message' => 'Votre position GPS n\'est pas disponible'
            ], 400);
        }

        if (!$targetUser->profile || !$targetUser->profile->latitude || !$targetUser->profile->longitude) {
            return response()->json([
                'success' => false,
                'message' => 'Position GPS du profil cible non disponible'
            ], 400);
        }

        $distance = $this->calculateDistanceBetweenPoints(
            $user->profile->latitude,
            $user->profile->longitude,
            $targetUser->profile->latitude,
            $targetUser->profile->longitude
        );

        return response()->json([
            'success' => true,
            'data' => [
                'user_id' => $userId,
                'distance_km' => round($distance, 2),
                'distance_miles' => round($distance * 0.621371, 2),
                'user_location' => [
                    'city' => $user->profile->city,
                    'country' => $user->profile->country
                ],
                'target_location' => [
                    'city' => $targetUser->profile->city,
                    'country' => $targetUser->profile->country
                ]
            ]
        ]);
    }

    /**
     * Obtenir les profils à proximité
     */
    public function getNearbyProfiles(Request $request)
    {
        $user = Auth::user();
        $radius = $request->get('radius', 25); // km par défaut
        $limit = $request->get('limit', 20);

        if (!$user->profile || !$user->profile->latitude || !$user->profile->longitude) {
            return response()->json([
                'success' => false,
                'message' => 'Votre position GPS n\'est pas disponible'
            ], 400);
        }

        // Exclure les utilisateurs déjà likés, dislikés ou bloqués
        $excludedUsers = $this->getExcludedUsers($user);

        $query = User::with(['profile', 'passions', 'photos'])
            ->where('id', '!=', $user->id)
            ->whereNotIn('id', $excludedUsers)
            ->whereHas('profile', function($q) use ($user) {
                $q->where('gender', '!=', $user->profile->gender ?? '')
                  ->whereNotNull('latitude')
                  ->whereNotNull('longitude');
            });

        // Filtre par distance
        $query->whereHas('profile', function($q) use ($user, $radius) {
            $q->whereRaw("
                (6371 * acos(cos(radians(?)) 
                * cos(radians(latitude)) 
                * cos(radians(longitude) - radians(?)) 
                + sin(radians(?)) 
                * sin(radians(latitude)))) <= ?
            ", [
                $user->profile->latitude, 
                $user->profile->longitude, 
                $user->profile->latitude, 
                $radius
            ]);
        });

        $results = $query->limit($limit)->get();

        // Ajouter la distance et les informations de compatibilité
        $results = $results->map(function ($profile) use ($user) {
            $distance = $this->calculateDistanceBetweenPoints(
                $user->profile->latitude,
                $user->profile->longitude,
                $profile->profile->latitude,
                $profile->profile->longitude
            );

            return [
                'id' => $profile->id,
                'name' => $profile->name,
                'age' => $profile->profile ? \Carbon\Carbon::parse($profile->profile->birthday)->age : null,
                'city' => $profile->profile->city ?? '',
                'bio' => $profile->profile->bio ?? '',
                'distance_km' => round($distance, 2),
                'primary_photo' => $profile->photos()->where('is_primary', true)->first() ? $profile->photos()->where('is_primary', true)->first()->path : null,
                'passions' => $profile->passions->pluck('name'),
                'denomination' => $profile->profile->denomination ?? '',
                'last_active' => $profile->last_active_at
            ];
        })->sortBy('distance_km')->values();

        return response()->json([
            'success' => true,
            'data' => $results,
            'user_location' => [
                'latitude' => $user->profile->latitude,
                'longitude' => $user->profile->longitude,
                'city' => $user->profile->city
            ],
            'search_radius' => $radius
        ]);
    }

    /**
     * Obtenir les statistiques de géolocalisation
     */
    public function getLocationStats()
    {
        $user = Auth::user();

        if (!$user->profile || !$user->profile->latitude || !$user->profile->longitude) {
            return response()->json([
                'success' => false,
                'message' => 'Position GPS non disponible'
            ], 400);
        }

        // Compter les profils dans différents rayons
        $stats = [];
        $radii = [5, 10, 25, 50, 100]; // km

        foreach ($radii as $radius) {
            $count = User::where('id', '!=', $user->id)
                ->whereHas('profile', function($q) use ($user, $radius) {
                    $q->where('gender', '!=', $user->profile->gender ?? '')
                      ->whereNotNull('latitude')
                      ->whereNotNull('longitude')
                      ->whereRaw("
                          (6371 * acos(cos(radians(?)) 
                          * cos(radians(latitude)) 
                          * cos(radians(longitude) - radians(?)) 
                          + sin(radians(?)) 
                          * sin(radians(latitude)))) <= ?
                      ", [
                          $user->profile->latitude, 
                          $user->profile->longitude, 
                          $user->profile->latitude, 
                          $radius
                      ]);
                })
                ->count();

            $stats[] = [
                'radius_km' => $radius,
                'profiles_count' => $count
            ];
        }

        // Profils les plus proches
        $nearestProfiles = User::with(['profile'])
            ->where('id', '!=', $user->id)
            ->whereHas('profile', function($q) use ($user) {
                $q->where('gender', '!=', $user->profile->gender ?? '')
                  ->whereNotNull('latitude')
                  ->whereNotNull('longitude');
            })
            ->get()
            ->map(function ($profile) use ($user) {
                $distance = $this->calculateDistanceBetweenPoints(
                    $user->profile->latitude,
                    $user->profile->longitude,
                    $profile->profile->latitude,
                    $profile->profile->longitude
                );
                return [
                    'id' => $profile->id,
                    'name' => $profile->name,
                    'distance_km' => round($distance, 2),
                    'city' => $profile->profile->city
                ];
            })
            ->sortBy('distance_km')
            ->take(5)
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'user_location' => [
                    'latitude' => $user->profile->latitude,
                    'longitude' => $user->profile->longitude,
                    'city' => $user->profile->city,
                    'country' => $user->profile->country
                ],
                'profiles_by_radius' => $stats,
                'nearest_profiles' => $nearestProfiles,
                'last_updated' => $user->profile->location_updated_at
            ]
        ]);
    }

    /**
     * Rechercher des villes
     */
    public function searchCities(Request $request)
    {
        $query = $request->get('q', '');
        $limit = $request->get('limit', 10);

        if (empty($query) || strlen($query) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'Terme de recherche trop court (minimum 2 caractères)'
            ], 400);
        }

        // Rechercher dans les profils existants
        $cities = Profile::where('city', 'LIKE', "%{$query}%")
            ->whereNotNull('city')
            ->select('city', 'country')
            ->distinct()
            ->limit($limit)
            ->get()
            ->map(function ($profile) {
                return [
                    'city' => $profile->city,
                    'country' => $profile->country,
                    'full_name' => $profile->city . ', ' . $profile->country
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $cities
        ]);
    }

    /**
     * Obtenir les utilisateurs dans une ville spécifique
     */
    public function getUsersInCity(Request $request)
    {
        $user = Auth::user();
        $city = $request->get('city');
        $country = $request->get('country');

        if (!$city) {
            return response()->json([
                'success' => false,
                'message' => 'Ville requise'
            ], 400);
        }

        // Exclure les utilisateurs déjà likés, dislikés ou bloqués
        $excludedUsers = $this->getExcludedUsers($user);

        $query = User::with(['profile', 'passions', 'photos'])
            ->where('id', '!=', $user->id)
            ->whereNotIn('id', $excludedUsers)
            ->whereHas('profile', function($q) use ($city, $country, $user) {
                $q->where('city', 'LIKE', "%{$city}%")
                  ->where('gender', '!=', $user->profile->gender ?? '');
                
                if ($country) {
                    $q->where('country', 'LIKE', "%{$country}%");
                }
            });

        $results = $query->paginate(20);

        // Ajouter la distance si l'utilisateur a des coordonnées GPS
        if ($user->profile && $user->profile->latitude && $user->profile->longitude) {
            $results->getCollection()->transform(function ($profile) use ($user) {
                if ($profile->profile && $profile->profile->latitude && $profile->profile->longitude) {
                    $distance = $this->calculateDistanceBetweenPoints(
                        $user->profile->latitude,
                        $user->profile->longitude,
                        $profile->profile->latitude,
                        $profile->profile->longitude
                    );
                    $profile->distance_km = round($distance, 2);
                }
                $profile->age = $profile->profile ? \Carbon\Carbon::parse($profile->profile->birthday)->age : null;
                $primaryPhoto = $profile->photos()->where('is_primary', true)->first();
                $profile->primary_photo = $primaryPhoto ? $primaryPhoto->path : null;
                return $profile;
            });
        }

        return response()->json([
            'success' => true,
            'data' => $results,
            'search_criteria' => [
                'city' => $city,
                'country' => $country
            ]
        ]);
    }

    /**
     * Calculer la distance entre deux points GPS (formule de Haversine)
     */
    private function calculateDistanceBetweenPoints($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // Rayon de la Terre en km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }

    /**
     * Obtenir les utilisateurs exclus
     */
    private function getExcludedUsers($user)
    {
        $likedUsers = \App\Models\Like::where('liker_id', $user->id)->pluck('liked_id');
        $blockedUsers = $user->blocks()->pluck('blocked_id');
        $rejectedUsers = $user->rejectedProfiles()->pluck('rejected_user_id');

        return $likedUsers->merge($blockedUsers)->merge($rejectedUsers)->unique();
    }
}
