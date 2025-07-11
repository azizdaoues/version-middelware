<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer votre Espace Professionnel - Cokitana</title>
    <link rel="stylesheet" href="{{ asset('css/tenant-register.css') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('logo.webp') }}">
</head>
<body>
    <div class="main-container">
        <!-- Section Formulaire - 50% Gauche -->
        <div class="form-section">
            <div class="brand-header">
                <div class="logo-container">
                    <img src="{{ asset('logo.webp') }}" alt="Cokitana" class="logo">
                    <div class="brand-name">Cokitana</div>
                </div>
            </div>

            <div class="form-container">
                <h1 class="main-title">Créez votre Espace</h1>
                <p class="subtitle">Configurez votre environnement professionnel en quelques étapes</p>

                <!-- Barre de progression -->
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 0%" id="progressBar"></div>
                </div>

                <!-- Messages d'erreur -->
                @if($errors->any())
                <div class="error-alert">
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <form method="POST" action="{{ route('tenant.register.submit') }}" id="registrationForm">
                    @csrf
                    <!-- Informations entreprise -->
                    <div class="form-group">
                        <label for="company_name" class="required">Nom de votre entreprise</label>
                        <div class="input-wrapper">
                            <input type="text" id="company_name" name="company_name" class="form-control company-name" 
                                   placeholder="Ex: Ma Super Entreprise" value="{{ old('company_name') }}" required>
                            <div class="input-icon">🏢</div>
                        </div>
                        <div class="validation-message" id="companyValidation"></div>
                    </div>

                    <div class="form-group">
                        <label for="projet_id" class="required">Choisissez votre projet</label>
                        <div class="input-wrapper">
                            <select id="projet_id" name="projet_id" class="form-control" required>
                                <option value="">Sélectionnez un projet</option>
                                @foreach($projets as $projet)
                                    <option value="{{ $projet->id }}" {{ old('projet_id') == $projet->id ? 'selected' : '' }}>
                                        {{ $projet->nom_projet }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="input-icon">📋</div>
                        </div>
                        <div class="form-help">Le code source sera automatiquement cloné dans votre espace</div>
                    </div>

                 <!-- <div class="form-section-divider">
                        <span>Informations Administrateur</span>
                    </div>
    -->
                    <div class="form-group">
                        <label for="admin_name" class="required">Votre nom complet</label>
                        <div class="input-wrapper">
                            <input type="text" id="admin_name" name="admin_name" class="form-control" 
                                   placeholder="John Doe" value="{{ old('admin_name') }}" required>
                            <div class="input-icon">👤</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="admin_email" class="required">Adresse email</label>
                        <div class="input-wrapper">
                            <input type="email" id="admin_email" name="admin_email" class="form-control" 
                                   placeholder="john@example.com" value="{{ old('admin_email') }}" required>
                            <div class="input-icon">✉️</div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="admin_password" class="required">Mot de passe</label>
                        <div class="input-wrapper">
                            <input type="password" id="admin_password" name="admin_password" class="form-control" 
                                   placeholder="••••••••" required>
                            <div class="input-icon">🔒</div>
                        </div>
                        <div class="form-help">Minimum 8 caractères, incluant majuscules, minuscules et chiffres</div>
                    </div>

                    <div class="form-group">
                        <label for="admin_password_confirmation" class="required">Confirmez le mot de passe</label>
                        <div class="input-wrapper">
                            <input type="password" id="admin_password_confirmation" name="admin_password_confirmation" 
                                   class="form-control" placeholder="••••••••" required>
                            <div class="input-icon">🔒</div>
                        </div>
                        <div class="validation-message" id="passwordValidation"></div>
                    </div>

                    <button type="submit" class="submit-btn" id="submitBtn">
                        <div class="btn-content">
                            <span id="btnText">🚀 Créer mon Espace</span>
                            <div class="spinner" id="btnSpinner" style="display: none;"></div>
                        </div>
                    </button>
                </form>
            </div>
        </div>

        <!-- Section Visuelle - 50% Droite -->
        <div class="visual-section">
            <div class="visual-bg"></div>
            <div class="floating-particles" id="particles"></div>
            <div class="visual-content">
                <div class="visual-icon">🏢</div>
                <h2 class="visual-title">Votre Espace Professionnel</h2>
                <p class="visual-subtitle">Tout ce dont vous avez besoin pour réussir</p>
                
                <div class="features-list">
                    <div class="feature-item">
                        <div class="feature-icon">⚡</div>
                        <span>Déploiement rapide</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">🔧</div>
                        <span>Configuration automatique</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">📊</div>
                        <span>Tableau de bord intuitif</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">🔒</div>
                        <span>Sécurité avancée</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/tenant-register.js') }}"></script>
</body>
</html>