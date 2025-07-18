<?php

namespace App\Console\Commands\Tenant;

use Illuminate\Console\Command;
use App\Models\Tenant;
use Illuminate\Support\Facades\Log;

class TestSSHPassword extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:test-ssh-password {tenant : Nom ou subdomain du tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tester et régénérer le mot de passe SSH pour un tenant';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tenantIdentifier = $this->argument('tenant');

        // Trouver le tenant
        $tenant = Tenant::where('name', $tenantIdentifier)
            ->orWhere('subdomain', $tenantIdentifier)
            ->first();

        if (!$tenant) {
            $this->error("Tenant non trouvé : $tenantIdentifier");
            return 1;
        }

        $username = 'tenant_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $tenant->name));
        
        $this->info("Tenant: {$tenant->name}");
        $this->info("Nom d'utilisateur SSH: $username");
        
        // Vérifier si l'utilisateur existe
        exec("id $username 2>&1", $output, $returnCode);
        if ($returnCode !== 0) {
            $this->error("L'utilisateur SSH $username n'existe pas !");
            return 1;
        }
        
        $this->info("✅ L'utilisateur SSH existe");
        
        // Générer un nouveau mot de passe
        $password = $this->generateSecurePassword();
        
        $this->info("Nouveau mot de passe généré: $password");
        
        // Définir le nouveau mot de passe
        $this->setSSHPassword($username, $password);
        
        $this->info("✅ Mot de passe SSH mis à jour !");
        $this->info("");
        $this->info("🔐 Informations de connexion SSH :");
        $this->info("   Utilisateur: $username");
        $this->info("   Mot de passe: $password");
        $this->info("   Port: 22");
        $this->info("");
        $this->info("Testez la connexion avec :");
        $this->info("ssh $username@localhost");
        
        return 0;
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
                    throw new \Exception("Erreur lors de la définition du mot de passe SSH: " . implode("\n", $output));
                }
            }
        }
        
        Log::info('Mot de passe SSH défini', [
            'username' => $username,
            'password_length' => strlen($password)
        ]);
    }
} 