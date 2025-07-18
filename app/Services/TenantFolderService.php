<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class TenantFolderService
{
    /**
     * Créer la structure de dossiers pour un tenant
     */
    public function createTenantFolders(string $companyName, string $subdomain, string $domain = 'localhost'): string
    {
        // Nettoyer le nom de l'entreprise pour le dossier
        $folderName = $this->sanitizeFolderName($companyName);
        $domainName = $domain;
        
        // Utiliser un chemin plus standard pour les tenants
        $basePath = "/home/{$folderName}";
        $wwwPath = "{$basePath}/htdocs/www.{$folderName}.{$domainName}";

        \Log::info('Début création des dossiers du tenant', [
            'companyName' => $companyName,
            'subdomain' => $subdomain,
            'basePath' => $basePath,
            'wwwPath' => $wwwPath
        ]);

        try {
            // 1. Créer le dossier principal de l'entreprise
            $this->createDirectory($basePath);
            
            // 2. Créer le dossier htdocs
            $this->createDirectory("{$basePath}/htdocs");
            
            // 3. Créer le dossier www
            $this->createDirectory($wwwPath);
            
            // 4. Créer les sous-dossiers nécessaires
            $this->createSubFolders($wwwPath);
            
            // 5. Créer les fichiers par défaut
            $this->createDefaultFiles($wwwPath, $companyName);
            
            // 6. Corriger les permissions finales
            $this->fixPermissions($basePath);
            
            \Log::info('Dossiers du tenant créés avec succès', [
                'basePath' => $basePath,
                'wwwPath' => $wwwPath
            ]);

            return $wwwPath;
            
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la création des dossiers du tenant', [
                'error' => $e->getMessage(),
                'basePath' => $basePath,
                'wwwPath' => $wwwPath
            ]);
            throw new \Exception("Erreur lors de la création des dossiers: " . $e->getMessage());
        }
    }

    /**
     * Créer un dossier avec les bonnes permissions
     */
    private function createDirectory(string $path): void
    {
        if (!File::exists($path)) {
            exec("sudo mkdir -p " . escapeshellarg($path) . " 2>&1", $output, $returnCode);
            
            if ($returnCode !== 0) {
                throw new \Exception("Erreur lors de la création du dossier $path: " . implode("\n", $output));
            }
            
            // Définir immédiatement les bonnes permissions
            exec("sudo chown -R www-data:www-data " . escapeshellarg($path) . " 2>&1");
            exec("sudo chmod -R 775 " . escapeshellarg($path) . " 2>&1");
            
            \Log::info('Dossier créé avec succès', [
                'path' => $path,
                'permissions' => '775',
                'owner' => 'www-data:www-data'
            ]);
        } else {
            // Si le dossier existe déjà, corriger les permissions
            $this->fixPermissions($path);
            \Log::info('Le dossier existe déjà, permissions corrigées', [
                'path' => $path
            ]);
        }
    }
    
    /**
     * Nettoyer le nom pour créer un nom de dossier valide
     */
    private function sanitizeFolderName(string $name): string
    {
        // Remplacer les espaces par des underscores
        $name = str_replace(' ', '_', $name);
        
        // Supprimer les caractères spéciaux et garder seulement alphanumériques, underscores et tirets
        $name = preg_replace('/[^a-zA-Z0-9_-]/', '', $name);
        
        // Convertir en minuscules
        $name = strtolower($name);
        
        // Limiter la longueur
        $name = substr($name, 0, 50);
        
        // S'assurer qu'il ne commence pas par un tiret ou underscore
        $name = ltrim($name, '-_');
        
        // S'assurer qu'il y a au moins un caractère
        if (empty($name)) {
            $name = 'tenant_' . time();
        }
        
        return $name;
    }
    
    /**
     * Créer les sous-dossiers nécessaires
     */
    private function createSubFolders(string $wwwPath): void
    {
        $subFolders = [
            'storage',
            'storage/app',
            'storage/app/public',
            'storage/framework',
            'storage/framework/cache',
            'storage/framework/sessions',
            'storage/framework/views',
            'storage/logs',
            'bootstrap',
            'bootstrap/cache',
            'public',
            'public/storage',
            'database',
            'database/migrations',
            'database/seeders'
        ];
        
        foreach ($subFolders as $folder) {
            $path = "{$wwwPath}/{$folder}";
            $this->createDirectory($path);
        }
        
        \Log::info('Sous-dossiers créés', [
            'wwwPath' => $wwwPath,
            'subFolders' => $subFolders
        ]);
    }
    
    /**
     * Créer les fichiers par défaut
     */
    private function createDefaultFiles(string $wwwPath, string $companyName): void
    {
        // Créer un fichier index.html par défaut
        $this->createDefaultIndex($wwwPath, $companyName);
        
        // Créer un fichier .htaccess pour Apache
        $this->createHtaccess($wwwPath);
        
        // Créer un fichier .gitkeep pour les dossiers vides
        $this->createGitkeepFiles($wwwPath);
        
        \Log::info('Fichiers par défaut créés', [
            'wwwPath' => $wwwPath
        ]);
    }
    
    /**
     * Créer un fichier index.html par défaut
     */
    private function createDefaultIndex(string $wwwPath, string $companyName): void
    {
        $indexContent = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$companyName}</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; text-align: center; }
        .status { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 5px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Bienvenue chez {$companyName}</h1>
        <div class="status">
            ✅ Votre espace d'entreprise a été créé avec succès !
        </div>
        <div class="info">
            <strong>Informations techniques :</strong><br>
            • Dossier créé : {$wwwPath}<br>
            • Date de création : {$this->getCurrentDate()}
        </div>
        <p>Ce site est en cours de configuration. Votre équipe technique travaille pour finaliser l'installation.</p>
        <p>Vous recevrez bientôt un email avec vos informations de connexion.</p>
    </div>
</body>
</html>
HTML;
        
        $this->writeFileWithSudo("{$wwwPath}/public/index.html", $indexContent);
    }
    
    /**
     * Créer un fichier .htaccess pour Apache
     */
    private function createHtaccess(string $wwwPath): void
    {
        $htaccessContent = <<<APACHE
<IfModule mod_rewrite.c>
    RewriteEngine On
    
    # Rediriger vers le dossier public
    RewriteCond %{REQUEST_URI} !^/public/
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ /public/\$1 [L]
    
    # Gérer les routes Laravel dans le dossier public
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.*)$ public/index.php [L]
</IfModule>

# Sécurité
<Files ".env">
    Order allow,deny
    Deny from all
</Files>

<Files ".htaccess">
    Order allow,deny
    Deny from all
</Files>

# Protection des dossiers sensibles
<DirectoryMatch "^/(storage|database|bootstrap|vendor)">
    Order allow,deny
    Deny from all
</DirectoryMatch>
APACHE;
        
        $this->writeFileWithSudo("{$wwwPath}/.htaccess", $htaccessContent);
    }
    
    /**
     * Créer des fichiers .gitkeep pour les dossiers vides
     */
    private function createGitkeepFiles(string $wwwPath): void
    {
        $gitkeepDirs = [
            'storage/app/public',
            'storage/framework/cache',
            'storage/framework/sessions',
            'storage/framework/views',
            'storage/logs',
            'bootstrap/cache'
        ];
        
        foreach ($gitkeepDirs as $dir) {
            $gitkeepPath = "{$wwwPath}/{$dir}/.gitkeep";
            $this->writeFileWithSudo($gitkeepPath, '');
        }
    }
    
    /**
     * Écrire un fichier avec sudo
     */
    private function writeFileWithSudo(string $filePath, string $content): void
    {
        // Créer le dossier parent s'il n'existe pas
        $dir = dirname($filePath);
        if (!File::exists($dir)) {
            $this->createDirectory($dir);
        }
        
        // Écrire le fichier via un fichier temporaire
        $tempFile = tempnam(sys_get_temp_dir(), 'tenant_file_');
        file_put_contents($tempFile, $content);
        
        exec("sudo cp " . escapeshellarg($tempFile) . " " . escapeshellarg($filePath) . " 2>&1", $output, $returnCode);
        unlink($tempFile);
        
        if ($returnCode !== 0) {
            throw new \Exception("Impossible de créer le fichier $filePath: " . implode("\n", $output));
        }
        
        // Corriger les permissions du fichier
        exec("sudo chown www-data:www-data " . escapeshellarg($filePath) . " 2>&1");
        exec("sudo chmod 664 " . escapeshellarg($filePath) . " 2>&1");
        
        \Log::info('Fichier créé avec succès', [
            'filePath' => $filePath,
            'size' => strlen($content)
        ]);
    }
    
    /**
     * Obtenir la date actuelle formatée
     */
    private function getCurrentDate(): string
    {
        return date('d/m/Y H:i:s');
    }
    
    /**
     * Supprimer les dossiers d'un tenant
     */
    public function deleteTenantFolders(string $folderPath): bool
    {
        try {
            if (File::exists($folderPath)) {
                exec("sudo rm -rf " . escapeshellarg($folderPath) . " 2>&1", $output, $returnCode);
                
                if ($returnCode !== 0) {
                    \Log::error('Erreur lors de la suppression du dossier', [
                        'folderPath' => $folderPath,
                        'output' => implode("\n", $output)
                    ]);
                    return false;
                }
                
                \Log::info('Dossier tenant supprimé avec succès', [
                    'folderPath' => $folderPath
                ]);
                
                return true;
            }
            
            \Log::warning('Dossier tenant non trouvé pour suppression', [
                'folderPath' => $folderPath
            ]);
            return false;
            
        } catch (\Exception $e) {
            \Log::error('Exception lors de la suppression des dossiers', [
                'folderPath' => $folderPath,
                'error' => $e->getMessage()
            ]);
            throw new \Exception("Erreur lors de la suppression des dossiers: " . $e->getMessage());
        }
    }

    /**
     * Corrige les droits sur tous les sous-dossiers du tenant
     */
    public function fixPermissions(string $folderPath): void
    {
        if (!File::exists($folderPath)) {
            \Log::warning('Dossier non trouvé pour correction des permissions', [
                'folderPath' => $folderPath
            ]);
            return;
        }
        
        // Utiliser sudo pour définir les permissions
        exec("sudo chown -R www-data:www-data " . escapeshellarg($folderPath) . " 2>&1", $output, $returnCode);
        if ($returnCode !== 0) {
            \Log::warning("Impossible de changer le propriétaire de $folderPath", [
                'output' => implode("\n", $output)
            ]);
        }
        
        // Permissions différentes pour les dossiers et fichiers
        exec("sudo find " . escapeshellarg($folderPath) . " -type d -exec chmod 775 {} + 2>&1", $output, $returnCode);
        if ($returnCode !== 0) {
            \Log::warning("Impossible de changer les permissions des dossiers dans $folderPath", [
                'output' => implode("\n", $output)
            ]);
        }
        
        exec("sudo find " . escapeshellarg($folderPath) . " -type f -exec chmod 664 {} + 2>&1", $output, $returnCode);
        if ($returnCode !== 0) {
            \Log::warning("Impossible de changer les permissions des fichiers dans $folderPath", [
                'output' => implode("\n", $output)
            ]);
        }
        
        // Permissions spéciales pour certains dossiers Laravel
        $specialDirs = [
            'storage',
            'storage/app',
            'storage/app/public',
            'storage/framework',
            'storage/framework/cache',
            'storage/framework/sessions',
            'storage/framework/views',
            'storage/logs',
            'bootstrap/cache'
        ];
        
        foreach ($specialDirs as $dir) {
            $fullPath = rtrim($folderPath, '/') . '/' . $dir;
            if (File::exists($fullPath)) {
                exec("sudo chmod -R 775 " . escapeshellarg($fullPath) . " 2>&1");
            }
        }
        
        \Log::info("Permissions corrigées pour $folderPath");
    }

    /**
     * Vérifier si un dossier tenant existe
     */
    public function tenantFolderExists(string $folderPath): bool
    {
        return File::exists($folderPath) && File::isDirectory($folderPath);
    }

    /**
     * Obtenir la taille d'un dossier tenant
     */
    public function getTenantFolderSize(string $folderPath): int
    {
        if (!$this->tenantFolderExists($folderPath)) {
            return 0;
        }
        
        exec("du -sb " . escapeshellarg($folderPath) . " 2>/dev/null", $output, $returnCode);
        
        if ($returnCode === 0 && !empty($output[0])) {
            return (int) explode("\t", $output[0])[0];
        }
        
        return 0;
    }

    /**
     * Lister les dossiers tenants existants
     */
    public function listTenantFolders(): array
    {
        $basePath = '/home';
        $tenants = [];
        
        if (!File::exists($basePath)) {
            return $tenants;
        }
        
        $directories = File::directories($basePath);
        
        foreach ($directories as $directory) {
            $tenantName = basename($directory);
            
            // Vérifier si c'est un dossier tenant valide
            $wwwPath = $directory . '/htdocs';
            if (File::exists($wwwPath)) {
                $tenants[] = [
                    'name' => $tenantName,
                    'path' => $directory,
                    'www_path' => $wwwPath,
                    'size' => $this->getTenantFolderSize($directory),
                    'created_at' => File::lastModified($directory)
                ];
            }
        }
        
        return $tenants;
    }

    /**
     * Nettoyer les dossiers tenants orphelins
     */
    public function cleanupOrphanedTenantFolders(array $activeTenants): int
    {
        $existingFolders = $this->listTenantFolders();
        $cleaned = 0;
        
        foreach ($existingFolders as $folder) {
            $folderName = $folder['name'];
            
            // Vérifier si ce tenant existe encore dans la base de données
            if (!in_array($folderName, $activeTenants)) {
                try {
                    $this->deleteTenantFolders($folder['path']);
                    $cleaned++;
                    \Log::info('Dossier tenant orphelin supprimé', [
                        'folderName' => $folderName,
                        'folderPath' => $folder['path']
                    ]);
                } catch (\Exception $e) {
                    \Log::error('Erreur lors de la suppression du dossier orphelin', [
                        'folderName' => $folderName,
                        'folderPath' => $folder['path'],
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }
        
        return $cleaned;
    }

    /**
     * Créer une sauvegarde d'un dossier tenant
     */
    public function backupTenantFolder(string $folderPath, string $backupPath): bool
    {
        try {
            if (!$this->tenantFolderExists($folderPath)) {
                throw new \Exception("Le dossier tenant n'existe pas: $folderPath");
            }
            
            // Créer le dossier de sauvegarde si nécessaire
            $backupDir = dirname($backupPath);
            if (!File::exists($backupDir)) {
                exec("sudo mkdir -p " . escapeshellarg($backupDir) . " 2>&1", $output, $returnCode);
                if ($returnCode !== 0) {
                    throw new \Exception("Impossible de créer le dossier de sauvegarde: " . implode("\n", $output));
                }
            }
            
            // Créer l'archive tar.gz
            exec("sudo tar -czf " . escapeshellarg($backupPath) . " -C " . escapeshellarg(dirname($folderPath)) . " " . escapeshellarg(basename($folderPath)) . " 2>&1", $output, $returnCode);
            
            if ($returnCode !== 0) {
                throw new \Exception("Erreur lors de la création de la sauvegarde: " . implode("\n", $output));
            }
            
            \Log::info('Sauvegarde du dossier tenant créée', [
                'folderPath' => $folderPath,
                'backupPath' => $backupPath,
                'backupSize' => File::size($backupPath)
            ]);
            
            return true;
            
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la sauvegarde du dossier tenant', [
                'folderPath' => $folderPath,
                'backupPath' => $backupPath,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Restaurer un dossier tenant depuis une sauvegarde
     */
    public function restoreTenantFolder(string $backupPath, string $folderPath): bool
    {
        try {
            if (!File::exists($backupPath)) {
                throw new \Exception("Le fichier de sauvegarde n'existe pas: $backupPath");
            }
            
            // Supprimer le dossier existant s'il existe
            if ($this->tenantFolderExists($folderPath)) {
                $this->deleteTenantFolders($folderPath);
            }
            
            // Extraire l'archive
            $parentDir = dirname($folderPath);
            exec("sudo tar -xzf " . escapeshellarg($backupPath) . " -C " . escapeshellarg($parentDir) . " 2>&1", $output, $returnCode);
            
            if ($returnCode !== 0) {
                throw new \Exception("Erreur lors de la restauration: " . implode("\n", $output));
            }
            
            // Corriger les permissions
            $this->fixPermissions($folderPath);
            
            \Log::info('Dossier tenant restauré depuis la sauvegarde', [
                'backupPath' => $backupPath,
                'folderPath' => $folderPath
            ]);
            
            return true;
            
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la restauration du dossier tenant', [
                'backupPath' => $backupPath,
                'folderPath' => $folderPath,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}
