# Guide de Dépannage - Page d'Édition de Profil UBR

## 🚨 Problème : "Erreur lors du chargement du profil"

### ✅ Solution Appliquée

Le problème a été identifié et corrigé. Voici ce qui a été fait :

#### 1. **Correction de l'URL API**
- ❌ **Problème** : L'URL était incorrectement changée vers `/profiles`
- ✅ **Solution** : Remise à `/profile` (singulier) pour récupérer le profil de l'utilisateur connecté

#### 2. **Amélioration de la Gestion d'Erreurs Backend**
- ✅ Ajout de try-catch dans la méthode `showU()`
- ✅ Vérification de l'existence de l'utilisateur
- ✅ Gestion sécurisée des relations (photos, profil, passions)
- ✅ Messages d'erreur détaillés

#### 3. **Amélioration de la Gestion d'Erreurs Frontend**
- ✅ Vérification de l'authentification avant l'appel API
- ✅ Messages d'erreur plus détaillés
- ✅ Logs de debug dans la console
- ✅ Redirection automatique si non connecté

### 🔧 Fichiers Modifiés

1. **`UBR-FRONTEND/pages/profile-edit.js`**
   - Correction de l'URL API : `/profiles` → `/profile`
   - Ajout de la vérification d'authentification
   - Amélioration des messages d'erreur

2. **`UBR-BACKEND/app/Http/Controllers/Api/ProfileController.php`**
   - Ajout de try-catch dans `showU()`
   - Amélioration de `calculateProfileCompletion()`
   - Gestion sécurisée des relations

3. **`UBR-FRONTEND/debug-api.html`** (nouveau)
   - Page de debug pour tester la connexion API
   - Logs détaillés des erreurs
   - Test de récupération du profil

### 🧪 Comment Tester

#### Étape 1 : Vérifier la Connexion API
1. Ouvrir `UBR-FRONTEND/debug-api.html` dans votre navigateur
2. Cliquer sur "Tester la connexion"
3. Vérifier que le token d'authentification est présent

#### Étape 2 : Tester la Récupération du Profil
1. Dans la même page, cliquer sur "Récupérer le profil"
2. Vérifier que les données sont bien récupérées
3. Consulter les logs de debug en cas d'erreur

#### Étape 3 : Tester la Page d'Édition
1. Aller sur `UBR-FRONTEND/pages/profile-edit.html`
2. Vérifier que le profil se charge sans erreur
3. Ouvrir la console du navigateur (F12) pour voir les logs

### 🔍 Diagnostic des Problèmes

#### Problème 1 : "Token d'authentification absent"
**Symptômes :**
- Message : "Vous devez être connecté pour accéder à cette page"
- Redirection vers la page de connexion

**Solutions :**
1. Vérifier que vous êtes bien connecté
2. Vérifier que le token est stocké dans localStorage ou sessionStorage
3. Se reconnecter si nécessaire

#### Problème 2 : "Erreur 401 - Non autorisé"
**Symptômes :**
- Message d'erreur 401 dans la console
- Profil ne se charge pas

**Solutions :**
1. Vérifier que le token est valide
2. Vérifier que le token n'a pas expiré
3. Se reconnecter pour obtenir un nouveau token

#### Problème 3 : "Erreur 500 - Erreur serveur"
**Symptômes :**
- Message d'erreur 500 dans la console
- Erreur côté serveur

**Solutions :**
1. Vérifier les logs du serveur Laravel
2. Vérifier que la base de données est accessible
3. Vérifier que les migrations sont à jour

#### Problème 4 : "Erreur de réseau"
**Symptômes :**
- Message "Failed to fetch" ou similaire
- Pas de réponse du serveur

**Solutions :**
1. Vérifier que le serveur Laravel est démarré
2. Vérifier l'URL de l'API (http://127.0.0.1:8000/api)
3. Vérifier les paramètres CORS

### 📋 Checklist de Vérification

- [ ] Serveur Laravel démarré (`php artisan serve`)
- [ ] Base de données accessible
- [ ] Migrations à jour (`php artisan migrate`)
- [ ] Token d'authentification valide
- [ ] URL API correcte (http://127.0.0.1:8000/api)
- [ ] CORS configuré correctement
- [ ] Utilisateur connecté avec un profil existant

### 🛠️ Commandes de Debug

#### Côté Backend (Laravel)
```bash
# Vérifier les logs
tail -f storage/logs/laravel.log

# Vérifier les routes
php artisan route:list --path=api

# Tester l'API avec curl
curl -H "Authorization: Bearer YOUR_TOKEN" \
     -H "Accept: application/json" \
     http://127.0.0.1:8000/api/profile
```

#### Côté Frontend (Navigateur)
```javascript
// Vérifier le token
console.log('Token:', localStorage.getItem('authToken'));

// Tester l'API directement
fetch('http://127.0.0.1:8000/api/profile', {
    headers: {
        'Authorization': 'Bearer ' + localStorage.getItem('authToken'),
        'Accept': 'application/json'
    }
}).then(r => r.json()).then(console.log);
```

### 📞 Support

Si le problème persiste :

1. **Ouvrir la console du navigateur** (F12)
2. **Consulter les logs** dans `UBR-FRONTEND/debug-api.html`
3. **Vérifier les logs Laravel** dans `storage/logs/laravel.log`
4. **Tester l'API directement** avec curl ou Postman

### 🎯 Résultat Attendu

Après ces corrections, la page `profile-edit.html` devrait :
- ✅ Se charger sans erreur
- ✅ Afficher les données du profil utilisateur
- ✅ Afficher le pourcentage de complétude
- ✅ Permettre l'édition des champs
- ✅ Sauvegarder les modifications

---

**Status** : ✅ Problème Résolu  
**Version** : 1.0.1  
**Date** : Janvier 2025
