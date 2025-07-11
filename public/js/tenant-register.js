// Éléments du formulaire
const form = document.getElementById('registrationForm');
const submitBtn = document.getElementById('submitBtn');
const btnText = document.getElementById('btnText');
const btnSpinner = document.getElementById('btnSpinner');
const progressBar = document.getElementById('progressBar');
const companyInput = document.getElementById('company_name');
const companyValidation = document.getElementById('companyValidation');
const passwordInput = document.getElementById('admin_password');
const passwordConfirmInput = document.getElementById('admin_password_confirmation');
const passwordValidation = document.getElementById('passwordValidation');
const errorAlert = document.getElementById('errorAlert');
const errorList = document.getElementById('errorList');

// Suivi de la progression
const formFields = form.querySelectorAll('input[required], select[required]');
const totalFields = formFields.length;

function updateProgress() {
    let filled = 0;
    formFields.forEach(field => {
        if (field.value.trim() !== '') filled++;
    });
    const progress = (filled / totalFields) * 100;
    progressBar.style.width = progress + '%';
}

// Écouteurs pour la progression
formFields.forEach(field => {
    field.addEventListener('input', updateProgress);
    field.addEventListener('change', updateProgress);
});

// Validation du nom de l'entreprise
let companyCheckTimeout;
companyInput.addEventListener('input', function() {
    clearTimeout(companyCheckTimeout);
    companyValidation.textContent = '';
    // Réinitialiser la bordure à la couleur par défaut
    this.classList.remove('error', 'success');
    if (this.value.trim().length < 2) {
        companyValidation.textContent = 'Le nom doit contenir au moins 2 caractères';
        companyValidation.className = 'validation-message error';
        this.classList.add('error');
        return;
    }
    companyValidation.textContent = 'Vérification de la disponibilité...';
    companyValidation.className = 'validation-message';
    companyCheckTimeout = setTimeout(() => {
        // Appel API réel pour vérifier la disponibilité
        fetch("/check-tenant-exists", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name=\"csrf-token\"]').getAttribute('content')
            },
            body: JSON.stringify({ company_name: this.value.trim() })
        })
        .then(response => response.json())
        .then(data => {
            if (data.exists) {
                companyValidation.textContent = '❌ Ce nom existe déjà';
                companyValidation.className = 'validation-message error';
                this.classList.add('error');
            } else {
                companyValidation.textContent = '✅ Nom disponible !';
                companyValidation.className = 'validation-message success';
                this.classList.add('success');
            }
        })
        .catch(() => {
            companyValidation.textContent = 'Erreur lors de la vérification.';
            companyValidation.className = 'validation-message error';
            this.classList.add('error');
        });
    }, 800);
});

// Validation des mots de passe
function validatePasswords() {
    const password = passwordInput.value;
    const confirmPassword = passwordConfirmInput.value;
    if (password && confirmPassword) {
        if (password === confirmPassword) {
            if (password.length >= 8) {
                passwordValidation.textContent = '✅ Les mots de passe correspondent';
                passwordValidation.className = 'validation-message success';
            } else {
                passwordValidation.textContent = '❌ Le mot de passe doit contenir au moins 8 caractères';
                passwordValidation.className = 'validation-message error';
            }
        } else {
            passwordValidation.textContent = '❌ Les mots de passe ne correspondent pas';
            passwordValidation.className = 'validation-message error';
        }
    } else {
        passwordValidation.textContent = '';
    }
}
passwordInput.addEventListener('input', validatePasswords);
passwordConfirmInput.addEventListener('input', validatePasswords);

// Soumission du formulaire
form.addEventListener('submit', function(e) {
    // Désactiver le bouton et montrer le spinner
    submitBtn.disabled = true;
    btnText.textContent = 'Création en cours...';
    btnSpinner.style.display = 'block';
    // Le formulaire se soumet normalement vers le serveur
});

// Afficher les erreurs
function showErrors(errors) {
    errorList.innerHTML = '';
    errors.forEach(error => {
        const li = document.createElement('li');
        li.textContent = error;
        errorList.appendChild(li);
    });
    errorAlert.style.display = 'block';
}

// Effets interactifs sur les champs
formFields.forEach(field => {
    field.addEventListener('focus', function() {
        this.parentElement.style.transform = 'scale(1.02)';
        this.parentElement.style.transition = 'transform 0.3s ease';
    });
    field.addEventListener('blur', function() {
        this.parentElement.style.transform = 'scale(1)';
    });
});

// Création des particules flottantes
function createParticles() {
    const particlesContainer = document.getElementById('particles');
    const particleCount = 20;
    for (let i = 0; i < particleCount; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.animationDelay = Math.random() * 15 + 's';
        particle.style.animationDuration = (Math.random() * 10 + 15) + 's';
        particlesContainer.appendChild(particle);
    }
}
// Initialisation
createParticles();
updateProgress(); 