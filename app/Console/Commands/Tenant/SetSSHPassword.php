<?php

namespace App\Console\Commands\Tenant;

use Illuminate\Console\Command;
use App\Models\Tenant;
use Illuminate\Support\Facades\Hash;

class SetSSHPassword extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:ssh-password {tenant : Nom ou subdomain du tenant} {password? : Mot de passe SSH (optionnel, sera demandé si non fourni)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Définir le mot de passe SSH pour un tenant';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tenantIdentifier = $this->argument('tenant');
        $password = $this->argument('password');

        // Trouver le tenant
        $tenant = Tenant::where('name', $tenantIdentifier)
            ->orWhere('subdomain', $tenantIdentifier)
            ->first();

        if (!$tenant) {
            $this->error("Tenant non trouvé : $tenantIdentifier");
            return 1;
        }

        // Générer le nom d'utilisateur SSH
        $username = 'tenant_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $tenant->name));
        
        // Générer un mot de passe si non fourni
        if (!$password) {
            $password = $this->generateSecurePassword();
            $this->info("🔐 Mot de passe SSH généré automatiquement pour $username");
        } else {
            $confirmPassword = $this->secret("Confirmez le mot de passe SSH");
            
            if ($password !== $confirmPassword) {
                $this->error("Les mots de passe ne correspondent pas !");
                return 1;
            }
        }

        // Définir le mot de passe SSH
        try {
            $command = "echo '$username:$password' | sudo chpasswd";
            exec($command, $output, $returnCode);

            if ($returnCode === 0) {
                $this->info("✅ Mot de passe SSH défini avec succès pour $username");
                $this->line("📋 Informations de connexion :");
                $this->line("   Utilisateur : $username");
                $this->line("   Mot de passe : $password");
                $this->line("   Commande : ssh $username@localhost");
                $this->line("   Projet : /home/$username/www.{$tenant->subdomain}.localhost");
            } else {
                $this->error("❌ Erreur lors de la définition du mot de passe SSH");
                return 1;
            }
        } catch (\Exception $e) {
            $this->error("❌ Erreur : " . $e->getMessage());
            return 1;
        }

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
} 