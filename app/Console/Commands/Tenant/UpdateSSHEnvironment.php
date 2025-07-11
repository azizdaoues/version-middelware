<?php

namespace App\Console\Commands\Tenant;

use Illuminate\Console\Command;
use App\Models\Tenant;
use Illuminate\Support\Facades\Log;

class UpdateSSHEnvironment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:update-ssh-env {tenant? : Nom ou subdomain du tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mettre à jour l\'environnement SSH pour un tenant spécifique ou tous les tenants';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tenantIdentifier = $this->argument('tenant');

        if ($tenantIdentifier) {
            // Mettre à jour un tenant spécifique
            $tenant = Tenant::where('name', $tenantIdentifier)
                ->orWhere('subdomain', $tenantIdentifier)
                ->first();

            if (!$tenant) {
                $this->error("Tenant non trouvé : $tenantIdentifier");
                return 1;
            }

            $this->updateTenantEnvironment($tenant);
        } else {
            // Mettre à jour tous les tenants
            $tenants = Tenant::all();
            
            if ($tenants->isEmpty()) {
                $this->info('Aucun tenant trouvé.');
                return 0;
            }

            $this->info("Mise à jour de l'environnement SSH pour {$tenants->count()} tenant(s)...");
            
            foreach ($tenants as $tenant) {
                $this->updateTenantEnvironment($tenant);
            }
        }

        $this->info('Mise à jour terminée !');
        return 0;
    }

    private function updateTenantEnvironment(Tenant $tenant): void
    {
        $username = 'tenant_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $tenant->name));
        $chrootPath = "/home/$username";

        if (!is_dir($chrootPath)) {
            $this->warn("Répertoire chroot non trouvé pour $username");
            return;
        }

        // Créer le fichier .profile personnalisé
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

        $this->info("Environnement SSH mis à jour pour $username");
        Log::info('Environnement SSH mis à jour', [
            'tenant' => $tenant->name,
            'username' => $username
        ]);
    }
} 