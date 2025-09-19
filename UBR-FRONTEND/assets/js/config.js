/**
 * Configuration centralisée pour UBR
 * Contient les URLs de l'API et autres paramètres
 */

const UBR_CONFIG = {
    // URL de base de l'API Laravel
    API_BASE_URL: 'http://localhost:8000/api',
    
    // URL de base du frontend (pour les redirections)
    FRONTEND_BASE_URL: 'http://localhost/UBR-main/UBR-FRONTEND',
    
    // Configuration des requêtes
    DEFAULT_HEADERS: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
    },
    
    // Configuration des notifications
    NOTIFICATION_DURATION: 3000, // 3 secondes
    
    // Configuration de la messagerie
    MESSAGE_POLLING_INTERVAL: 30000, // 30 secondes
    
    // Configuration de la pagination
    DEFAULT_PAGE_SIZE: 20,
    
    // Configuration des photos
    MAX_PHOTO_SIZE: 5 * 1024 * 1024, // 5MB
    ALLOWED_PHOTO_TYPES: ['image/jpeg', 'image/png', 'image/webp'],
    
    // Configuration de la géolocalisation
    DEFAULT_RADIUS: 25, // km
    MAX_RADIUS: 100, // km
    
    // Configuration des profils
    MIN_AGE: 18,
    MAX_AGE: 65,
    
    // Messages d'erreur
    ERROR_MESSAGES: {
        NETWORK_ERROR: 'Erreur de connexion. Vérifiez votre connexion internet.',
        AUTH_ERROR: 'Erreur d\'authentification. Veuillez vous reconnecter.',
        VALIDATION_ERROR: 'Veuillez vérifier les informations saisies.',
        SERVER_ERROR: 'Erreur du serveur. Veuillez réessayer plus tard.',
        PERMISSION_ERROR: 'Vous n\'avez pas les permissions nécessaires.'
    }
};

/**
 * Fonction utilitaire pour obtenir les headers d'authentification
 */
function getAuthHeaders() {
    const token = localStorage.getItem('authToken') || sessionStorage.getItem('authToken');
    return {
        ...UBR_CONFIG.DEFAULT_HEADERS,
        ...(token && { 'Authorization': `Bearer ${token}` })
    };
}

/**
 * Fonction utilitaire pour effectuer des requêtes API
 */
async function apiRequest(endpoint, method = 'GET', body = null) {
    const url = `${UBR_CONFIG.API_BASE_URL}${endpoint}`;
    const options = {
        method,
        headers: getAuthHeaders()
    };
    
    if (body) {
        options.body = JSON.stringify(body);
    }
    
    try {
        const response = await fetch(url, options);
        
        if (!response.ok) {
            const errorData = await response.json().catch(() => ({}));
            throw new Error(errorData.message || `Erreur HTTP: ${response.status}`);
        }
        
        return await response.json();
    } catch (error) {
        console.error('Erreur API:', error);
        throw error;
    }
}

/**
 * Fonction utilitaire pour afficher des notifications
 */
function showNotification(message, type = 'info', duration = UBR_CONFIG.NOTIFICATION_DURATION) {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 z-50 px-6 py-4 rounded-lg shadow-lg transition-all duration-300 transform translate-x-full`;
    
    const colors = {
        success: 'bg-green-500 text-white',
        error: 'bg-red-500 text-white',
        warning: 'bg-yellow-500 text-white',
        info: 'bg-blue-500 text-white'
    };
    
    notification.className += ` ${colors[type]}`;
    notification.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'times' : type === 'warning' ? 'exclamation-triangle' : 'info'} mr-2"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Animer l'entrée
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 100);
    
    // Supprimer après la durée spécifiée
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, duration);
}

/**
 * Fonction utilitaire pour vérifier si l'utilisateur est connecté
 */
function isAuthenticated() {
    return !!(localStorage.getItem('authToken') || sessionStorage.getItem('authToken'));
}

/**
 * Fonction utilitaire pour rediriger vers la page de connexion
 */
function redirectToLogin() {
    window.location.href = `${UBR_CONFIG.FRONTEND_BASE_URL}/pages/login.html`;
}

/**
 * Fonction utilitaire pour obtenir les informations de l'utilisateur connecté
 */
function getCurrentUser() {
    const userStr = localStorage.getItem('userInfo') || sessionStorage.getItem('userInfo');
    if (!userStr) return null;
    
    try {
        return JSON.parse(userStr);
    } catch (e) {
        console.error('Erreur lors de la récupération des données utilisateur:', e);
        return null;
    }
}

// Exposer les fonctions globalement
window.UBR_CONFIG = UBR_CONFIG;
window.apiRequest = apiRequest;
window.showNotification = showNotification;
window.isAuthenticated = isAuthenticated;
window.redirectToLogin = redirectToLogin;
window.getCurrentUser = getCurrentUser;
