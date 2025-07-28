<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TenantSSHService
{
    /**
     * Créer un utilisateur SSH et son environnement chroot pour un tenant
     * CORRECTION: Avec vérification et nettoyage des utilisateurs existants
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

            // CORRECTION 1: Vérifier et supprimer l'utilisateur existant
            if ($this->userExists($username)) {
                Log::warning('Utilisateur SSH existe déjà, suppression en cours', [
                    'username' => $username
                ]);
                $this->removeSSHUser($username);
                // Attendre que la suppression soit effective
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
            
            // 4. Créer l'environnement chroot (structure système uniquement)
            $this->createChrootEnvironment($username);
            
            // 5. Configurer SSH pour l'utilisateur
            $this->configureSSHForUser($username);
            
            Log::info('Utilisateur SSH et environnement chroot créés avec succès', [
                'tenant' => $tenantName,
                'username' => $username,
                'chroot_path' => "/home/$username"
            ]);
            
            return [
                'username' => $username,
                'chroot_path' => "/home/$username",
                'ssh_port' => $this->getSSHPortForUser($username),
                'ssh_password' => $sshPassword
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
     * CORRECTION 2: Nouvelle méthode pour vérifier l'existence d'un utilisateur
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
     * CORRECTION 3: Créer le compte utilisateur SSH avec meilleure gestion d'erreur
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
     * CORRECTION 4: Créer l'environnement chroot avec gestion d'erreur améliorée
     */
    private function createChrootEnvironment(string $username): void
    {
        try {
            $chrootPath = "/home/$username";
            
            Log::info('Création environnement chroot', [
                'username' => $username,
                'chroot_path' => $chrootPath
            ]);
            
            $this->createChrootStructure($chrootPath);
            $this->copyEssentialSystemFiles($chrootPath, $username);
            $this->setChrootPermissions($chrootPath, $username);
            
            Log::info('Environnement chroot créé avec succès', [
                'username' => $username,
                'chroot_path' => $chrootPath
            ]);
            
        } catch (Exception $e) {
            Log::error('Erreur création environnement chroot', [
                'username' => $username,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    /**
     * Créer la structure de base du chroot - VERSION SIMPLIFIÉE
     */
    private function createChrootStructure(string $chrootPath): void
    {
        // Structure minimale pour SSH chroot
        $directories = [
            'bin', 'etc', 'lib', 'lib64', 'tmp', 'htdocs'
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
        
        Log::info('Structure chroot créée', [
            'chroot_path' => $chrootPath,
            'directories' => count($directories)
        ]);
    }
    
    /**
     * CORRECTION 5: Copier seulement les fichiers système essentiels
     */
    private function copyEssentialSystemFiles(string $chrootPath, string $username): void
    {
        try {
            // Copier seulement bash et les bibliothèques essentielles
            $essentialBinaries = ['/bin/bash'];
            
            foreach ($essentialBinaries as $binary) {
                if (file_exists($binary)) {
                    exec("sudo cp {$binary} {$chrootPath}/bin/ 2>&1", $output, $returnCode);
                    if ($returnCode === 0) {
                        Log::info('Binaire copié', ['binary' => $binary]);
                        
                        // Copier les dépendances critiques
                        $this->copyBinaryDependencies($binary, $chrootPath);
                    }
                }
            }
            
            // Copier les fichiers de configuration minimaux
            $this->copyMinimalConfigFiles($chrootPath, $username);
            
            Log::info('Fichiers système essentiels copiés');
            
        } catch (Exception $e) {
            Log::error('Erreur copie fichiers système', [
                'error' => $e->getMessage()
            ]);
            // Ne pas lever d'exception, continuer même si certains fichiers échouent
        }
    }
    
    /**
     * Copier les dépendances d'un binaire - VERSION SIMPLIFIÉE
     */
    private function copyBinaryDependencies(string $binary, string $chrootPath): void
    {
        try {
            exec("ldd {$binary} 2>/dev/null", $output, $returnCode);
            
            if ($returnCode === 0) {
                foreach ($output as $line) {
                    if (preg_match('/=>\s+(.+?)\s+\(/', $line, $matches)) {
                        $libPath = trim($matches[1]);
                        if (file_exists($libPath)) {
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
     * Copier les fichiers de configuration minimaux
     */
    private function copyMinimalConfigFiles(string $chrootPath, string $username): void
    {
        $configFiles = [
            '/etc/passwd' => '/etc/passwd',
            '/etc/group' => '/etc/group'
        ];
        
        foreach ($configFiles as $source => $target) {
            if (file_exists($source)) {
                $targetPath = $chrootPath . $target;
                $targetDir = dirname($targetPath);
                exec("sudo mkdir -p {$targetDir} 2>&1");
                exec("sudo cp {$source} {$targetPath} 2>&1");
            }
        }
        
        // Créer un .bashrc simple
        $bashrc = "export PS1='{$username}@chroot:\\w$ '\necho 'Environnement chroot actif'\n";
        file_put_contents('/tmp/bashrc_temp', $bashrc);
        exec("sudo cp /tmp/bashrc_temp {$chrootPath}/etc/bash.bashrc 2>&1");
        exec("sudo rm /tmp/bashrc_temp 2>&1");
    }
    
    /**
     * Générer un mot de passe SSH sécurisé
     */
    private function generateSecurePassword(): string
    {
        return Str::random(12);
    }
    
    /**
     * CORRECTION 6: Définir le mot de passe SSH avec méthode simplifiée
     */
    private function setSSHPassword(string $username, string $password): void
    {
        try {
            // Méthode simple et fiable avec chpasswd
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
                "chmod 755 {$chrootPath}/htdocs"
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
     * CORRECTION 7: Configuration SSH simplifiée et sécurisée
     */
    private function configureSSHForUser(string $username): void
    {
        try {
            $chrootPath = "/home/{$username}";
            
            // Configuration SSH pour chroot
            $sshConfig = "\n# Configuration chroot pour {$username}\n";
            $sshConfig .= "Match User {$username}\n";
            $sshConfig .= "    ChrootDirectory {$chrootPath}\n";
            $sshConfig .= "    AllowTcpForwarding no\n";
            $sshConfig .= "    X11Forwarding no\n";
            $sshConfig .= "    PasswordAuthentication yes\n";
            $sshConfig .= "    PermitTTY yes\n";
            $sshConfig .= "    ForceCommand internal-sftp\n\n";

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
                        'reload_success' => $reloadReturn === 0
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
            // Ne pas lever d'exception, SSH peut fonctionner sans chroot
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
     * CORRECTION 8: Supprimer l'utilisateur SSH avec nettoyage complet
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
}
