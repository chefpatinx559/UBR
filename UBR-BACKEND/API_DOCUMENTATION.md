# Documentation des APIs UBR

## 🚀 APIs Créées

### 1. **API de Matching** (`MatchController`)

#### Endpoints:
- `GET /api/matches` - Liste des matches de l'utilisateur
- `GET /api/matches/compatibility/{userId}` - Score de compatibilité avec un utilisateur
- `GET /api/matches/suggestions` - Suggestions de profils compatibles

#### Exemple d'utilisation:
```javascript
// Obtenir les matches
fetch('/api/matches', {
    headers: { 'Authorization': 'Bearer ' + token }
})

// Calculer la compatibilité
fetch('/api/matches/compatibility/123', {
    headers: { 'Authorization': 'Bearer ' + token }
})
```

### 2. **API de Recherche Avancée** (`SearchController`)

#### Endpoints:
- `GET /api/search/advanced` - Recherche avec filtres avancés
- `GET /api/search/nearby` - Profils à proximité
- `GET /api/search/recommended` - Profils recommandés
- `GET /api/search/simple` - Recherche simple par nom/ville

#### Paramètres de recherche:
```javascript
// Recherche avancée
const params = {
    min_age: 25,
    max_age: 35,
    city: 'Abidjan',
    denomination: 'catholique',
    education_level: 'licence',
    passions: [1, 2, 3],
    spiritual_engagement: 'tres_engage',
    verified_only: true,
    online_only: false,
    sort_by: 'compatibility', // compatibility, age, distance, recent
    per_page: 20
}
```

### 3. **API de Géolocalisation** (`LocationController`)

#### Endpoints:
- `POST /api/location/update` - Mettre à jour la position GPS
- `GET /api/location` - Obtenir la position actuelle
- `GET /api/location/distance/{userId}` - Calculer la distance avec un utilisateur
- `GET /api/location/nearby` - Profils à proximité
- `GET /api/location/stats` - Statistiques de géolocalisation
- `GET /api/location/cities/search` - Rechercher des villes
- `GET /api/location/city/users` - Utilisateurs dans une ville

#### Exemple:
```javascript
// Mettre à jour la position
fetch('/api/location/update', {
    method: 'POST',
    headers: {
        'Authorization': 'Bearer ' + token,
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        latitude: 5.3599,
        longitude: -4.0083,
        city: 'Abidjan',
        country: 'Côte d\'Ivoire'
    })
})
```

### 4. **API de Chat** (`ChatController`)

#### Endpoints:
- `GET /api/chat/conversations` - Liste des conversations
- `GET /api/chat/messages/{otherUserId}` - Messages d'une conversation
- `POST /api/chat/send` - Envoyer un message
- `POST /api/chat/messages/{messageId}/read` - Marquer un message comme lu
- `POST /api/chat/conversations/{otherUserId}/read` - Marquer une conversation comme lue
- `DELETE /api/chat/messages/{messageId}` - Supprimer un message
- `GET /api/chat/stats` - Statistiques de messagerie
- `GET /api/chat/search` - Rechercher dans les messages

#### Exemple:
```javascript
// Envoyer un message
fetch('/api/chat/send', {
    method: 'POST',
    headers: {
        'Authorization': 'Bearer ' + token,
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        receiver_id: 123,
        content: 'Bonjour ! Comment allez-vous ?'
    })
})
```

### 5. **API de Notifications** (`NotificationController`)

#### Endpoints:
- `GET /api/notifications` - Liste des notifications
- `POST /api/notifications/{notificationId}/read` - Marquer comme lue
- `POST /api/notifications/mark-all-read` - Marquer toutes comme lues
- `GET /api/notifications/count` - Compter les non lues
- `GET /api/notifications/settings` - Paramètres de notification
- `POST /api/notifications/settings` - Mettre à jour les paramètres
- `DELETE /api/notifications/{notificationId}` - Supprimer une notification
- `DELETE /api/notifications` - Supprimer toutes les notifications
- `GET /api/notifications/stats` - Statistiques des notifications

## 🔧 **Fonctionnalités Implémentées**

### **Algorithme de Matching**
- Calcul de compatibilité basé sur :
  - Âge (20% du score)
  - Dénomination chrétienne (30% du score)
  - Passions communes (25% du score)
  - Localisation (15% du score)
  - Engagement spirituel (10% du score)

### **Recherche Avancée**
- Filtres multiples (âge, ville, dénomination, éducation, passions)
- Tri par compatibilité, âge, distance, récence
- Recherche géographique avec rayon
- Suggestions personnalisées

### **Géolocalisation**
- Calcul de distance avec formule de Haversine
- Recherche par proximité
- Statistiques de géolocalisation
- Mise à jour de position en temps réel

### **Chat en Temps Réel**
- Conversations entre utilisateurs matchés
- Messages lus/non lus
- Recherche dans les messages
- Statistiques de messagerie

### **Notifications Push**
- Notifications par type (match, message, système, spirituel)
- Paramètres personnalisables
- Heures silencieuses
- Compteurs de notifications non lues

## 📊 **Modèles Mis à Jour**

### **User Model**
```php
// Nouveaux champs ajoutés
'first_name', 'last_name', 'birthday', 'gender', 'city',
'profession', 'education_level', 'denomination', 'church_engagement',
'conversion_years', 'profile_verified', 'subscription_status',
'last_active_at', 'fcm_token'
```

### **Profile Model**
```php
// Nouveaux champs ajoutés
'profession', 'education_level', 'denomination', 'practice_frequency',
'church_engagement', 'conversion_years', 'church_name', 'ministry',
'latitude', 'longitude', 'country', 'location_updated_at',
'preferred_min_age', 'preferred_max_age', 'preferred_denomination',
'max_distance', 'match_notifications', 'message_notifications',
'system_notifications', 'spiritual_notifications', 'email_notifications',
'push_notifications', 'quiet_hours_enabled', 'quiet_hours_start',
'quiet_hours_end'
```

### **Photo Model**
```php
// Nouveaux champs ajoutés
'is_primary', 'description', 'order'
```

### **Message Model**
```php
// Nouveaux champs ajoutés
'read_at', 'message_type'
```

## 🗄️ **Migrations Créées**

1. `add_location_fields_to_profiles_table.php`
2. `add_preferences_to_profiles_table.php`
3. `add_fields_to_photos_table.php`
4. `add_fields_to_messages_table.php`
5. `add_fields_to_users_table.php`

## 🚀 **Prochaines Étapes**

### **APIs Restantes à Créer:**
1. **API de Gestion des Abonnements** - Système de paiement
2. **API de Modération** - Signalement et modération
3. **API de Vérification** - Vérification des profils
4. **API de Statistiques** - Analytics et dashboard admin
5. **API de Gestion des Médias** - Upload multiple de photos

### **Fonctionnalités à Ajouter:**
- WebSocket pour le chat temps réel
- Push notifications avec Firebase
- Système de paiement (Stripe/PayPal)
- Modération automatique des messages
- Vérification des profils avec documents
- Dashboard administrateur

## 📝 **Notes d'Implémentation**

- Toutes les APIs sont protégées par l'authentification Sanctum
- Les réponses suivent un format JSON standardisé
- La validation des données est implémentée
- Les relations Eloquent sont correctement définies
- Les migrations sont prêtes à être exécutées

Votre application UBR a maintenant une base solide avec les APIs essentielles pour un site de rencontre chrétien !
