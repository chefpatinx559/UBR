# Guide de Test - UBR (Union Bénie et Réelle)

## 🚀 Préparation de l'Environnement

### 1. Configuration de la Base de Données

```bash
# Dans le dossier UBR-BACKEND
cp .env.example .env
```

Modifiez le fichier `.env` avec vos paramètres de base de données :

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ubr_database
DB_USERNAME=root
DB_PASSWORD=
```

### 2. Installation des Dépendances

```bash
# Backend (Laravel)
cd UBR-BACKEND
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
```

### 3. Configuration du Serveur

```bash
# Démarrer le serveur Laravel
php artisan serve --host=0.0.0.0 --port=8000
```

## 🧪 Tests des APIs

### Authentification

#### Inscription
```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Marie Kouassi",
    "email": "marie@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

#### Connexion
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "marie@example.com",
    "password": "password123"
  }'
```

### Profils

#### Créer/Mettre à jour un profil
```bash
curl -X POST http://localhost:8000/api/profile \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "bio": "Je suis une femme de foi passionnée...",
    "birthday": "1995-05-15",
    "city": "Abidjan",
    "gender": "female",
    "profession": "Infirmière",
    "denomination": "catholique",
    "practice_frequency": "quotidienne",
    "church_engagement": "membre_actif"
  }'
```

#### Récupérer les profils
```bash
curl -X GET http://localhost:8000/api/profiles \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Matching et Likes

#### Liker un profil
```bash
curl -X POST http://localhost:8000/api/profiles/1/like \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Obtenir les matches
```bash
curl -X GET http://localhost:8000/api/matches \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Messages

#### Envoyer un message
```bash
curl -X POST http://localhost:8000/api/chat/send \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "receiver_id": 2,
    "content": "Bonjour, comment allez-vous ?"
  }'
```

#### Récupérer les conversations
```bash
curl -X GET http://localhost:8000/api/chat/conversations \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Recherche Avancée

#### Recherche avec filtres
```bash
curl -X GET "http://localhost:8000/api/search/advanced?min_age=25&max_age=35&city=Abidjan&denomination=catholique" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### Profils à proximité
```bash
curl -X GET "http://localhost:8000/api/search/nearby?latitude=5.316667&longitude=-4.033333&radius=25" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Géolocalisation

#### Mettre à jour la position
```bash
curl -X POST http://localhost:8000/api/location/update \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "latitude": 5.316667,
    "longitude": -4.033333,
    "city": "Abidjan",
    "country": "Côte d'\''Ivoire"
  }'
```

#### Obtenir les profils à proximité
```bash
curl -X GET "http://localhost:8000/api/location/nearby?radius=25" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## 🌐 Tests Frontend

### 1. Ouvrir les Pages

- **Page d'accueil** : `http://localhost/UBR-main/UBR-FRONTEND/pages/index.html`
- **Connexion** : `http://localhost/UBR-main/UBR-FRONTEND/pages/login.html`
- **Profil** : `http://localhost/UBR-main/UBR-FRONTEND/pages/profile.html`
- **Messages** : `http://localhost/UBR-main/UBR-FRONTEND/pages/messages.html`
- **Découverte** : `http://localhost/UBR-main/UBR-FRONTEND/pages/discover.html`

### 2. Configuration Frontend

Modifiez l'URL de l'API dans les fichiers JavaScript :

```javascript
// Dans tous les fichiers JS
this.apiBaseUrl = 'http://localhost:8000/api';
```

### 3. Tests des Fonctionnalités

#### Authentification
1. Tester l'inscription d'un nouvel utilisateur
2. Tester la connexion avec les identifiants
3. Vérifier la redirection après connexion

#### Profils
1. Créer un profil complet
2. Uploader des photos
3. Modifier les informations

#### Matching
1. Parcourir les profils sur la page de découverte
2. Liker/disliker des profils
3. Vérifier les matches

#### Messages
1. Ouvrir une conversation
2. Envoyer des messages
3. Vérifier la réception

## 🔧 Dépannage

### Erreurs Courantes

#### CORS
Si vous rencontrez des erreurs CORS, ajoutez dans `config/cors.php` :
```php
'allowed_origins' => ['*'],
'allowed_methods' => ['*'],
'allowed_headers' => ['*'],
```

#### Base de Données
```bash
# Réinitialiser la base de données
php artisan migrate:fresh --seed
```

#### Cache
```bash
# Vider le cache
php artisan cache:clear
php artisan config:clear
php artisan route:clear
```

### Logs
```bash
# Voir les logs Laravel
tail -f storage/logs/laravel.log
```

## 📊 Données de Test

### Utilisateurs de Test
- **Marie** : marie@example.com / password123
- **Jean** : jean@example.com / password123
- **Sarah** : sarah@example.com / password123

### Passions Disponibles
- Lecture biblique
- Musique chrétienne
- Service caritatif
- Voyage
- Prière
- Ministère

## 🎯 Checklist de Test

### Backend
- [ ] Authentification (inscription/connexion)
- [ ] Gestion des profils
- [ ] Système de matching
- [ ] Messagerie
- [ ] Recherche avancée
- [ ] Géolocalisation
- [ ] Notifications
- [ ] Upload de photos

### Frontend
- [ ] Interface responsive
- [ ] Navigation entre pages
- [ ] Formulaires fonctionnels
- [ ] Intégration API
- [ ] Gestion des erreurs
- [ ] Notifications utilisateur

### Intégration
- [ ] Communication frontend-backend
- [ ] Gestion des tokens
- [ ] Persistance des données
- [ ] Synchronisation temps réel

## 🚀 Déploiement

### Production
1. Configurer la base de données de production
2. Optimiser les assets frontend
3. Configurer HTTPS
4. Mettre en place la surveillance

### Performance
- Utiliser Redis pour le cache
- Optimiser les requêtes de base de données
- Compresser les images
- Mettre en place un CDN

---

**Note** : Ce guide couvre les fonctionnalités principales. Pour des tests plus approfondis, consultez la documentation API complète dans `API_DOCUMENTATION.md`.
