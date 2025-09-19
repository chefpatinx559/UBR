<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    /**
     * Recherche avancée de profils avec filtres
     */
    public function advancedSearch(Request $request)
    {
        $user = Auth::user();
        $query = User::with(['profile', 'passions', 'photos']);

        // Exclure l'utilisateur connecté
        $query->where('id', '!=', $user->id);

        // Exclure les utilisateurs déjà likés, dislikés ou bloqués
        $excludedUsers = $this->getExcludedUsers($user);
        if (!empty($excludedUsers)) {
            $query->whereNotIn('id', $excludedUsers);
        }

        // Filtre par genre (opposé à l'utilisateur connecté)
        if ($user->profile && $user->profile->gender) {
            $query->whereHas('profile', function($q) use ($user) {
                $q->where('gender', '!=', $user->profile->gender);
            });
        }

        // Filtres de recherche
        $this->applyFilters($query, $request);

        // Tri
        $sortBy = $request->get('sort_by', 'compatibility');
        $this->applySorting($query, $sortBy);

        // Pagination
        $perPage = $request->get('per_page', 20);
        $results = $query->paginate($perPage);

        // Ajouter les scores de compatibilité
        $results->getCollection()->transform(function ($profile) use ($user) {
            $compatibilityScore = $this->calculateCompatibility($user, $profile);
            $profile->compatibility_score = $compatibilityScore;
            $profile->compatibility_percentage = round($compatibilityScore * 100);
            $profile->age = $profile->profile ? \Carbon\Carbon::parse($profile->profile->birthday)->age : null;
            $profile->primary_photo = $profile->photos()->where('is_primary', true)->first() ? $profile->photos()->where('is_primary', true)->first()->path : null;
            return $profile;
        });

        return response()->json([
            'success' => true,
            'data' => $results
        ]);
    }

    /**
     * Recherche de profils à proximité
     */
    public function nearbyProfiles(Request $request)
    {
        $user = Auth::user();
        $radius = $request->get('radius', 25); // km par défaut
        $latitude = $request->get('latitude');
        $longitude = $request->get('longitude');

        if (!$latitude || !$longitude) {
            return response()->json([
                'success' => false,
                'message' => 'Coordonnées GPS requises'
            ], 400);
        }

        // Exclure les utilisateurs déjà likés, dislikés ou bloqués
        $excludedUsers = $this->getExcludedUsers($user);

        $query = User::with(['profile', 'passions', 'photos'])
            ->where('id', '!=', $user->id)
            ->whereNotIn('id', $excludedUsers)
            ->whereHas('profile', function($q) use ($user) {
                $q->where('gender', '!=', $user->profile->gender ?? '');
            });

        // Filtre par distance (si les coordonnées sont disponibles)
        if ($latitude && $longitude) {
            $query->whereHas('profile', function($q) use ($latitude, $longitude, $radius) {
                $q->whereRaw("
                    (6371 * acos(cos(radians(?)) 
                    * cos(radians(latitude)) 
                    * cos(radians(longitude) - radians(?)) 
                    + sin(radians(?)) 
                    * sin(radians(latitude)))) <= ?
                ", [$latitude, $longitude, $latitude, $radius]);
            });
        }

        $results = $query->paginate(20);

        // Ajouter la distance et le score de compatibilité
        $results->getCollection()->transform(function ($profile) use ($user, $latitude, $longitude) {
            $compatibilityScore = $this->calculateCompatibility($user, $profile);
            $profile->compatibility_score = $compatibilityScore;
            $profile->compatibility_percentage = round($compatibilityScore * 100);
            $profile->age = $profile->profile ? \Carbon\Carbon::parse($profile->profile->birthday)->age : null;
            $profile->primary_photo = $profile->photos()->where('is_primary', true)->first() ? $profile->photos()->where('is_primary', true)->first()->path : null;
            
            // Calculer la distance
            if ($profile->profile && $profile->profile->latitude && $profile->profile->longitude) {
                $profile->distance = $this->calculateDistance(
                    $latitude, $longitude,
                    $profile->profile->latitude, $profile->profile->longitude
                );
            }
            
            return $profile;
        });

        return response()->json([
            'success' => true,
            'data' => $results
        ]);
    }

    /**
     * Obtenir les profils recommandés
     */
    public function getRecommended(Request $request)
    {
        $user = Auth::user();
        $limit = $request->get('limit', 10);

        // Exclure les utilisateurs déjà likés, dislikés ou bloqués
        $excludedUsers = $this->getExcludedUsers($user);

        $query = User::with(['profile', 'passions', 'photos'])
            ->where('id', '!=', $user->id)
            ->whereNotIn('id', $excludedUsers)
            ->whereHas('profile', function($q) use ($user) {
                $q->where('gender', '!=', $user->profile->gender ?? '');
            });

        // Appliquer les préférences de l'utilisateur
        $this->applyUserPreferences($query, $user);

        $results = $query->limit($limit)->get();

        // Calculer les scores de compatibilité et trier
        $results = $results->map(function ($profile) use ($user) {
            $compatibilityScore = $this->calculateCompatibility($user, $profile);
            return [
                'id' => $profile->id,
                'name' => $profile->name,
                'age' => $profile->profile ? \Carbon\Carbon::parse($profile->profile->birthday)->age : null,
                'city' => $profile->profile->city ?? '',
                'bio' => $profile->profile->bio ?? '',
                'compatibility_score' => $compatibilityScore,
                'compatibility_percentage' => round($compatibilityScore * 100),
                'primary_photo' => $profile->photos()->where('is_primary', true)->first() ? $profile->photos()->where('is_primary', true)->first()->path : null,
                'passions' => $profile->passions->pluck('name'),
                'denomination' => $profile->profile->denomination ?? '',
                'last_active' => $profile->last_active_at
            ];
        })->sortByDesc('compatibility_score')->values();

        return response()->json([
            'success' => true,
            'data' => $results
        ]);
    }

    /**
     * Recherche simple par nom ou ville
     */
    public function simpleSearch(Request $request)
    {
        $user = Auth::user();
        $searchTerm = $request->get('q', '');
        $searchType = $request->get('type', 'all'); // all, name, city

        if (empty($searchTerm)) {
            return response()->json([
                'success' => false,
                'message' => 'Terme de recherche requis'
            ], 400);
        }

        $query = User::with(['profile', 'passions', 'photos'])
            ->where('id', '!=', $user->id)
            ->whereHas('profile', function($q) use ($user) {
                $q->where('gender', '!=', $user->profile->gender ?? '');
            });

        // Exclure les utilisateurs déjà likés, dislikés ou bloqués
        $excludedUsers = $this->getExcludedUsers($user);
        if (!empty($excludedUsers)) {
            $query->whereNotIn('id', $excludedUsers);
        }

        // Appliquer la recherche
        if ($searchType === 'name' || $searchType === 'all') {
            $query->where('name', 'LIKE', "%{$searchTerm}%");
        }

        if ($searchType === 'city' || $searchType === 'all') {
            $query->orWhereHas('profile', function($q) use ($searchTerm) {
                $q->where('city', 'LIKE', "%{$searchTerm}%");
            });
        }

        $results = $query->paginate(20);

        // Ajouter les scores de compatibilité
        $results->getCollection()->transform(function ($profile) use ($user) {
            $compatibilityScore = $this->calculateCompatibility($user, $profile);
            $profile->compatibility_score = $compatibilityScore;
            $profile->compatibility_percentage = round($compatibilityScore * 100);
            $profile->age = $profile->profile ? \Carbon\Carbon::parse($profile->profile->birthday)->age : null;
            $profile->primary_photo = $profile->photos()->where('is_primary', true)->first() ? $profile->photos()->where('is_primary', true)->first()->path : null;
            return $profile;
        });

        return response()->json([
            'success' => true,
            'data' => $results
        ]);
    }

    /**
     * Appliquer les filtres de recherche
     */
    private function applyFilters($query, Request $request)
    {
        // Filtre par âge
        if ($request->has('min_age') || $request->has('max_age')) {
            $query->whereHas('profile', function($q) use ($request) {
                if ($request->has('min_age')) {
                    $minDate = now()->subYears($request->get('min_age'))->format('Y-m-d');
                    $q->where('birthday', '<=', $minDate);
                }
                if ($request->has('max_age')) {
                    $maxDate = now()->subYears($request->get('max_age'))->format('Y-m-d');
                    $q->where('birthday', '>=', $maxDate);
                }
            });
        }

        // Filtre par ville
        if ($request->has('city')) {
            $query->whereHas('profile', function($q) use ($request) {
                $q->where('city', 'LIKE', "%{$request->get('city')}%");
            });
        }

        // Filtre par dénomination
        if ($request->has('denomination')) {
            $query->whereHas('profile', function($q) use ($request) {
                $q->where('denomination', $request->get('denomination'));
            });
        }

        // Filtre par niveau d'éducation
        if ($request->has('education_level')) {
            $query->whereHas('profile', function($q) use ($request) {
                $q->where('education_level', $request->get('education_level'));
            });
        }

        // Filtre par passions
        if ($request->has('passions')) {
            $passions = is_array($request->get('passions')) ? $request->get('passions') : [$request->get('passions')];
            $query->whereHas('passions', function($q) use ($passions) {
                $q->whereIn('passion_id', $passions);
            });
        }

        // Filtre par engagement spirituel
        if ($request->has('spiritual_engagement')) {
            $query->whereHas('profile', function($q) use ($request) {
                $q->where('church_engagement', $request->get('spiritual_engagement'));
            });
        }

        // Filtre par statut de vérification
        if ($request->has('verified_only')) {
            $query->where('profile_verified', true);
        }

        // Filtre par utilisateurs en ligne
        if ($request->has('online_only')) {
            $query->where('last_active_at', '>=', now()->subMinutes(15));
        }
    }

    /**
     * Appliquer le tri
     */
    private function applySorting($query, $sortBy)
    {
        switch ($sortBy) {
            case 'age':
                $query->join('profiles', 'users.id', '=', 'profiles.user_id')
                      ->orderBy('profiles.birthday', 'desc');
                break;
            case 'distance':
                // Nécessite des coordonnées GPS
                break;
            case 'recent':
                $query->orderBy('last_active_at', 'desc');
                break;
            case 'compatibility':
            default:
                // Le tri par compatibilité sera fait après récupération des données
                $query->orderBy('created_at', 'desc');
                break;
        }
    }

    /**
     * Appliquer les préférences de l'utilisateur
     */
    private function applyUserPreferences($query, $user)
    {
        if (!$user->profile) return;

        // Âge préféré
        if ($user->profile->preferred_min_age || $user->profile->preferred_max_age) {
            $query->whereHas('profile', function($q) use ($user) {
                if ($user->profile->preferred_min_age) {
                    $minDate = now()->subYears($user->profile->preferred_min_age)->format('Y-m-d');
                    $q->where('birthday', '<=', $minDate);
                }
                if ($user->profile->preferred_max_age) {
                    $maxDate = now()->subYears($user->profile->preferred_max_age)->format('Y-m-d');
                    $q->where('birthday', '>=', $maxDate);
                }
            });
        }

        // Dénomination préférée
        if ($user->profile->preferred_denomination) {
            $query->whereHas('profile', function($q) use ($user) {
                $q->where('denomination', $user->profile->preferred_denomination);
            });
        }

        // Distance maximale
        if ($user->profile->max_distance && $user->profile->latitude && $user->profile->longitude) {
            $query->whereHas('profile', function($q) use ($user) {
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
                    $user->profile->max_distance
                ]);
            });
        }
    }

    /**
     * Calculer la compatibilité entre deux utilisateurs
     */
    private function calculateCompatibility($user1, $user2)
    {
        $score = 0;
        $factors = 0;

        // Facteur âge
        if ($user1->profile && $user2->profile) {
            $age1 = \Carbon\Carbon::parse($user1->profile->birthday)->age;
            $age2 = \Carbon\Carbon::parse($user2->profile->birthday)->age;
            $ageDiff = abs($age1 - $age2);
            
            if ($ageDiff <= 2) {
                $score += 0.2;
            } elseif ($ageDiff <= 5) {
                $score += 0.15;
            } elseif ($ageDiff <= 10) {
                $score += 0.1;
            }
            $factors++;
        }

        // Facteur dénomination
        if ($user1->profile && $user2->profile && 
            $user1->profile->denomination && $user2->profile->denomination) {
            if ($user1->profile->denomination === $user2->profile->denomination) {
                $score += 0.3;
            }
            $factors++;
        }

        // Facteur passions communes
        $passions1 = $user1->passions->pluck('id')->toArray();
        $passions2 = $user2->passions->pluck('id')->toArray();
        $commonPassions = count(array_intersect($passions1, $passions2));
        $totalPassions = count(array_unique(array_merge($passions1, $passions2)));
        
        if ($totalPassions > 0) {
            $passionScore = $commonPassions / $totalPassions;
            $score += $passionScore * 0.25;
        }
        $factors++;

        // Facteur localisation
        if ($user1->profile && $user2->profile && 
            $user1->profile->city && $user2->profile->city) {
            if ($user1->profile->city === $user2->profile->city) {
                $score += 0.15;
            }
            $factors++;
        }

        // Facteur engagement spirituel
        if ($user1->profile && $user2->profile) {
            $engagement1 = $this->getSpiritualEngagement($user1->profile);
            $engagement2 = $this->getSpiritualEngagement($user2->profile);
            
            if ($engagement1 === $engagement2) {
                $score += 0.1;
            } elseif (abs($engagement1 - $engagement2) <= 1) {
                $score += 0.05;
            }
            $factors++;
        }

        return $factors > 0 ? $score : 0;
    }

    /**
     * Calculer la distance entre deux points GPS
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $earthRadius * $c;
    }

    /**
     * Obtenir le niveau d'engagement spirituel
     */
    private function getSpiritualEngagement($profile)
    {
        $score = 0;
        
        $practiceFrequency = [
            'quotidienne' => 4,
            'hebdomadaire' => 3,
            'mensuelle' => 2,
            'occasionnelle' => 1
        ];
        $score += $practiceFrequency[$profile->practice_frequency] ?? 0;

        $churchEngagement = [
            'pasteur' => 4,
            'leader' => 3,
            'serviteur' => 2,
            'membre_actif' => 1,
            'visiteur' => 0
        ];
        $score += $churchEngagement[$profile->church_engagement] ?? 0;

        return $score;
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
