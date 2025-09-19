document.addEventListener('DOMContentLoaded', function() {
    // Photo gallery functionality
    const photoItems = document.querySelectorAll('.photo-item');
    photoItems.forEach(item => {
        item.addEventListener('click', function() {
            // Create modal for photo view
            const modal = document.createElement('div');
            modal.className = 'fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50';
            modal.innerHTML = `
                <div class="relative max-w-4xl max-h-full p-4">
                    <img src="${this.querySelector('img').src}" alt="Photo" class="max-w-full max-h-full object-contain">
                    <button class="absolute top-4 right-4 text-white text-2xl hover:text-gray-300">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Close modal
            modal.addEventListener('click', function(e) {
                if (e.target === modal || e.target.closest('button')) {
                    modal.remove();
                }
            });
        });
    });

    // Profile completion progress
    const progressBar = document.querySelector('.bg-primary.h-2');
    const progressText = document.querySelector('.text-primary');
    
    // Animate progress bar
    setTimeout(() => {
        progressBar.style.transition = 'width 1s ease-in-out';
        progressBar.style.width = '85%';
    }, 500);

    // Quick actions functionality
    document.querySelectorAll('.bg-primary, .bg-green-600, .bg-yellow-600, .bg-gray-600').forEach(btn => {
        btn.addEventListener('click', function(e) {
            // Add click effect
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);
        });
    });

    // Share profile functionality
    document.querySelector('.fa-share').parentElement.addEventListener('click', function() {
        if (navigator.share) {
            navigator.share({
                title: 'Mon profil UBR',
                text: 'Découvrez mon profil sur UBR - Union Bénie et Réelle',
                url: window.location.href
            });
        } else {
            // Fallback for browsers that don't support Web Share API
            const url = window.location.href;
            navigator.clipboard.writeText(url).then(() => {
                showNotification('Lien du profil copié dans le presse-papiers', 'success');
            });
        }
    });

    // Notification system
    function showNotification(message, type = 'info') {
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
        
        // Animate in
        setTimeout(() => {
            notification.classList.remove('translate-x-full');
        }, 100);
        
        // Remove after 3 seconds
        setTimeout(() => {
            notification.classList.add('translate-x-full');
            setTimeout(() => {
                notification.remove();
            }, 300);
        }, 3000);
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const API_URL = 'http://127.0.0.1:8000/api';
    
    // Récupérer le token stocké après la connexion
    const accessToken = localStorage.getItem('authToken') || sessionStorage.getItem('authToken');

    if (!accessToken) {
        // Rediriger vers la page de connexion si aucun token n'est trouvé
        window.location.href = 'login.html';
        return;
    }
    function fetchUserProfile() {
        fetch(`${API_URL}/profile`, { // Changement ici : on utilise /api/profile
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Authorization': `Bearer ${accessToken}`
            }
        })
        .then(response => response.json())
        .then(data => {
            console.log(data); // Pour voir les données dans la console
            updateProfileUI(data);
        })
        .catch(error => {
            console.error('Erreur lors de la récupération du profil:', error);
        });
    }

    function updateProfileUI(profile) {
        // Mettre à jour les informations de base
        document.querySelector('.profile-name').textContent = profile.name;
        document.querySelector('.profile-age-location').textContent = `${profile.age} ans • ${profile.location}`;
        document.querySelector('.profile-description').textContent = profile.description;

        // Mettre à jour la photo principale
        const primaryPhoto = document.querySelector('.profile-main-photo');
        if (profile.photos && profile.photos.length > 0) {
            primaryPhoto.src = `${API_URL}/storage/${profile.photos[0].path}`;
        }
        
        // Mettre à jour les statistiques
        document.querySelector('.stat-profiles-visited').textContent = profile.stats.profiles_visited;
        document.querySelector('.stat-likes-sent').textContent = profile.stats.likes_sent;
        document.querySelector('.stat-matches-obtained').textContent = profile.stats.matches_obtained;
        document.querySelector('.stat-messages-exchanged').textContent = profile.stats.messages_exchanged;
        document.querySelector('.stat-days-active').textContent = profile.stats.days_active;
    }

    // Appeler la fonction au chargement de la page
    fetchUserProfile();
});