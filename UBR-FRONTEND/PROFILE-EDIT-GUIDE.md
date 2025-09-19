# Guide d'Utilisation - Page d'Édition de Profil UBR

## 🎯 Vue d'ensemble

La page d'édition de profil UBR a été entièrement refactorisée pour offrir une expérience utilisateur optimale et une intégration parfaite avec l'API backend.

## ✨ Fonctionnalités Implémentées

### 1. **Gestion Complète du Profil**
- ✅ Chargement automatique des données utilisateur
- ✅ Sauvegarde en temps réel (brouillon automatique)
- ✅ Validation côté client et serveur
- ✅ Calcul automatique du pourcentage de complétude
- ✅ Gestion des erreurs avec notifications

### 2. **Sections du Profil**
- **Informations Personnelles** : Prénom, nom, date de naissance, genre, ville, profession, éducation
- **Informations Spirituelles** : Dénomination, fréquence de pratique, engagement dans l'église, années de conversion
- **À Propos** : Description personnelle, ce que vous cherchez, passions et intérêts
- **Préférences de Recherche** : Âge, distance, dénomination préférée, niveau spirituel
- **Paramètres de Confidentialité** : Visibilité du profil, notifications

### 3. **Gestion des Photos**
- ✅ Upload de photos avec validation
- ✅ Aperçu en temps réel
- ✅ Gestion des erreurs (taille, format)
- ✅ Support de multiples photos

### 4. **Validation et UX**
- ✅ Validation en temps réel des champs
- ✅ Compteurs de caractères pour les textareas
- ✅ Messages d'erreur contextuels
- ✅ Indicateurs visuels de validation
- ✅ Sauvegarde automatique du brouillon

## 🚀 Installation et Configuration

### Prérequis
- Serveur web (Apache/Nginx)
- Backend Laravel UBR fonctionnel
- Token d'authentification valide

### Étapes d'Installation

1. **Vérifier les fichiers modifiés :**
   ```
   UBR-FRONTEND/pages/profile-edit.html
   UBR-FRONTEND/pages/profile-edit.js
   UBR-BACKEND/app/Http/Controllers/Api/ProfileController.php
   ```

2. **Tester la connexion :**
   - Ouvrir `UBR-FRONTEND/test-profile-edit.html` dans votre navigateur
   - Exécuter les tests de connexion API

3. **Accéder à la page :**
   - URL : `UBR-FRONTEND/pages/profile-edit.html`
   - S'assurer d'être connecté avec un token valide

## 🔧 Configuration de l'API

### Endpoints Utilisés

#### GET `/api/profile`
Récupère les données du profil utilisateur
```json
{
  "user": {
    "id": 1,
    "first_name": "Jean",
    "last_name": "Dupont",
    "birthday": "1990-05-15",
    "gender": "male",
    "city": "Abidjan",
    "profession": "Ingénieur",
    "education_level": "master",
    "denomination": "catholic",
    "description": "Description...",
    "photos": [...],
    "profile": {...},
    "passions": [...]
  },
  "completion_percentage": 85,
  "stats": {...}
}
```

#### POST `/api/profile`
Met à jour le profil utilisateur
```json
{
  "first_name": "Jean",
  "last_name": "Dupont",
  "birthdate": "1990-05-15",
  "gender": "male",
  "city": "Abidjan",
  "profession": "Ingénieur",
  "education": "master",
  "denomination": "catholic",
  "practice": "daily",
  "church": "active",
  "conversion": "5-10",
  "about": "Description personnelle...",
  "looking_for": "Ce que je cherche...",
  "interests": ["bible_study", "christian_music"],
  "age_min": 25,
  "age_max": 35,
  "distance": 50,
  "preferred_denomination": "catholic",
  "spiritual_level": "high",
  "profile_visible": true,
  "match_notifications": true,
  "non_match_messages": false
}
```

#### POST `/api/photos/upload`
Upload d'une photo de profil
```javascript
FormData: {
  photo: File
}
```

## 🎨 Personnalisation

### Styles CSS
Les styles utilisent Tailwind CSS avec des classes personnalisées :
- `primary`: #2563eb (bleu principal)
- `secondary`: #10b981 (vert)
- `accent`: #f59e0b (orange)
- `divine`: #7c3aed (violet)

### Couleurs de Notification
- **Succès** : Vert (#10b981)
- **Erreur** : Rouge (#ef4444)
- **Info** : Bleu (#3b82f6)
- **Avertissement** : Orange (#f59e0b)

## 🐛 Dépannage

### Problèmes Courants

#### 1. **Erreur 401 - Non autorisé**
```javascript
// Vérifier le token d'authentification
const token = localStorage.getItem('authToken') || sessionStorage.getItem('authToken');
if (!token) {
    // Rediriger vers la page de connexion
    window.location.href = 'login.html';
}
```

#### 2. **Erreur 422 - Validation échouée**
```javascript
// Vérifier les données envoyées
console.log('Données du formulaire:', formData);
// S'assurer que tous les champs requis sont remplis
```

#### 3. **Photos non uploadées**
```javascript
// Vérifier la taille et le format
if (file.size > 5 * 1024 * 1024) {
    showNotification('Fichier trop volumineux (max 5MB)', 'error');
}
if (!file.type.startsWith('image/')) {
    showNotification('Format de fichier non supporté', 'error');
}
```

### Logs de Debug
Activer les logs dans la console du navigateur :
```javascript
// Dans profile-edit.js
console.log('Données chargées:', data);
console.log('Erreur API:', error);
```

## 📱 Responsive Design

La page est entièrement responsive avec :
- **Mobile** : Layout en colonne unique
- **Tablet** : Grille 2 colonnes pour les formulaires
- **Desktop** : Grille 2-4 colonnes selon la section

## 🔒 Sécurité

### Validation Côté Client
- Validation des types de fichiers
- Limitation de taille des uploads
- Validation des formats de données

### Validation Côté Serveur
- Validation Laravel avec règles strictes
- Protection CSRF
- Authentification requise

## 🚀 Améliorations Futures

### Fonctionnalités Prévues
- [ ] Upload multiple de photos
- [ ] Prévisualisation du profil
- [ ] Sauvegarde automatique plus fréquente
- [ ] Import/Export de profil
- [ ] Validation en temps réel avec l'API

### Optimisations
- [ ] Lazy loading des images
- [ ] Compression automatique des photos
- [ ] Cache des données de profil
- [ ] Mode hors ligne

## 📞 Support

Pour toute question ou problème :
1. Vérifier les logs de la console
2. Utiliser le fichier de test `test-profile-edit.html`
3. Consulter la documentation de l'API
4. Vérifier la configuration du serveur

---

**Version** : 1.0.0  
**Dernière mise à jour** : Janvier 2025  
**Compatibilité** : Navigateurs modernes (Chrome 80+, Firefox 75+, Safari 13+)
