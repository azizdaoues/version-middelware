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

                <!-- Message si un projet est présélectionné -->
                @if(isset($projet_id) && $projet_id)
                    @php
                        $selectedProjet = $projets->firstWhere('id', $projet_id);
                    @endphp
                    @if($selectedProjet)
                    <div class="selected-project-info">
                        <div class="info-icon">ℹ️</div>
                        <div class="info-content">
                            <strong>Projet sélectionné:</strong> {{ $selectedProjet->nom_projet }}
                            <p>{{ $selectedProjet->description ?? 'Projet prêt à être déployé dans votre espace.' }}</p>
                        </div>
                    </div>
                    @endif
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
        <select id="projet_id" name="projet_id" class="form-control @if(isset($projet_id) && $projet_id) disabled-field @endif" 
                @if(isset($projet_id) && $projet_id) disabled @endif required>
            <option value="">Sélectionnez un projet</option>
            @foreach($projets as $projet)
                <option value="{{ $projet->id }}"
                    @if(old('projet_id', $projet_id ?? null) == $projet->id) selected @endif>
                    {{ $projet->nom_projet }}
                </option>
            @endforeach
        </select>
        <div class="input-icon">📋</div>
        
        {{-- Champ caché pour envoyer la valeur si le select est désactivé --}}
        @if(isset($projet_id) && $projet_id)
            <input type="hidden" name="projet_id" value="{{ $projet_id }}">
        @endif
    </div>
    
    @if(isset($projet_id) && $projet_id)
        <div class="form-help selected-project-help">
            ✓ Projet présélectionné - Le code source sera automatiquement cloné dans votre espace
        </div>
    @else
        <div class="form-help">Le code source sera automatiquement cloné dans votre espace</div>
    @endif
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

                <!-- Lien vers la page de connexion -->
                <div class="login-link">
                    <p>Vous avez déjà un espace ? <a href="{{ route('tenant.login') }}">Se connecter</a></p>
                </div>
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
