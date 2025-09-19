<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Like;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MatchController extends Controller
{
    /**
     * Obtenir la liste des matches de l'utilisateur connecté
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Récupérer les matches mutuels
        $matches = DB::table('likes as l1')
            ->join('likes as l2', function($join) {
                $join->on('l1.liker_id', '=', 'l2.liked_id')
                     ->on('l1.liked_id', '=', 'l2.liker_id');
            })
            ->join('users', 'l1.liked_id', '=', 'users.id')
            ->join('profiles', 'users.id', '=', 'profiles.user_id')
            ->where('l1.liker_id', $user->id)
            ->select(
                'users.id',
                'users.name',
                'profiles.bio',
                'profiles.birthday',
                'profiles.city',
                'profiles.gender',
                'l1.created_at as matched_at'
            )
            ->orderBy('l1.created_at', 'desc')
            ->paginate(20);

        // Ajouter les photos principales pour chaque match
        foreach ($matches as $match) {
            $match->photo = DB::table('photos')
                ->where('user_id', $match->id)
                ->where('is_primary', true)
                ->value('path');
            
            // Calculer l'âge
            $match->age = \Carbon\Carbon::parse($match->birthday)->age;
        }

        return response()->json([
            'success' => true,
            'data' => $matches
        ]);
    }

    /**
     * Calculer le score de compatibilité entre deux utilisateurs
     */
    public function calculateCompatibility(Request $request, $userId)
    {
        $currentUser = Auth::user();
        $targetUser = User::with('profile', 'passions')->findOrFail($userId);

        $compatibilityScore = $this->getCompatibilityScore($currentUser, $targetUser);

        return response()->json([
            'success' => true,
            'data' => [
                'user_id' => $userId,
                'compatibility_score' => $compatibilityScore,
                'compatibility_percentage' => round($compatibilityScore * 100),
                'compatibility_level' => $this->getCompatibilityLevel($compatibilityScore),
                'matching_factors' => $this->getMatchingFactors($currentUser, $targetUser)
            ]
        ]);
    }

    /**
     * Obtenir les suggestions de profils compatibles
     */
    public function getSuggestions(Request $request)
    {
        $user = Auth::user();
        $limit = $request->get('limit', 10);
        $radius = $request->get('radius', 50); // km

        // Exclure les utilisateurs déjà likés, dislikés ou bloqués
        $excludedUsers = $this->getExcludedUsers($user);

        // Récupérer les profils compatibles
        $suggestions = User::with(['profile', 'passions'])
            ->whereHas('profile')
            ->where('id', '!=', $user->id)
            ->whereNotIn('id', $excludedUsers)
            ->where('gender', '!=', $user->profile->gender ?? '') // Exclure même genre
            ->get()
            ->map(function ($suggestion) use ($user) {
                $compatibilityScore = $this->getCompatibilityScore($user, $suggestion);
                $primaryPhoto = $suggestion->photos()->where('is_primary', true)->first();
                return [
                    'id' => $suggestion->id,
                    'name' => $suggestion->name,
                    'age' => $suggestion->profile ? \Carbon\Carbon::parse($suggestion->profile->birthday)->age : null,
                    'city' => $suggestion->profile->city ?? '',
                    'bio' => $suggestion->profile->bio ?? '',
                    'compatibility_score' => $compatibilityScore,
                    'compatibility_percentage' => round($compatibilityScore * 100),
                    'photo' => $primaryPhoto ? $primaryPhoto->path : null,
                    'passions' => $suggestion->passions->pluck('name')
                ];
            })
            ->sortByDesc('compatibility_score')
            ->take($limit)
            ->values();

        return response()->json([
            'success' => true,
            'data' => $suggestions
        ]);
    }

    /**
     * Calculer le score de compatibilité entre deux utilisateurs
     */
    private function getCompatibilityScore($user1, $user2)
    {
        $score = 0;
        $factors = 0;

        // Facteur âge (20% du score)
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

        // Facteur dénomination (30% du score)
        if ($user1->profile && $user2->profile && 
            $user1->profile->denomination && $user2->profile->denomination) {
            if ($user1->profile->denomination === $user2->profile->denomination) {
                $score += 0.3;
            } else {
                // Compatibilité entre dénominations chrétiennes
                $compatibleDenominations = [
                    'catholique' => ['orthodoxe'],
                    'protestant' => ['evangelique', 'pentecotiste'],
                    'evangelique' => ['protestant', 'pentecotiste'],
                    'pentecotiste' => ['protestant', 'evangelique']
                ];
                
                if (in_array($user2->profile->denomination, 
                    $compatibleDenominations[$user1->profile->denomination] ?? [])) {
                    $score += 0.2;
                }
            }
            $factors++;
        }

        // Facteur passions communes (25% du score)
        $passions1 = $user1->passions->pluck('id')->toArray();
        $passions2 = $user2->passions->pluck('id')->toArray();
        $commonPassions = count(array_intersect($passions1, $passions2));
        $totalPassions = count(array_unique(array_merge($passions1, $passions2)));
        
        if ($totalPassions > 0) {
            $passionScore = $commonPassions / $totalPassions;
            $score += $passionScore * 0.25;
        }
        $factors++;

        // Facteur localisation (15% du score)
        if ($user1->profile && $user2->profile && 
            $user1->profile->city && $user2->profile->city) {
            if ($user1->profile->city === $user2->profile->city) {
                $score += 0.15;
            } else {
                // Ici on pourrait ajouter une logique de distance géographique
                $score += 0.05; // Score minimal pour villes différentes
            }
            $factors++;
        }

        // Facteur engagement spirituel (10% du score)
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
     * Obtenir le niveau de compatibilité
     */
    private function getCompatibilityLevel($score)
    {
        if ($score >= 0.9) return 'excellent';
        if ($score >= 0.75) return 'tres_bon';
        if ($score >= 0.6) return 'bon';
        if ($score >= 0.4) return 'moyen';
        return 'faible';
    }

    /**
     * Obtenir les facteurs de compatibilité
     */
    private function getMatchingFactors($user1, $user2)
    {
        $factors = [];

        // Âge compatible
        if ($user1->profile && $user2->profile) {
            $age1 = \Carbon\Carbon::parse($user1->profile->birthday)->age;
            $age2 = \Carbon\Carbon::parse($user2->profile->birthday)->age;
            if (abs($age1 - $age2) <= 5) {
                $factors[] = 'age_compatible';
            }
        }

        // Même dénomination
        if ($user1->profile && $user2->profile && 
            $user1->profile->denomination === $user2->profile->denomination) {
            $factors[] = 'meme_denomination';
        }

        // Passions communes
        $passions1 = $user1->passions->pluck('id')->toArray();
        $passions2 = $user2->passions->pluck('id')->toArray();
        $commonPassions = count(array_intersect($passions1, $passions2));
        if ($commonPassions > 0) {
            $factors[] = 'passions_communes';
        }

        // Même ville
        if ($user1->profile && $user2->profile && 
            $user1->profile->city === $user2->profile->city) {
            $factors[] = 'meme_ville';
        }

        return $factors;
    }

    /**
     * Obtenir les utilisateurs exclus (likés, dislikés, bloqués)
     */
    private function getExcludedUsers($user)
    {
        $likedUsers = Like::where('liker_id', $user->id)->pluck('liked_id');
        $blockedUsers = $user->blocks()->pluck('blocked_id');
        $rejectedUsers = $user->rejectedProfiles()->pluck('rejected_user_id');

        return $likedUsers->merge($blockedUsers)->merge($rejectedUsers)->unique();
    }

    /**
     * Calculer le niveau d'engagement spirituel
     */
    private function getSpiritualEngagement($profile)
    {
        $score = 0;
        
        // Fréquence de pratique
        $practiceFrequency = [
            'quotidienne' => 4,
            'hebdomadaire' => 3,
            'mensuelle' => 2,
            'occasionnelle' => 1
        ];
        $score += $practiceFrequency[$profile->practice_frequency] ?? 0;

        // Engagement dans l'église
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
}
