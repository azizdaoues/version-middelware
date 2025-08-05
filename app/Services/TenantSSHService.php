<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TenantSSHService
{
    /**
     * Créer un utilisateur SSH et son environnement chroot pour un tenant
     * CORRECTION: Avec support SSH et SFTP
     */
    public function createSSHUser(string $tenantName, string $subdomain): array
    {
        try {
            $username = $this->sanitizeUsername($tenantName);
            
            Log::info('Création utilisateur SSH demandée', [
                'tenant' => $tenantName,
                'username' => $username,
                'subdomain' => $subdomain
            ]);

            // Vérifier et supprimer l'utilisateur existant
            if ($this->userExists($username)) {
                Log::warning('Utilisateur SSH existe déjà, suppression en cours', [
                    'username' => $username
                ]);
                $this->removeSSHUser($username);
                sleep(2);
            }

            // 0. Vérifier et corriger les permissions du répertoire /home principal
            $this->ensureHomeDirectoryPermissions();
            
            // 1. Créer l'utilisateur SSH
            $this->createSSHUserAccount($username);
            
            // 2. Générer un mot de passe SSH sécurisé
            $sshPassword = $this->generateSecurePassword();
            
            // 3. Définir le mot de passe SSH
            $this->setSSHPassword($username, $sshPassword);
            
            // 4. Créer l'environnement chroot complet (avec binaires pour SSH)
            $this->createChrootEnvironment($username, $tenantName);
            
            // 5. Configurer SSH pour l'utilisateur (SSH + SFTP)
            $this->configureSSHForUser($username);
            
            Log::info('Utilisateur SSH et environnement chroot créés avec succès', [
                'tenant' => $tenantName,
                'username' => $username,
                'chroot_path' => "/home/$username"
            ]);
            
            return [
                'username' => $username,
                'tenant_name' => $tenantName,
                'chroot_path' => "/home/$username",
                'ssh_port' => $this->getSSHPortForUser($username),
                'ssh_password' => $sshPassword,
                'connection_info' => [
                    'ssh_command' => "ssh {$username}@{$subdomain}",
                    'sftp_command' => "sftp {$username}@{$subdomain}"
                ]
            ];
            
        } catch (Exception $e) {
            Log::error('Erreur lors de la création de l\'utilisateur SSH', [
                'tenant' => $tenantName,
                'username' => $username ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Vérifier l'existence d'un utilisateur
     */
    private function userExists(string $username): bool
    {
        exec("id {$username} 2>/dev/null", $output, $returnCode);
        $exists = ($returnCode === 0);
        
        Log::info('Vérification existence utilisateur', [
            'username' => $username,
            'exists' => $exists,
            'return_code' => $returnCode
        ]);
        
        return $exists;
    }
    
    /**
     * Vérifier et corriger les permissions du répertoire /home principal
     */
    private function ensureHomeDirectoryPermissions(): void
    {
        try {
            // Vérifier que /home est détenu par root (requis pour SSH chroot)
            $homeOwner = posix_getpwuid(fileowner('/home'));
            if ($homeOwner['name'] !== 'root') {
                exec("sudo chown root:root /home 2>&1", $output, $returnCode);
                if ($returnCode !== 0) {
                    Log::warning('Erreur correction propriétaire /home', ['output' => $output]);
                }
            }
            
            $homePerms = fileperms('/home') & 0777;
            if ($homePerms !== 0755) {
                exec("sudo chmod 755 /home 2>&1", $output, $returnCode);
                if ($returnCode !== 0) {
                    Log::warning('Erreur correction permissions /home', ['output' => $output]);
                }
            }
            
            Log::info('Permissions /home vérifiées et corrigées');
            
        } catch (Exception $e) {
            Log::warning('Erreur vérification permissions /home', [
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Sanitizer le nom d'utilisateur
     */
    private function sanitizeUsername(string $tenantName): string
    {
        // Convertir en minuscules et remplacer les caractères non-alphanumériques
        $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $tenantName));
        
        // Limiter la longueur à 20 caractères maximum
        if (strlen($username) > 20) {
            $username = substr($username, 0, 20);
        }
        
        // S'assurer que le nom commence par une lettre
        if (!preg_match('/^[a-z]/', $username)) {
            $username = 'u_' . $username;
        }
        
        return rtrim($username, '_');
    }
    
    /**
     * Créer le compte utilisateur SSH
     */
    private function createSSHUserAccount(string $username): void
    {
        try {
            // Créer l'utilisateur avec un shell complet pour SSH
            $createUserCmd = "sudo useradd -m -s /bin/bash {$username} 2>&1";
            exec($createUserCmd, $output, $returnCode);
            
            if ($returnCode !== 0) {
                $error = implode("\n", $output);
                Log::error('Erreur création utilisateur', [
                    'username' => $username,
                    'command' => $createUserCmd,
                    'output' => $output,
                    'return_code' => $returnCode
                ]);
                throw new Exception("Erreur lors de la création de l'utilisateur SSH: {$error}");
            }

            // Créer le répertoire .ssh
            $sshCommands = [
                "mkdir -p /home/{$username}/.ssh",
                "chown {$username}:{$username} /home/{$username}/.ssh",
                "chmod 700 /home/{$username}/.ssh"
            ];
            
            foreach ($sshCommands as $command) {
                exec("sudo {$command} 2>&1", $sshOutput, $sshReturnCode);
                if ($sshReturnCode !== 0) {
                    Log::warning('Erreur configuration .ssh', [
                        'username' => $username,
                        'command' => $command,
                        'output' => $sshOutput
                    ]);
                }
            }
            
            Log::info('Compte utilisateur SSH créé', ['username' => $username]);
            
        } catch (Exception $e) {
            throw new Exception("Erreur création compte SSH pour {$username}: " . $e->getMessage());
        }
    }
    
    /**
     * Créer l'environnement chroot complet pour SSH et SFTP
     */
    private function createChrootEnvironment(string $username, string $tenantName): void
    {
        try {
            $chrootPath = "/home/$username";
            
            Log::info('Création environnement chroot complet', [
                'username' => $username,
                'tenant_name' => $tenantName,
                'chroot_path' => $chrootPath
            ]);
            
            $this->createChrootStructure($chrootPath);
            $this->copySystemBinariesForSSH($chrootPath, $username, $tenantName);
            $this->setChrootPermissions($chrootPath, $username);
            
            Log::info('Environnement chroot créé avec succès', [
                'username' => $username,
                'tenant_name' => $tenantName,
                'chroot_path' => $chrootPath
            ]);
            
        } catch (Exception $e) {
            Log::error('Erreur création environnement chroot', [
                'username' => $username,
                'tenant_name' => $tenantName,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    /**
     * Créer la structure complète du chroot pour SSH
     */
    private function createChrootStructure(string $chrootPath): void
    {
        // Structure complète pour SSH chroot
        $directories = [
            'bin', 'etc', 'lib', 'lib64', 'usr/bin', 'usr/lib', 'usr/lib64',
            'tmp', 'htdocs', 'dev', 'proc', 'var/log'
        ];
        
        foreach ($directories as $dir) {
            $dirPath = "$chrootPath/$dir";
            exec("sudo mkdir -p {$dirPath} 2>&1", $output, $returnCode);
            
            if ($returnCode !== 0) {
                Log::warning('Erreur création répertoire chroot', [
                    'directory' => $dirPath,
                    'output' => $output
                ]);
            }
        }
        
        // Créer les devices essentiels
        $this->createEssentialDevices($chrootPath);
        
        Log::info('Structure chroot créée', [
            'chroot_path' => $chrootPath,
            'directories' => count($directories)
        ]);
    }
    
    /**
     * Créer les devices essentiels dans /dev
     */
    private function createEssentialDevices(string $chrootPath): void
    {
        $devices = [
            ['null', 'c', '1', '3'],
            ['zero', 'c', '1', '5'],
            ['random', 'c', '1', '8'],
            ['urandom', 'c', '1', '9']
        ];
        
        foreach ($devices as [$name, $type, $major, $minor]) {
            exec("sudo mknod {$chrootPath}/dev/{$name} {$type} {$major} {$minor} 2>/dev/null");
            exec("sudo chmod 666 {$chrootPath}/dev/{$name} 2>/dev/null");
        }
    }
    
    /**
     * Copier les binaires système nécessaires pour SSH
     */
    private function copySystemBinariesForSSH(string $chrootPath, string $username, string $tenantName): void
    {
        try {
            // Binaires essentiels pour SSH
            $essentialBinaries = [
                '/bin/bash',
                '/bin/sh',
                '/bin/ls',
                '/bin/cat',
                '/bin/echo',
                '/bin/pwd',
                '/bin/mkdir',
                '/bin/rm',
                '/bin/cp',
                '/bin/mv',
                '/usr/bin/nano',
                '/usr/bin/vi'
            ];
            
            foreach ($essentialBinaries as $binary) {
                if (file_exists($binary)) {
                    $targetDir = dirname($chrootPath . $binary);
                    exec("sudo mkdir -p {$targetDir} 2>&1");
                    exec("sudo cp {$binary} {$chrootPath}{$binary} 2>&1", $output, $returnCode);
                    
                    if ($returnCode === 0) {
                        Log::info('Binaire copié', ['binary' => $binary]);
                        // Copier les dépendances
                        $this->copyBinaryDependencies($binary, $chrootPath);
                    } else {
                        Log::warning('Impossible de copier le binaire', [
                            'binary' => $binary,
                            'output' => $output
                        ]);
                    }
                }
            }
            
            // Copier les fichiers de configuration
            $this->copySystemConfigFiles($chrootPath, $username, $tenantName);
            
            Log::info('Binaires système copiés pour SSH');
            
        } catch (Exception $e) {
            Log::error('Erreur copie binaires système', [
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Copier les dépendances d'un binaire
     */
    private function copyBinaryDependencies(string $binary, string $chrootPath): void
    {
        try {
            exec("ldd {$binary} 2>/dev/null", $output, $returnCode);
            
            if ($returnCode === 0) {
                foreach ($output as $line) {
                    // Extraire les chemins des bibliothèques
                    if (preg_match('/=>\s+(.+?)\s+\(/', $line, $matches)) {
                        $libPath = trim($matches[1]);
                        if (file_exists($libPath)) {
                            $targetDir = $chrootPath . dirname($libPath);
                            exec("sudo mkdir -p {$targetDir} 2>&1");
                            exec("sudo cp {$libPath} {$targetDir}/ 2>&1");
                        }
                    }
                    // Gérer les liens directs (ex: /lib64/ld-linux-x86-64.so.2)
                    elseif (preg_match('/^\s*(.+?)\s+\(/', $line, $matches)) {
                        $libPath = trim($matches[1]);
                        if (file_exists($libPath) && strpos($libPath, '/') === 0) {
                            $targetDir = $chrootPath . dirname($libPath);
                            exec("sudo mkdir -p {$targetDir} 2>&1");
                            exec("sudo cp {$libPath} {$targetDir}/ 2>&1");
                        }
                    }
                }
            }
        } catch (Exception $e) {
            Log::warning('Erreur copie dépendances', [
                'binary' => $binary,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Copier les fichiers de configuration système
     */
    private function copySystemConfigFiles(string $chrootPath, string $username, string $tenantName): void
    {
        $configFiles = [
            '/etc/passwd',
            '/etc/group',
            '/etc/hosts',
            '/etc/resolv.conf',
            '/etc/nsswitch.conf'
        ];
        
        foreach ($configFiles as $configFile) {
            if (file_exists($configFile)) {
                $targetPath = $chrootPath . $configFile;
                $targetDir = dirname($targetPath);
                exec("sudo mkdir -p {$targetDir} 2>&1");
                exec("sudo cp {$configFile} {$targetPath} 2>&1");
            }
        }
        
        // CORRECTION: Créer les fichiers de configuration dans le répertoire home de l'utilisateur dans le chroot
        $userHomeInChroot = $chrootPath . '/home/' . $username;
        exec("sudo mkdir -p {$userHomeInChroot} 2>&1");
        
        // Créer un .bashrc personnalisé avec le nom du tenant
        $bashrc = "#!/bin/bash\n";
        $bashrc .= "# Bashrc pour environnement chroot - Tenant: {$tenantName}\n\n";
        
        // Variables d'environnement
        $bashrc .= "export PATH=/bin:/usr/bin\n";
        $bashrc .= "export HOME=/htdocs\n";
        $bashrc .= "export USER={$username}\n";
        $bashrc .= "export TENANT='{$tenantName}'\n";
        $bashrc .= "export SHELL=/bin/bash\n\n";
        
        // Prompt personnalisé avec le nom du tenant
        $bashrc .= "export PS1='\\[\\033[01;32m\\]{$tenantName}\\[\\033[00m\\]@\\[\\033[01;34m\\]chroot\\[\\033[00m\\]:\\[\\033[01;34m\\]\\w\\[\\033[00m\\]$ '\n\n";
        
        // Message de bienvenue
        $bashrc .= "# Fonction d'affichage du message de bienvenue\n";
        $bashrc .= "show_welcome() {\n";
        $bashrc .= "    clear\n";
        $bashrc .= "    echo -e '\\033[1;36m================================\\033[0m'\n";
        $bashrc .= "    echo -e '\\033[1;32m  Bienvenue {$tenantName}!\\033[0m'\n";
        $bashrc .= "    echo -e '\\033[1;36m================================\\033[0m'\n";
        $bashrc .= "    echo -e '\\033[1;33mTenant:\\033[0m {$tenantName}'\n";
        $bashrc .= "    echo -e '\\033[1;33mUtilisateur:\\033[0m {$username}'\n";
        $bashrc .= "    echo -e '\\033[1;33mRépertoire:\\033[0m /htdocs'\n";
        $bashrc .= "    echo -e '\\033[1;36m================================\\033[0m'\n";
        $bashrc .= "    echo ''\n";
        $bashrc .= "}\n\n";
        
        // Exécuter le message de bienvenue seulement pour les sessions interactives
        $bashrc .= "# Afficher le message de bienvenue pour les sessions interactives\n";
        $bashrc .= "case \$- in\n";
        $bashrc .= "    *i*) show_welcome && cd /htdocs ;;\n";
        $bashrc .= "esac\n\n";
        
        // Aliases utiles
        $bashrc .= "# Aliases utiles\n";
        $bashrc .= "alias ll='ls -la'\n";
        $bashrc .= "alias la='ls -A'\n";
        $bashrc .= "alias l='ls -CF'\n";
        $bashrc .= "alias ..='cd ..'\n";
        $bashrc .= "alias home='cd /htdocs'\n\n";
        
        // Créer aussi un .profile
        $profile = "#!/bin/bash\n";
        $profile .= "# Profile pour environnement chroot\n";
        $profile .= "# Ce fichier est exécuté par bash lors de la connexion\n\n";
        $profile .= "if [ -f ~/.bashrc ]; then\n";
        $profile .= "    source ~/.bashrc\n";
        $profile .= "fi\n";
        
        // Créer un .bash_profile qui sera lu par bash lors de la connexion SSH
        $bashProfile = "#!/bin/bash\n";
        $bashProfile .= "# Bash profile pour environnement chroot\n";
        $bashProfile .= "# Ce fichier est exécuté par bash lors de la connexion SSH\n\n";
        $bashProfile .= "if [ -f ~/.bashrc ]; then\n";
        $bashProfile .= "    source ~/.bashrc\n";
        $bashProfile .= "fi\n";
        
        // Écrire les fichiers temporaires
        $tempFiles = [
            '/tmp/bashrc_' . $username => $bashrc,
            '/tmp/profile_' . $username => $profile,
            '/tmp/bash_profile_' . $username => $bashProfile
        ];
        
        foreach ($tempFiles as $tempFile => $content) {
            file_put_contents($tempFile, $content);
        }
        
        // Copier vers le chroot dans le bon répertoire home
        $copyCommands = [
            "cp /tmp/bashrc_{$username} {$userHomeInChroot}/.bashrc",
            "cp /tmp/profile_{$username} {$userHomeInChroot}/.profile", 
            "cp /tmp/bash_profile_{$username} {$userHomeInChroot}/.bash_profile",
            "cp /tmp/bashrc_{$username} {$chrootPath}/etc/bash.bashrc",  // Copie globale aussi
            "chown {$username}:{$username} {$userHomeInChroot}/.bashrc",
            "chown {$username}:{$username} {$userHomeInChroot}/.profile",
            "chown {$username}:{$username} {$userHomeInChroot}/.bash_profile",
            "chmod 644 {$userHomeInChroot}/.bashrc",
            "chmod 644 {$userHomeInChroot}/.profile", 
            "chmod 644 {$userHomeInChroot}/.bash_profile"
        ];
        
        foreach ($copyCommands as $command) {
            exec("sudo {$command} 2>&1", $output, $returnCode);
            if ($returnCode !== 0) {
                Log::warning('Erreur lors de la copie des fichiers de configuration', [
                    'command' => $command,
                    'output' => $output
                ]);
            }
        }
        
        // Nettoyer les fichiers temporaires
        foreach (array_keys($tempFiles) as $tempFile) {
            if (file_exists($tempFile)) {
                unlink($tempFile);
            }
        }
        
        Log::info('Fichiers de configuration copiés', [
            'username' => $username,
            'tenant_name' => $tenantName,
            'user_home_chroot' => $userHomeInChroot
        ]);
    }
    
    /**
     * Extraire le nom du tenant à partir du nom d'utilisateur
     */
    private function getTenantNameFromUsername(string $username): string
    {
        // Si le username commence par "u_", on l'enlève
        if (strpos($username, 'u_') === 0) {
            $tenantName = substr($username, 2);
        } else {
            $tenantName = $username;
        }
        
        // Remplacer les underscores par des espaces ou tirets
        $tenantName = str_replace('_', '-', $tenantName);
        
        // Capitaliser la première lettre
        return ucfirst($tenantName);
    }
    
    /**
     * Générer un mot de passe SSH sécurisé
     */
    private function generateSecurePassword(): string
    {
        return Str::random(12);
    }
    
    /**
     * Définir le mot de passe SSH
     */
    private function setSSHPassword(string $username, string $password): void
    {
        try {
            $tempFile = '/tmp/passwd_' . uniqid();
            file_put_contents($tempFile, "{$username}:{$password}");
            
            exec("sudo chpasswd < {$tempFile} 2>&1", $output, $returnCode);
            unlink($tempFile);
            
            if ($returnCode !== 0) {
                $error = implode("\n", $output);
                throw new Exception("Erreur définition mot de passe: {$error}");
            }
            
            Log::info('Mot de passe SSH défini avec succès', [
                'username' => $username
            ]);
            
        } catch (Exception $e) {
            Log::error('Erreur définition mot de passe SSH', [
                'username' => $username,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    /**
     * Configurer les permissions du chroot
     */
    private function setChrootPermissions(string $chrootPath, string $username): void
    {
        try {
            // Permissions strictes pour SSH chroot (requis par OpenSSH)
            $commands = [
                "chown root:root {$chrootPath}",
                "chmod 755 {$chrootPath}",
                "chown {$username}:{$username} {$chrootPath}/htdocs",
                "chmod 755 {$chrootPath}/htdocs",
                "chmod 1777 {$chrootPath}/tmp",  // tmp avec sticky bit
                "chown -R {$username}:{$username} {$chrootPath}/home/{$username}",  // CORRECTION: Répertoire home de l'utilisateur
                "chmod 755 {$chrootPath}/home/{$username}"
            ];
            
            foreach ($commands as $command) {
                exec("sudo {$command} 2>&1", $output, $returnCode);
                if ($returnCode !== 0) {
                    Log::warning('Erreur permission chroot', [
                        'command' => $command,
                        'output' => $output
                    ]);
                }
            }
            
            Log::info('Permissions chroot configurées', [
                'chroot_path' => $chrootPath,
                'username' => $username
            ]);
            
        } catch (Exception $e) {
            Log::error('Erreur configuration permissions chroot', [
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Configuration SSH pour utilisateur - SSH ET SFTP
     */
    private function configureSSHForUser(string $username): void
    {
        try {
            $chrootPath = "/home/{$username}";
            
            // Configuration SSH pour chroot avec support SSH et SFTP
            $sshConfig = "\n# Configuration chroot pour {$username}\n";
            $sshConfig .= "Match User {$username}\n";
            $sshConfig .= "    ChrootDirectory {$chrootPath}\n";
            $sshConfig .= "    AllowTcpForwarding no\n";
            $sshConfig .= "    X11Forwarding no\n";
            $sshConfig .= "    PasswordAuthentication yes\n";
            $sshConfig .= "    PermitTTY yes\n";
            // SUPPRESSION de ForceCommand internal-sftp pour permettre SSH
            $sshConfig .= "\n";

            // Vérifier si la configuration existe déjà
            $sshdConfigPath = '/etc/ssh/sshd_config';
            $currentConfig = file_get_contents($sshdConfigPath);
            
            if (strpos($currentConfig, "Match User {$username}") === false) {
                // Ajouter la configuration
                file_put_contents('/tmp/ssh_config_add', $sshConfig);
                exec("sudo tee -a {$sshdConfigPath} < /tmp/ssh_config_add 2>&1", $output, $returnCode);
                unlink('/tmp/ssh_config_add');
                
                if ($returnCode === 0) {
                    // Recharger SSH
                    exec("sudo systemctl reload ssh 2>&1", $reloadOutput, $reloadReturn);
                    
                    Log::info('Configuration SSH ajoutée', [
                        'username' => $username,
                        'reload_success' => $reloadReturn === 0,
                        'ssh_enabled' => true,
                        'sftp_enabled' => true
                    ]);
                } else {
                    Log::error('Erreur ajout configuration SSH', [
                        'username' => $username,
                        'output' => $output
                    ]);
                }
            } else {
                Log::info('Configuration SSH déjà présente', ['username' => $username]);
            }
            
        } catch (Exception $e) {
            Log::error('Erreur configuration SSH', [
                'username' => $username,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Obtenir le port SSH pour l'utilisateur
     */
    private function getSSHPortForUser(string $username): int
    {
        return 22; // Port SSH standard
    }
    
    /**
     * Supprimer l'utilisateur SSH avec nettoyage complet
     */
    public function removeSSHUser(string $username): void
    {
        try {
            Log::info('Suppression utilisateur SSH', ['username' => $username]);
            
            // Tuer tous les processus de l'utilisateur
            exec("sudo pkill -u {$username} 2>/dev/null");
            sleep(1);
            
            // Supprimer l'utilisateur et son répertoire
            exec("sudo userdel -r {$username} 2>&1", $output, $returnCode);
            
            // Nettoyer la configuration SSH
            $this->removeSSHConfig($username);
            
            // Forcer la suppression du répertoire s'il reste
            exec("sudo rm -rf /home/{$username} 2>/dev/null");
            
            Log::info('Utilisateur SSH supprimé', [
                'username' => $username,
                'userdel_success' => $returnCode === 0
            ]);
            
        } catch (Exception $e) {
            Log::error('Erreur suppression utilisateur SSH', [
                'username' => $username,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Supprimer la configuration SSH d'un utilisateur
     */
    private function removeSSHConfig(string $username): void
    {
        try {
            $sshdConfigPath = '/etc/ssh/sshd_config';
            $configContent = file_get_contents($sshdConfigPath);
            
            // Supprimer la section de configuration pour cet utilisateur
            $pattern = "/\n# Configuration chroot pour {$username}\nMatch User {$username}.*?\n\n/s";
            $newContent = preg_replace($pattern, "", $configContent);
            
            if ($newContent !== $configContent) {
                file_put_contents($sshdConfigPath, $newContent);
                exec("sudo systemctl reload ssh 2>&1");
                Log::info('Configuration SSH supprimée', ['username' => $username]);
            }
            
        } catch (Exception $e) {
            Log::warning('Erreur suppression config SSH', [
                'username' => $username,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Tester la connexion SSH et SFTP pour un utilisateur
     */
    public function testUserConnections(string $username, string $password, string $hostname = 'localhost'): array
    {
        $results = [
            'ssh' => false,
            'sftp' => false,
            'errors' => []
        ];

        try {
            // Test SSH (connexion rapide avec commande simple)
            $sshCmd = "sshpass -p '{$password}' ssh -o StrictHostKeyChecking=no -o ConnectTimeout=10 {$username}@{$hostname} 'echo SSH_OK' 2>&1";
            exec($sshCmd, $sshOutput, $sshReturn);
            
            if ($sshReturn === 0 && in_array('SSH_OK', $sshOutput)) {
                $results['ssh'] = true;
            } else {
                $results['errors']['ssh'] = implode("\n", $sshOutput);
            }

            // Test SFTP
            $sftpCmd = "sshpass -p '{$password}' sftp -o StrictHostKeyChecking=no -o ConnectTimeout=10 {$username}@{$hostname} <<< 'pwd' 2>&1";
            exec($sftpCmd, $sftpOutput, $sftpReturn);
            
            if ($sftpReturn === 0) {
                $results['sftp'] = true;
            } else {
                $results['errors']['sftp'] = implode("\n", $sftpOutput);
            }

        } catch (Exception $e) {
            $results['errors']['general'] = $e->getMessage();
        }

        return $results;
    }

    /**
     * Régénérer les fichiers de configuration pour un utilisateur existant
     * Utile si le nom du tenant a changé ou pour corriger les problèmes d'affichage
     */
    public function regenerateUserConfig(string $username, string $tenantName): bool
    {
        try {
            $chrootPath = "/home/{$username}";
            
            if (!$this->userExists($username)) {
                Log::error('Tentative de régénération config pour utilisateur inexistant', [
                    'username' => $username
                ]);
                return false;
            }

            Log::info('Régénération configuration utilisateur', [
                'username' => $username,
                'tenant_name' => $tenantName
            ]);

            // Recréer les fichiers de configuration avec le nouveau nom de tenant
            $this->copySystemConfigFiles($chrootPath, $username, $tenantName);
            
            // Redéfinir les permissions
            $this->setChrootPermissions($chrootPath, $username);

            Log::info('Configuration utilisateur régénérée avec succès', [
                'username' => $username,
                'tenant_name' => $tenantName
            ]);

            return true;

        } catch (Exception $e) {
            Log::error('Erreur lors de la régénération de la configuration', [
                'username' => $username,
                'tenant_name' => $tenantName,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Vérifier l'état d'un utilisateur SSH
     */
    public function getUserStatus(string $username): array
    {
        $status = [
            'exists' => false,
            'chroot_exists' => false,
            'config_files_exist' => false,
            'ssh_config_exists' => false,
            'details' => []
        ];

        try {
            // Vérifier l'existence de l'utilisateur
            $status['exists'] = $this->userExists($username);
            $status['details']['user_exists'] = $status['exists'];

            if ($status['exists']) {
                $chrootPath = "/home/{$username}";
                
                // Vérifier l'existence du chroot
                $status['chroot_exists'] = is_dir($chrootPath);
                $status['details']['chroot_path'] = $chrootPath;
                $status['details']['chroot_exists'] = $status['chroot_exists'];

                if ($status['chroot_exists']) {
                    // Vérifier les fichiers de configuration
                    $userHomeInChroot = $chrootPath . '/home/' . $username;
                    $configFiles = [
                        'bashrc' => $userHomeInChroot . '/.bashrc',
                        'profile' => $userHomeInChroot . '/.profile',
                        'bash_profile' => $userHomeInChroot . '/.bash_profile'
                    ];

                    $configExists = true;
                    foreach ($configFiles as $name => $file) {
                        $exists = file_exists($file);
                        $status['details']['config_files'][$name] = [
                            'path' => $file,
                            'exists' => $exists
                        ];
                        if (!$exists) {
                            $configExists = false;
                        }
                    }
                    $status['config_files_exist'] = $configExists;

                    // Vérifier la configuration SSH
                    $sshdConfigPath = '/etc/ssh/sshd_config';
                    if (file_exists($sshdConfigPath)) {
                        $sshConfig = file_get_contents($sshdConfigPath);
                        $status['ssh_config_exists'] = strpos($sshConfig, "Match User {$username}") !== false;
                    }
                }
            }

        } catch (Exception $e) {
            $status['error'] = $e->getMessage();
            Log::error('Erreur lors de la vérification du statut utilisateur', [
                'username' => $username,
                'error' => $e->getMessage()
            ]);
        }

        return $status;
    }
}
