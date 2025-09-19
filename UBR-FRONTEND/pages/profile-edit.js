/**
 * profile-edit.js - Gestion complète de l'édition de profil pour UBR
 */

document.addEventListener('DOMContentLoaded', function() {
    const API_URL = 'http://127.0.0.1:8000/api';
    const accessToken = localStorage.getItem('authToken') || sessionStorage.getItem('authToken');

    // Éléments du DOM
    const form = document.getElementById('profile-edit-form');
    const submitBtn = form?.querySelector('button[type="submit"]');
    const progressBar = document.querySelector('.bg-primary');
    const progressText = document.querySelector('.text-primary');
    
    // Initialisation
    initProfileEdit();
    
    function initProfileEdit() {
        if (!form) {
            console.error('Formulaire de profil non trouvé');
            return;
        }
        
        loadProfileData();
        initEventListeners();
        initCharCounters();
        initPhotoUpload();
        initAutoSave();
    }
    
    async function loadProfileData() {
        try {
            // Vérifier l'authentification
            if (!accessToken) {
                showNotification('Vous devez être connecté pour accéder à cette page', 'error');
                setTimeout(() => {
                    window.location.href = 'login.html';
                }, 2000);
                return;
            }
            
            showLoading(true);
            
            const response = await fetch(`${API_URL}/profile`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Authorization': `Bearer ${accessToken}`
            }
            });
            
            if (!response.ok) {
                throw new Error(`Erreur HTTP: ${response.status}`);
            }
            
            const data = await response.json();
            const user = data.user;
            
            fillFormWithData(user);
            updateProgressBar(data.completion_percentage);
            
        } catch (error) {
            console.error('Erreur lors du chargement du profil:', error);
            
            // Afficher un message d'erreur plus détaillé
            let errorMessage = 'Erreur lors du chargement du profil';
            if (error.message) {
                errorMessage += `: ${error.message}`;
            }
            
            showNotification(errorMessage, 'error');
            
            // Afficher les détails dans la console pour le debug
            console.log('Détails de l\'erreur:', {
                message: error.message,
                stack: error.stack,
                url: `${API_URL}/profile`,
                token: accessToken ? 'Présent' : 'Absent'
            });
        } finally {
            showLoading(false);
        }
    }
    
    function fillFormWithData(user) {
        // Informations personnelles
        setFieldValue('first_name', user.first_name);
        setFieldValue('last_name', user.last_name);
        setFieldValue('gender', user.gender);
        setFieldValue('birthdate', user.birthday);
        setFieldValue('city', user.city);
        setFieldValue('profession', user.profession);
        setFieldValue('education', user.education_level);
        
        // Informations spirituelles
        setFieldValue('denomination', user.denomination);
        setFieldValue('practice', user.profile?.practice_frequency);
        setFieldValue('church', user.church_engagement);
        setFieldValue('conversion', user.conversion_years);
        
        // À propos
        setFieldValue('about', user.description);
        setFieldValue('looking_for', user.profile?.seeking);
        
        // Préférences de recherche
        setFieldValue('age_min', user.profile?.preferred_min_age);
        setFieldValue('age_max', user.profile?.preferred_max_age);
        setFieldValue('distance', user.profile?.max_distance);
        setFieldValue('preferred_denomination', user.profile?.preferred_denomination);
        setFieldValue('spiritual_level', user.profile?.spiritual_level);
        
        // Paramètres de confidentialité
        setCheckboxValue('profile_visible', user.profile?.profile_visible);
        setCheckboxValue('match_notifications', user.profile?.match_notifications);
        setCheckboxValue('non_match_messages', user.profile?.message_notifications);
        
        // Intérêts/Passions
        if (user.passions && user.passions.length > 0) {
            user.passions.forEach(passion => {
                const checkbox = document.querySelector(`input[name="interests[]"][value="${passion.name}"]`);
                if (checkbox) {
                    checkbox.checked = true;
                }
            });
        }
        
        // Photos
        loadUserPhotos(user.photos);
    }
    
    function setFieldValue(fieldName, value) {
        const field = document.querySelector(`[name="${fieldName}"]`);
        if (field && value) {
            field.value = value;
        }
    }
    
    function setCheckboxValue(fieldName, value) {
        const checkbox = document.querySelector(`[name="${fieldName}"]`);
        if (checkbox) {
            checkbox.checked = Boolean(value);
        }
    }
    
    function loadUserPhotos(photos) {
        if (!photos || photos.length === 0) return;
        
        const mainPhotoPreview = document.getElementById('main-photo-preview');
        if (mainPhotoPreview && photos[0]) {
            mainPhotoPreview.src = photos[0].url || photos[0].path;
            mainPhotoPreview.classList.remove('hidden');
        }
    }
    
    function updateProgressBar(percentage) {
        if (progressBar && progressText) {
            progressBar.style.width = `${percentage}%`;
            progressText.textContent = `${percentage}%`;
        }
    }
    
    function initEventListeners() {
        form.addEventListener('submit', handleFormSubmit);
        
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('blur', validateField);
            input.addEventListener('input', clearFieldError);
        });
        
        const distanceSlider = document.getElementById('distance');
        const distanceValue = document.getElementById('distance-value');
        if (distanceSlider && distanceValue) {
            distanceSlider.addEventListener('input', function() {
                distanceValue.textContent = `${this.value} km`;
            });
        }
        
        const cancelBtn = document.querySelector('a[href="profile.html"]');
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function(e) {
                e.preventDefault();
                if (confirm('Voulez-vous vraiment annuler les modifications ?')) {
                    window.location.href = 'profile.html';
                }
            });
        }
    }
    
    async function handleFormSubmit(e) {
        e.preventDefault();
        
        if (!validateForm()) {
            showNotification('Veuillez corriger les erreurs dans le formulaire', 'error');
            return;
        }
        
        try {
            showLoading(true);
            
            const formData = new FormData(form);
            const data = {};
            
            for (let [key, value] of formData.entries()) {
                if (key === 'interests[]') {
                    if (!data.interests) data.interests = [];
                    data.interests.push(value);
                } else {
                    data[key] = value;
                }
            }
            
            const checkboxes = ['profile_visible', 'match_notifications', 'non_match_messages'];
            checkboxes.forEach(checkbox => {
                data[checkbox] = formData.has(checkbox);
            });
            
            const response = await fetch(`${API_URL}/profile`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${accessToken}`
                },
                body: JSON.stringify(data)
            });
            
            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.message || `Erreur HTTP: ${response.status}`);
            }
            
            const result = await response.json();
            
            showNotification(result.message || 'Profil mis à jour avec succès !', 'success');
            
            setTimeout(() => {
                window.location.href = 'profile.html';
            }, 2000);
            
        } catch (error) {
            console.error('Erreur lors de la mise à jour:', error);
            showNotification(error.message || 'Erreur lors de la mise à jour du profil', 'error');
        } finally {
            showLoading(false);
        }
    }
    
    function validateForm() {
        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');
        
        requiredFields.forEach(field => {
            if (!validateField({ target: field })) {
                isValid = false;
            }
        });
        
        return isValid;
    }
    
    function validateField(e) {
        const field = e.target;
        const value = field.value.trim();
        
        field.classList.remove('border-red-500', 'border-green-500');
        field.classList.add('border-gray-300');
        
        const existingError = field.parentNode.querySelector('.field-error');
        if (existingError) {
            existingError.remove();
        }
        
        if (field.hasAttribute('required') && !value) {
            showFieldError(field, 'Ce champ est obligatoire');
            return false;
        }
        
        if (value) {
            switch (field.type) {
                case 'email':
                    if (!isValidEmail(value)) {
                        showFieldError(field, 'Adresse email invalide');
                        return false;
                    }
                    break;
                case 'date':
                    if (new Date(value) >= new Date()) {
                        showFieldError(field, 'La date doit être dans le passé');
                        return false;
                    }
                    break;
            }
        }
        
        field.classList.remove('border-gray-300');
        field.classList.add('border-green-500');
        return true;
    }
    
    function showFieldError(field, message) {
        field.classList.remove('border-gray-300', 'border-green-500');
        field.classList.add('border-red-500');
        
        const errorDiv = document.createElement('div');
        errorDiv.className = 'field-error text-red-500 text-xs mt-1';
        errorDiv.textContent = message;
        
        field.parentNode.appendChild(errorDiv);
    }
    
    function clearFieldError(e) {
        const field = e.target;
        field.classList.remove('border-red-500');
        field.classList.add('border-gray-300');
        
        const errorDiv = field.parentNode.querySelector('.field-error');
        if (errorDiv) {
            errorDiv.remove();
        }
    }
    
    function initCharCounters() {
        const textareas = form.querySelectorAll('textarea[maxlength]');
        
        textareas.forEach(textarea => {
            const maxLength = parseInt(textarea.getAttribute('maxlength'));
            const counter = textarea.parentNode.querySelector('.text-xs .text-gray-500 span');
            
            if (counter) {
                const updateCounter = () => {
                    const count = textarea.value.length;
                    counter.textContent = count;
                    
                    const counterContainer = counter.parentNode;
                    if (count > maxLength * 0.9) {
                        counterContainer.classList.add('text-red-500');
                        counterContainer.classList.remove('text-gray-500');
                    } else {
                        counterContainer.classList.remove('text-red-500');
                        counterContainer.classList.add('text-gray-500');
                    }
                };
                
                textarea.addEventListener('input', updateCounter);
                updateCounter();
            }
        });
    }
    
    function initPhotoUpload() {
        const photoInputs = document.querySelectorAll('input[type="file"]');
        
        photoInputs.forEach(input => {
            input.addEventListener('change', handlePhotoUpload);
        });
    }
    
    async function handlePhotoUpload(e) {
        const file = e.target.files[0];
        if (!file) return;
        
        if (!file.type.startsWith('image/')) {
            showNotification('Veuillez sélectionner un fichier image', 'error');
            return;
        }
        
        if (file.size > 5 * 1024 * 1024) {
            showNotification('La taille du fichier ne doit pas dépasser 5MB', 'error');
            return;
        }
        
        try {
            showLoading(true);
            
            const formData = new FormData();
            formData.append('photo', file);
            
            const response = await fetch(`${API_URL}/photos/upload`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${accessToken}`
                },
                body: formData
            });
            
            if (!response.ok) {
                throw new Error('Erreur lors de l\'upload de la photo');
            }
            
            const result = await response.json();
            
            const preview = e.target.closest('.flex').querySelector('img');
            if (preview) {
                preview.src = result.photo.url;
                preview.classList.remove('hidden');
            }
            
            showNotification('Photo uploadée avec succès', 'success');
            
        } catch (error) {
            console.error('Erreur upload photo:', error);
            showNotification('Erreur lors de l\'upload de la photo', 'error');
        } finally {
            showLoading(false);
        }
    }
    
    function initAutoSave() {
        const inputs = form.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            input.addEventListener('input', debounce(saveDraft, 2000));
        });
        
        restoreDraft();
    }
    
    function saveDraft() {
        try {
            const formData = new FormData(form);
            const draft = {};
            
            for (let [key, value] of formData.entries()) {
                draft[key] = value;
            }
            
            localStorage.setItem('profile_edit_draft', JSON.stringify(draft));
        } catch (e) {
            console.error('Erreur sauvegarde brouillon:', e);
        }
    }
    
    function restoreDraft() {
        try {
            const draft = localStorage.getItem('profile_edit_draft');
            if (!draft) return;
            
            const draftData = JSON.parse(draft);
            
            Object.keys(draftData).forEach(key => {
                const field = form.querySelector(`[name="${key}"]`);
                if (field) {
                    field.value = draftData[key];
                }
            });
            
        } catch (e) {
            console.error('Erreur restauration brouillon:', e);
        }
    }
    
    function showLoading(show) {
        if (submitBtn) {
            submitBtn.disabled = show;
            if (show) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Enregistrement...';
            } else {
                submitBtn.innerHTML = '<span>Enregistrer</span><i class="fas fa-check ml-2"></i>';
            }
        }
    }
    
    function showNotification(message, type = 'info') {
        if (window.UBRUtils && typeof window.UBRUtils.showNotification === 'function') {
            window.UBRUtils.showNotification(message, type);
        } else {
            alert(message);
        }
    }
    
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
});
