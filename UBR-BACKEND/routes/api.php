<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\LikeController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\PhotoController;
use App\Http\Controllers\Api\BlockController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PassionController;
use App\Http\Controllers\Api\MatchController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ChatController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->name('login');

Route::middleware('auth:sanctum')->group(function () {
    // Routes pour les profils
    Route::get('/profiles', [ProfileController::class, 'index']);
    Route::post('/profile', [ProfileController::class, 'createOrUpdate']);
    Route::get('/profile', [ProfileController::class, 'showU']);

    // Routes pour les likes
    Route::post('/profiles/{profile}/like', [LikeController::class, 'like']);
    Route::post('/profiles/{profile}/dislike', [LikeController::class, 'dislike']);

    // Routes pour les messages
    Route::post('/messages/send', [MessageController::class, 'sendMessage']);
    Route::get('/messages/{other_user_id}', [MessageController::class, 'getMessages']);
    
    // Route pour l'upload de photo
    Route::post('/photos/upload', [PhotoController::class, 'upload']);

    // Blocage
    Route::post('/profiles/{profile}/block', [BlockController::class, 'block']);
    Route::post('/profiles/{profile}/unblock', [BlockController::class, 'unblock']);

    Route::get('/photos', [PhotoController::class, 'index']);
    Route::delete('/photos/{photo}', [PhotoController::class, 'destroy']);
    Route::get('/stats', [ProfileController::class, 'getStats']);
    Route::get('/blocks', [BlockController::class, 'index']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::get('/notifications/count', [NotificationController::class, 'countUnread']);

    Route::get('/passions', [PassionController::class, 'index']);
    Route::post('/passions', [PassionController::class, 'update']);
    Route::get('/profiles/search', [ProfileController::class, 'search']);
    Route::post('/profiles/{profile}/reject', [ProfileController::class, 'reject']);

    // Routes pour les matches
    Route::get('/matches', [MatchController::class, 'index']);
    Route::get('/matches/compatibility/{userId}', [MatchController::class, 'calculateCompatibility']);
    Route::get('/matches/suggestions', [MatchController::class, 'getSuggestions']);

    // Routes pour la recherche avancée
    Route::get('/search/advanced', [SearchController::class, 'advancedSearch']);
    Route::get('/search/nearby', [SearchController::class, 'nearbyProfiles']);
    Route::get('/search/recommended', [SearchController::class, 'getRecommended']);
    Route::get('/search/simple', [SearchController::class, 'simpleSearch']);

    // Routes pour la géolocalisation
    Route::post('/location/update', [LocationController::class, 'updateLocation']);
    Route::get('/location', [LocationController::class, 'getLocation']);
    Route::get('/location/distance/{userId}', [LocationController::class, 'calculateDistance']);
    Route::get('/location/nearby', [LocationController::class, 'getNearbyProfiles']);
    Route::get('/location/stats', [LocationController::class, 'getLocationStats']);
    Route::get('/location/cities/search', [LocationController::class, 'searchCities']);
    Route::get('/location/city/users', [LocationController::class, 'getUsersInCity']);

    // Routes pour le chat
    Route::get('/chat/conversations', [ChatController::class, 'getConversations']);
    Route::get('/chat/messages/{otherUserId}', [ChatController::class, 'getMessages']);
    Route::post('/chat/send', [ChatController::class, 'sendMessage']);
    Route::post('/chat/messages/{messageId}/read', [ChatController::class, 'markAsRead']);
    Route::post('/chat/conversations/{otherUserId}/read', [ChatController::class, 'markConversationAsRead']);
    Route::delete('/chat/messages/{messageId}', [ChatController::class, 'deleteMessage']);
    Route::get('/chat/stats', [ChatController::class, 'getStats']);
    Route::get('/chat/search', [ChatController::class, 'searchMessages']);

    // Routes supplémentaires pour les notifications
    Route::post('/notifications/send', [NotificationController::class, 'sendNotification']);
    Route::get('/notifications/settings', [NotificationController::class, 'getSettings']);
    Route::post('/notifications/settings', [NotificationController::class, 'updateSettings']);
    Route::delete('/notifications/{notificationId}', [NotificationController::class, 'destroy']);
    Route::delete('/notifications', [NotificationController::class, 'destroyAll']);
    Route::get('/notifications/stats', [NotificationController::class, 'getStats']);
});