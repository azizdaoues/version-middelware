<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class TenantSSHService
{
    /**
     * Créer un utilisateur SSH et son environnement chroot pour un tenant
     */
    public function createSSHUser(string $tenantName, string $subdomain)
    {
        try {
            $username = $this->sanitizeUsername($tenantName);
            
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
            
            Log::info('Utilisateur SSH et environnement chroot créés', [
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
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    /**
     * Vérifier et corriger les permissions du répertoire /home principal
     */
    private function ensureHomeDirectoryPermissions(): void
    {
        // Vérifier que /home est détenu par root (requis pour SSH chroot)
        $homeOwner = posix_getpwuid(fileowner('/home'));
        if ($homeOwner['name'] !== 'root') {
            exec("sudo chown root:root /home 2>&1", $output, $returnCode);
        }
        $homePerms = fileperms('/home') & 0777;
        if ($homePerms !== 0755) {
            exec("sudo chmod 755 /home 2>&1", $output, $returnCode);
        }
    }
    
    /**
     * Sanitizer le nom d'utilisateur
     */
    private function sanitizeUsername(string $tenantName): string
    {
        // Convertir en minuscules et remplacer les espaces par des underscores
        $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $tenantName));
        
        // Limiter la longueur
        if (strlen($username) > 20) {
            $username = substr($username, 0, 20);
        }
        
        // Retourner le nom sans préfixe
        return $username;
    }
    
    /**
     * Créer le compte utilisateur SSH
     */
    private function createSSHUserAccount(string $username): void
    {
        // Créer l'utilisateur avec un shell complet pour SSH
        $commands = [
            "useradd -m -s /bin/bash $username",
            "mkdir -p /home/$username/.ssh",
            "chown $username:$username /home/$username/.ssh",
            "chmod 700 /home/$username/.ssh"
        ];
        
        foreach ($commands as $command) {
            exec("sudo $command 2>&1", $output, $returnCode);
            if ($returnCode !== 0) {
                throw new Exception("Erreur lors de la création de l'utilisateur SSH: " . implode("\n", $output));
            }
        }
    }
    
    /**
     * Créer l'environnement chroot (structure système uniquement)
     */
    private function createChrootEnvironment(string $username): void
    {
        $chrootPath = "/home/$username";
        $this->createChrootStructure($chrootPath);
        $this->copySystemFiles($chrootPath, $username);
        $this->setChrootPermissions($chrootPath, $username);
    }
    
    /**
     * Créer la structure de base du chroot
     */
    private function createChrootStructure(string $chrootPath): void
    {
        $directories = [
            'bin', 'dev', 'etc', 'lib', 'lib64', 'proc', 'tmp', 'usr', 'var', 'htdocs'
        ];
        foreach ($directories as $dir) {
            exec("sudo mkdir -p $chrootPath/$dir 2>&1", $output, $returnCode);
            if ($returnCode !== 0) {
                throw new Exception("Erreur lors de la création de la structure chroot: " . implode("\n", $output));
            }
        }
    }
    
    /**
     * Copier les fichiers système nécessaires
     */
    private function copySystemFiles(string $chrootPath, string $username): void
    {
        // Copier les binaires essentiels pour SSH
        $binaries = ['bash', 'ls', 'cat', 'pwd', 'whoami', 'id', 'echo', 'clear', 'cd', 'mkdir', 'rm', 'cp', 'mv', 'nano', 'vim', 'less', 'more', 'grep', 'find', 'ps', 'top', 'htop'];
        
        foreach ($binaries as $binary) {
            if (file_exists("/bin/$binary")) {
                exec("sudo cp /bin/$binary $chrootPath/bin/ 2>&1", $output, $returnCode);
                
                // Copier les dépendances
                $deps = $this->getBinaryDependencies("/bin/$binary");
                foreach ($deps as $dep) {
                    if (file_exists($dep)) {
                        $targetDir = "$chrootPath" . dirname($dep);
                        exec("sudo mkdir -p $targetDir 2>&1");
                        exec("sudo cp $dep $targetDir/ 2>&1");
                    }
                }
            }
        }
        
        // Copier les binaires dans /usr/bin
        $usrBinaries = ['python3', 'php', 'git', 'curl', 'wget', 'unzip', 'tar', 'gzip'];
        foreach ($usrBinaries as $binary) {
            if (file_exists("/usr/bin/$binary")) {
                exec("sudo mkdir -p $chrootPath/usr/bin 2>&1");
                exec("sudo cp /usr/bin/$binary $chrootPath/usr/bin/ 2>&1", $output, $returnCode);
                
                // Copier les dépendances
                $deps = $this->getBinaryDependencies("/usr/bin/$binary");
                foreach ($deps as $dep) {
                    if (file_exists($dep)) {
                        $targetDir = "$chrootPath" . dirname($dep);
                        exec("sudo mkdir -p $targetDir 2>&1");
                        exec("sudo cp $dep $targetDir/ 2>&1");
                    }
                }
            }
        }
        
        // Copier les fichiers de configuration essentiels
        $configFiles = [
            '/etc/passwd' => '/etc/passwd',
            '/etc/group' => '/etc/group',
            '/etc/hosts' => '/etc/hosts',
            '/etc/resolv.conf' => '/etc/resolv.conf',
            '/etc/localtime' => '/etc/localtime'
        ];
        
        foreach ($configFiles as $source => $target) {
            if (file_exists($source)) {
                exec("sudo cp $source $chrootPath$target 2>&1");
            }
        }
        
        // Créer un fichier .bashrc personnalisé pour l'utilisateur
        $bashrc = "export PATH=/bin:/usr/bin:/usr/local/bin\n";
        $bashrc .= "export PS1='\\u@\\h:\\w\\$ '\n";
        $bashrc .= "export TERM=xterm\n";
        $bashrc .= "alias ll='ls -la'\n";
        $bashrc .= "alias la='ls -A'\n";
        $bashrc .= "alias l='ls -CF'\n";
        $bashrc .= "alias cdproject='cd /home/$username/www.$username.localhost'\n";
        $bashrc .= "echo 'Bienvenue dans votre environnement SSH !'\n";
        $bashrc .= "echo 'Votre projet se trouve dans : /home/$username/www.$username.localhost'\n";
        $bashrc .= "echo 'Utilisez \"cdproject\" pour y accéder directement'\n";
        
        file_put_contents('/tmp/bashrc', $bashrc);
        exec("sudo cp /tmp/bashrc $chrootPath/etc/bash.bashrc 2>&1");
        exec("sudo rm /tmp/bashrc 2>&1");
        
        // Créer un fichier .profile personnalisé pour l'utilisateur
        $profile = "#!/bin/bash\n";
        $profile .= "export PS1='\\u@\\h:\\w\\$ '\n";
        $profile .= "export TERM=xterm\n";
        $profile .= "export PATH=/bin:/usr/bin:/usr/local/bin\n";
        $profile .= "alias ll='ls -la'\n";
        $profile .= "alias la='ls -A'\n";
        $profile .= "alias l='ls -CF'\n";
        $profile .= "alias cdproject='cd /home/$username/www.$username.localhost'\n";
        $profile .= "echo 'Bienvenue dans votre environnement SSH !'\n";
        $profile .= "echo 'Votre projet se trouve dans : /home/$username/www.$username.localhost'\n";
        $profile .= "echo 'Utilisez \"cdproject\" pour y accéder directement'\n";
        
        file_put_contents('/tmp/profile', $profile);
        exec("sudo cp /tmp/profile $chrootPath/home/$username/.profile 2>&1");
        exec("sudo chown $username:$username $chrootPath/home/$username/.profile 2>&1");
        exec("sudo chmod 644 $chrootPath/home/$username/.profile 2>&1");
        exec("sudo rm /tmp/profile 2>&1");
        
        // Copier le dynamic linker essentiel pour bash
        if (file_exists('/lib64/ld-linux-x86-64.so.2')) {
            exec("sudo mkdir -p $chrootPath/lib64 2>&1");
            exec("sudo cp /lib64/ld-linux-x86-64.so.2 $chrootPath/lib64/ 2>&1");
        }
    }
    
    /**
     * Obtenir les dépendances d'un binaire
     */
    private function getBinaryDependencies(string $binary): array
    {
        $deps = [];
        exec("ldd $binary 2>/dev/null", $output);
        
        foreach ($output as $line) {
            if (preg_match('/=>\s+(.+)\s+\(/', $line, $matches)) {
                $deps[] = trim($matches[1]);
            }
        }
        
        return $deps;
    }
    
    /**
     * Générer un mot de passe SSH sécurisé
     */
    private function generateSecurePassword(): string
    {
        // Générer un mot de passe de 12 caractères avec majuscules, minuscules, chiffres et symboles
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $numbers = '0123456789';
        $symbols = '!@#$%^&*()_+-=[]{}|;:,.<>?';
        
        $password = '';
        
        // Assurer au moins un caractère de chaque type
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $symbols[random_int(0, strlen($symbols) - 1)];
        
        // Compléter avec des caractères aléatoires
        $allChars = $uppercase . $lowercase . $numbers . $symbols;
        for ($i = 4; $i < 12; $i++) {
            $password .= $allChars[random_int(0, strlen($allChars) - 1)];
        }
        
        // Mélanger les caractères
        return str_shuffle($password);
    }
    
    /**
     * Définir le mot de passe SSH pour un utilisateur
     */
    private function setSSHPassword(string $username, string $password): void
    {
        // Échapper les caractères spéciaux dans le mot de passe
        $escapedPassword = escapeshellarg($password);
        
        // Méthode 1: Utiliser chpasswd avec un fichier temporaire
        $tempFile = '/tmp/password_' . uniqid();
        file_put_contents($tempFile, "$username:$password");
        $command = "sudo chpasswd < $tempFile";
        exec($command, $output, $returnCode);
        unlink($tempFile);
        
        if ($returnCode !== 0) {
            // Méthode 2: Utiliser passwd en mode non-interactif
            $command = "echo '$password' | sudo passwd --stdin $username 2>&1";
            exec($command, $output, $returnCode);
            
            if ($returnCode !== 0) {
                // Méthode 3: Utiliser openssl pour générer un hash et l'appliquer
                $hashedPassword = crypt($password, '$6$' . bin2hex(random_bytes(16)));
                $command = "sudo usermod -p '$hashedPassword' $username 2>&1";
                exec($command, $output, $returnCode);
                
                if ($returnCode !== 0) {
                    throw new Exception("Erreur lors de la définition du mot de passe SSH: " . implode("\n", $output));
                }
            }
        }
        
        Log::info('Mot de passe SSH défini', [
            'username' => $username,
            'password_length' => strlen($password)
        ]);
    }
    
    /**
     * Configurer les permissions du chroot
     */
    private function setChrootPermissions(string $chrootPath, string $username): void
    {
        // Permissions strictes pour SSH chroot
        $commands = [
            "chown root:root $chrootPath",
            "chmod 755 $chrootPath"
        ];
        
        foreach ($commands as $command) {
            exec("sudo $command 2>&1", $output, $returnCode);
            if ($returnCode !== 0) {
                Log::warning("Commande échouée: $command", ['output' => $output]);
            }
        }
        
        // Permissions spéciales pour les binaires et libs
        $binaryCommands = [
            "chmod 755 $chrootPath/bin",
            "chmod 755 $chrootPath/lib",
            "chmod 755 $chrootPath/lib64",
            "chmod 755 $chrootPath/usr",
            "chmod 755 $chrootPath/etc"
        ];
        
        foreach ($binaryCommands as $command) {
            exec("sudo $command 2>&1", $output, $returnCode);
        }
        
        Log::info('Permissions chroot configurées', [
            'chroot_path' => $chrootPath,
            'username' => $username
        ]);
    }
    
    /**
     * Configurer SSH pour l'utilisateur
     */
    private function configureSSHForUser(string $username): void
    {
        $chrootPath = "/home/$username";
        $sshConfig = "Match User $username\n";
        $sshConfig .= "    ChrootDirectory $chrootPath\n";
        $sshConfig .= "    AllowTcpForwarding no\n";
        $sshConfig .= "    X11Forwarding no\n";
        $sshConfig .= "    PasswordAuthentication yes\n";
        $sshConfig .= "    PermitTTY yes\n";
        $sshConfig .= "    SetEnv PS1='\\u@\\h:\\w\\$ '\n\n";

        // Log l'utilisateur courant PHP
        $phpUser = exec('whoami');
        Log::info('Utilisateur courant PHP', ['user' => $phpUser]);

        // Log le contenu du fichier sshd_config avant
        $sshdConfigBefore = file_get_contents('/etc/ssh/sshd_config');
        Log::info('Contenu sshd_config avant', ['sshd_config' => $sshdConfigBefore]);

        // Vérifier si le bloc existe déjà
        if (strpos($sshdConfigBefore, "Match User $username") === false) {
            Log::info("Bloc SSH absent pour $username, ajout en cours.");
            file_put_contents('/tmp/ssh_config_addition', $sshConfig);
            exec("sudo tee -a /etc/ssh/sshd_config < /tmp/ssh_config_addition 2>&1", $outputTee, $retTee);
            exec("sudo rm /tmp/ssh_config_addition 2>&1", $outputRm, $retRm);
            exec("sudo systemctl reload ssh 2>&1", $outputReload, $retReload);

            // Log les sorties de chaque commande
            Log::info('Ajout SSH config', [
                'outputTee' => $outputTee,
                'retTee' => $retTee,
                'outputRm' => $outputRm,
                'retRm' => $retRm,
                'outputReload' => $outputReload,
                'retReload' => $retReload,
            ]);

            // Log le contenu du fichier sshd_config après
            $sshdConfigAfter = file_get_contents('/etc/ssh/sshd_config');
            Log::info('Contenu sshd_config après', ['sshd_config' => $sshdConfigAfter]);
        } else {
            Log::info("Bloc SSH déjà présent pour $username, pas d'ajout.");
        }
    }
    
    /**
     * Obtenir le port SSH pour l'utilisateur (optionnel)
     */
    private function getSSHPortForUser(string $username): int
    {
        // Par défaut, utiliser le port 22
        // Tu peux implémenter une logique pour assigner des ports différents si nécessaire
        return 22;
    }
    
    /**
     * Supprimer l'utilisateur SSH et son environnement chroot
     */
    public function removeSSHUser(string $username): void
    {
        try {
            $commands = [
                "userdel -r $username",
                "rm -rf /home/$username"
            ];
            
            foreach ($commands as $command) {
                exec("sudo $command 2>&1", $output, $returnCode);
                // On ignore les erreurs car l'utilisateur pourrait ne pas exister
            }
            
            Log::info('Utilisateur SSH et environnement chroot supprimés', ['username' => $username]);
            
        } catch (Exception $e) {
            Log::error('Erreur lors de la suppression de l\'utilisateur SSH', [
                'username' => $username,
                'error' => $e->getMessage()
            ]);
        }
    }
} 
