<x-mail::message>
<!-- Titre -->
<table width="90%" align="center" cellpadding="0" cellspacing="0" style="max-width:700px; margin:0 auto 24px auto;">
    <tr>
        <td align="center">
            <img src="https://cokitana.com/assets/img/logo.png" alt="Cokitana" style="height:60px; margin-bottom: 8px; border-radius:12px; display:block;">
        </td>
    </tr>
</table>
<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 16px;">
    <tr>
        <td align="center">
            <span style="display:inline-block; color:#2b7af1; font-size:2rem; font-weight:900;">
                🎉 Bienvenue sur Cokitana !
            </span>
        </td>
    </tr>
</table>

<!-- Message d'accueil -->
<table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 24px;">
    <tr>
        <td align="center">
            <span style="color:#23272f; font-size:1.25rem;">
                Bonjour <strong style="color:#2b7af1;">{{ $admin_name ?? 'Client' }}</strong>,<br>
                Votre espace professionnel a été créé avec succès ! 🚀<br>
                Voici toutes les informations importantes pour commencer :
            </span>
        </td>
    </tr>
</table>

<!-- Bloc d'informations principales -->


<table width="98%" align="center" cellpadding="14" cellspacing="0" style="border-collapse: collapse; background:#f7fafd; border-radius:18px; border:1px solid #e3e9f7; margin-bottom: 28px; max-width:900px; margin-left:auto; margin-right:auto;">
    <tr>
        <td style="width: 50%; vertical-align: top;">
            <strong style="color: #4a5568; font-size:1.1rem;">🏢 Nom de l'espace :</strong><br/>
            <span style="color: #2b7af1; font-size:1.15rem;">{{ $tenant_name ?? 'Non spécifié' }}</span>
        </td>
        <td style="width: 50%; vertical-align: top;">
            <strong style="color: #4a5568; font-size:1.1rem;">📧 Email admin :</strong><br/>
            <span style="color: #2b7af1; font-size:1.15rem;">{{ $admin_email ?? 'Non spécifié' }}</span>
        </td>
    </tr>
    <tr>
        <td style="vertical-align: top;">
            <strong style="color: #4a5568; font-size:1.1rem;">📁 Dossier :</strong><br/>
            <span style="font-family: 'Courier New', monospace; background: #f1f5f9; padding: 4px 8px; border-radius: 6px; color: #1e293b; font-size:1.15rem;">{{ $folder_path ?? 'Non spécifié' }}</span>
        </td>
        <td style="vertical-align: top;">
            <strong style="color: #4a5568; font-size:1.1rem;">🌐 Sous-domaine :</strong><br/>
            <span style="color: #2b7af1; font-size:1.15rem;">{{ $subdomain ?? 'Non spécifié' }}</span>
        </td>
    </tr>
    <tr>
        <td colspan="2" style="vertical-align: top;">
            <strong style="color: #4a5568; font-size:1.1rem;">🔗 URL de connexion :</strong><br/>
            <a href="{{ $login_url ?? '#' }}" style="color: #2b7af1; text-decoration: none;">{{ $login_url ?? 'Non spécifié' }}</a>
        </td>
    </tr>
</table>

<!-- Bloc SSH si présent -->
@if($ssh_username ?? false)
<table width="100%" cellpadding="14" cellspacing="0" style="border-collapse: collapse; background:#fff7ed; border-radius:18px; border:1px solid #fed7aa; margin-bottom: 28px;">
    <tr>
        <td style="width: 50%; vertical-align: top;">
            <strong style="color: #92400e; font-size:1.1rem;">👤 Identifiant SSH :</strong><br/>
            <span style="font-family: 'Courier New', monospace; background: #fef3c7; padding: 4px 8px; border-radius: 6px; color: #92400e; font-size:1.15rem;">{{ $ssh_username }}</span>
        </td>
        <td style="width: 50%; vertical-align: top;">
            <strong style="color: #92400e; font-size:1.1rem;">🔑 Mot de passe :</strong><br/>
            <span style="font-family: 'Courier New', monospace; background: #fef3c7; padding: 4px 8px; border-radius: 6px; color: #92400e; font-size:1.15rem;">{{ $ssh_password }}</span>
        </td>
    </tr>
    <tr>
        <td style="vertical-align: top;">
            <strong style="color: #92400e; font-size:1.1rem;">🚪 Port :</strong><br/>
            <span style="font-family: 'Courier New', monospace; background: #fef3c7; padding: 4px 8px; border-radius: 6px; color: #92400e; font-size:1.15rem;">{{ $ssh_port ?? '22' }}</span>
        </td>
        <td style="vertical-align: top;">
            <strong style="color: #92400e; font-size:1.1rem;">📍 Chemin chroot :</strong><br/>
            <span style="font-family: 'Courier New', monospace; background: #fef3c7; padding: 4px 8px; border-radius: 6px; color: #92400e; font-size:1.15rem;">{{ $chroot_path }}</span>
        </td>
    </tr>
</table>
@endif

<!-- Bouton d'accès -->
<table width="100%" cellpadding="0" cellspacing="0" style="margin:32px 0;">
    <tr>
        <td align="center">
            <x-mail::button :url="$login_url ?? '#'" color="primary">
                🚀 Accéder à mon espace
            </x-mail::button>
        </td>
    </tr>
</table>

<!-- Message de fin -->
<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:24px;">
    <tr>
        <td align="center">
            <span style="color:#4a5568; font-size:1rem; line-height:1.6;">
                Si vous avez la moindre question, notre équipe reste à votre écoute 24h/24 et 7j/7.<br>
                Merci pour votre confiance et bienvenue dans la communauté <span style="color:#2b7af1; font-weight:700;">Cokitana</span> ! 🌟
            </span>
        </td>
    </tr>
</table>

<!-- Signature -->
<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:24px; border-top:1px solid #e2e8f0;">
    <tr>
        <td align="center">
            <span style="color:#718096; font-size:0.95rem;">
                — L'équipe <span style="color:#2b7af1; font-weight:600;">Cokitana</span> 💙
            </span>
        </td>
    </tr>
</table>
<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:32px;">
    <tr>
        <td align="center">
            <a href="https://instagram.com/cokitana" style="margin:0 8px; display:inline-block;">
                <img src="https://cdn-icons-png.flaticon.com/512/2111/2111463.png" alt="Instagram" width="28" style="vertical-align:middle; border-radius:6px;">
            </a>
            <a href="https://facebook.com/cokitana" style="margin:0 8px; display:inline-block;">
                <img src="https://cdn-icons-png.flaticon.com/512/733/733547.png" alt="Facebook" width="28" style="vertical-align:middle; border-radius:6px;">
            </a>
            <a href="https://wa.me/1234567890" style="margin:0 8px; display:inline-block;">
                <img src="https://cdn-icons-png.flaticon.com/512/733/733585.png" alt="WhatsApp" width="28" style="vertical-align:middle; border-radius:6px;">
            </a>
        </td>
    </tr>
</table>
</x-mail::message>
