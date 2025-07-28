<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

class TenantEnvService
{
    public function configureLaravelApp(string $folderPath, string $companyName, string $subdomain, string $databaseName)
    {
        try {
            \Log::info('Début configuration Laravel', ['tenant' => $subdomain, 'folder' => $folderPath]);
            
            // VÉRIFICATION: S'assurer que le dossier existe et contient les fichiers Laravel
            if (!file_exists($folderPath)) {
                throw new \Exception("Le dossier du projet n'existe pas : $folderPath");
            }
            
            if (!file_exists($folderPath . '/composer.json')) {
                throw new \Exception("Le fichier composer.json n'existe pas dans : $folderPath");
            }
            
            // 1. Copier .env.example vers .env si possible
            $envExamplePath = "$folderPath/.env.example";
            $envPath = "$folderPath/.env";
            if (file_exists($envExamplePath)) {
                exec("sudo cp $envExamplePath $envPath");
                exec("sudo chmod 664 $envPath");
                \Log::info("Copie de .env.example vers .env réussie", ['folder' => $folderPath]);
            } else {
                // Corrige les droits AVANT d'écrire le .env
                exec("sudo chown -R www-data:www-data " . escapeshellarg($folderPath) . " 2>&1");
                exec("sudo chmod -R 775 " . escapeshellarg($folderPath) . " 2>&1");

                // Générer un .env minimal si .env.example absent
                $envContent = "APP_NAME=\"$companyName\"\nAPP_ENV=local\nAPP_KEY=\nAPP_DEBUG=true\nAPP_URL=http://$subdomain.localhost:8000\nDB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_PORT=3306\nDB_DATABASE=$databaseName\nDB_USERNAME=root\nDB_PASSWORD=Root@1234\nSESSION_DRIVER=database\nCACHE_STORE=database\nQUEUE_CONNECTION=database\nMAIL_MAILER=log\n";
                $this->safeWriteEnv($envPath, $envContent);
                \Log::warning(".env.example absent, .env minimal généré", ['folder' => $folderPath]);
            }

            // 2. Vérifier que le .env existe
            if (!file_exists($envPath)) {
                \Log::error("Le fichier .env n'a pas pu être créé", ['folder' => $folderPath]);
                throw new \Exception("Le fichier .env n'a pas pu être créé dans $folderPath");
            }

            // 3. Adapter/ajouter les variables dans le .env
            $env = file_get_contents($envPath);
            $replacements = [
                'APP_NAME'         => 'APP_NAME="' . $companyName . '"',
                'APP_URL'          => 'APP_URL=http://www.' . $subdomain . '.localhost:8000',
                'DB_CONNECTION'    => 'DB_CONNECTION=mysql',
                'DB_HOST'          => 'DB_HOST=127.0.0.1',
                'DB_PORT'          => 'DB_PORT=3306',
                'DB_DATABASE'      => 'DB_DATABASE=' . $databaseName,
                'DB_USERNAME'      => 'DB_USERNAME=laravel',
                'DB_PASSWORD'      => 'DB_PASSWORD=root',
                'SESSION_DRIVER'   => 'SESSION_DRIVER=database',
                'CACHE_STORE'      => 'CACHE_STORE=database',
                'QUEUE_CONNECTION' => 'QUEUE_CONNECTION=database',
                'MAIL_MAILER'      => 'MAIL_MAILER=log',
            ];
            foreach ($replacements as $key => $value) {
                if (preg_match('/^' . preg_quote($key, '/') . '=.*/m', $env)) {
                    $env = preg_replace('/^' . preg_quote($key, '/') . '=.*/m', $value, $env);
                } else {
                    $env .= "\n" . $value;
                }
            }
            $this->safeWriteEnv($envPath, $env);
            \Log::info("Variables .env adaptées/ajoutées", ['folder' => $folderPath]);
            
            // 4. Configurer les permissions avant d'exécuter les commandes artisan
            exec("sudo chmod -R 775 " . escapeshellarg($folderPath));
            \Log::info('Permissions corrigées', ['folder' => $folderPath]);
            
            // 5. Installer les dépendances Composer dans le bon dossier
            $output = [];
            $returnCode = 0;
            \Log::info('Installation Composer dans le dossier : ' . $folderPath);
            exec("cd " . escapeshellarg($folderPath) . " && composer install --no-interaction 2>&1", $output, $returnCode);
            if ($returnCode !== 0) {
                \Log::warning('Impossible d\'installer les dépendances Composer', [
                    'folder' => $folderPath,
                    'output' => implode("\n", $output)
                ]);
            } else {
                \Log::info('Dépendances Composer installées', ['folder' => $folderPath]);
            }

            \Log::info('Après composer install', ['retComposer' => $returnCode, 'outputComposer' => $output]);

            // 6. Générer la clé Laravel
            \Log::info('Génération clé Laravel');
            // La génération se fait dans generateAppKey()

            // 7. Configurer la base de données et exécuter les migrations
            Config::set('database.connections.tenant.database', $databaseName);
            DB::purge('tenant');
            DB::reconnect('tenant');
            \Log::info('Connexion DB tenant configurée', ['database' => $databaseName]);
            \Artisan::call('migrate', [
                '--database' => 'tenant',
                '--force' => true,
            ]);
            \Log::info('Migrations exécutées', [
                'output' => \Artisan::output()
            ]);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la configuration de l\'application Laravel', [
                'folder' => $folderPath,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function runSeederAndStorageLink(string $folderPath)
    {
        try {
            // VÉRIFICATION: S'assurer qu'on est dans le bon dossier
            if (!file_exists($folderPath . '/artisan')) {
                throw new \Exception("Le fichier artisan n'existe pas dans : $folderPath");
            }
            
            // Nettoyer la base de données avant d'exécuter le seeder
            $output = [];
            $returnCode = 0;
            exec("cd " . escapeshellarg($folderPath) . " && php artisan migrate:fresh --seed --force 2>&1", $output, $returnCode);
            if ($returnCode !== 0) {
                \Log::warning('Impossible d\'exécuter migrate:fresh --seed', [
                    'folder' => $folderPath,
                    'output' => implode("\n", $output),
                    'returnCode' => $returnCode
                ]);
            } else {
                \Log::info('Base de données nettoyée et seeder exécuté avec succès', [
                    'folder' => $folderPath
                ]);
            }

            // Exécuter storage:link
            $output = [];
            $returnCode = 0;
            exec("cd " . escapeshellarg($folderPath) . " && php artisan storage:link 2>&1", $output, $returnCode);
            if ($returnCode !== 0) {
                \Log::warning('Impossible d\'exécuter storage:link', [
                    'folder' => $folderPath,
                    'output' => implode("\n", $output),
                    'returnCode' => $returnCode
                ]);
            } else {
                \Log::info('Storage link créé avec succès', [
                    'folder' => $folderPath
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'exécution du seeder et storage:link', [
                'folder' => $folderPath,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function finalizeTenantSetup(string $folderPath, string $subdomain)
    {
        // VÉRIFICATION: S'assurer qu'on est dans le bon dossier
        if (!file_exists($folderPath . '/composer.json')) {
            throw new \Exception("Le fichier composer.json n'existe pas dans : $folderPath");
        }
        
        // 1. Corriger les droits sur le dossier
        exec("sudo chown -R www-data:www-data " . escapeshellarg($folderPath));
        exec("sudo chmod -R 775 " . escapeshellarg($folderPath));
        \Log::info('Permissions corrigées', ['folder' => $folderPath]);
        
        // 2. Installer les dépendances Composer
        $output = [];
        $returnCode = 0;
        exec("cd " . escapeshellarg($folderPath) . " && sudo -u www-data composer install --no-interaction", $output, $returnCode);
        if ($returnCode !== 0) {
            \Log::warning('Impossible d\'installer les dépendances Composer', [
                'folder' => $folderPath,
                'output' => implode("\n", $output)
            ]);
        } else {
            \Log::info('Dépendances Composer installées', ['folder' => $folderPath]);
        }

        // 3. Générer la clé Laravel
        $output = [];
        $returnCode = 0;
        exec("cd " . escapeshellarg($folderPath) . " && sudo -u www-data php artisan key:generate --force", $output, $returnCode);
        if ($returnCode !== 0) {
             \Log::warning('Impossible de générer la clé Laravel', [
               'folder' => $folderPath,
               'output' => implode("\n", $output)
           ]);
        } else {
            \Log::info('Clé Laravel générée', ['folder' => $folderPath]);
         }

        // 4. Ajouter l'entrée dans /etc/hosts
        $hostsPath = '/etc/hosts';
        $entry = "127.0.0.1 www.$subdomain.localhost";
        $hosts = file_get_contents($hostsPath);
        if (strpos($hosts, $entry) === false) {
            $command = "echo \"$entry\" | sudo tee -a $hostsPath";
            exec($command, $output, $returnCode);
            if ($returnCode !== 0) {
                \Log::warning('Impossible d\'ajouter l\'entrée dans /etc/hosts', [
                    'subdomain' => $subdomain,
                    'entry' => $entry,
                    'output' => implode("\n", $output),
                    'returnCode' => $returnCode
                ]);
            } else {
                \Log::info('Entrée ajoutée dans /etc/hosts', [
                    'subdomain' => $subdomain,
                    'entry' => $entry
                ]);
            }
        } else {
            \Log::info('Entrée déjà présente dans /etc/hosts', [
                'subdomain' => $subdomain,
                'entry' => $entry
            ]);
        }
    }

    public function generateAppKey($tenantPath)
    {
        // VÉRIFICATION: S'assurer qu'on est dans le bon dossier
        if (!file_exists($tenantPath . '/artisan')) {
            throw new \Exception("Le fichier artisan n'existe pas dans $tenantPath");
        }
        
        $envPath = "$tenantPath/.env";

        // Vérifier que les fichiers nécessaires existent
        if (!file_exists($envPath)) {
            throw new \Exception("Le fichier .env n'existe pas dans $tenantPath");
        }

        // Lire le contenu actuel du .env
        $env = file_get_contents($envPath);

        // Supprimer un éventuel BOM UTF-8
        $env = preg_replace('/^\xEF\xBB\xBF/', '', $env);

        // Supprimer toutes les lignes APP_KEY existantes
        $env = preg_replace('/^APP_KEY=.*$/m', '', $env);

        // Supprimer les lignes vides en début de fichier
        $env = ltrim($env);

        // Générer une clé Laravel valide directement en PHP
        $key = 'base64:' . base64_encode(random_bytes(32));

        // Ajouter APP_KEY= tout en haut, avec la clé générée
        $env = "APP_KEY=$key\n" . $env;

        // Écrire le fichier sans BOM
        $this->safeWriteEnv($envPath, $env);

        // Vérifier les permissions
        exec("chown -R www-data:www-data " . escapeshellarg($tenantPath));
        exec("chmod -R 775 " . escapeshellarg($tenantPath));
        exec("chown www-data:www-data " . escapeshellarg($envPath));
        exec("chmod 664 " . escapeshellarg($envPath));

        // Log pour debug
        $firstBytes = bin2hex(substr(file_get_contents($envPath), 0, 4));
        \Log::info('Clé générée directement en PHP', [
            'firstBytes' => $firstBytes,
            'generatedKey' => $key,
            'env_content' => file_get_contents($envPath)
        ]);

        // Nettoyer le cache de configuration pour s'assurer que Laravel lit la nouvelle clé
        $cmdClear = 'cd ' . escapeshellarg($tenantPath) . ' && php artisan config:clear 2>&1';
        exec($cmdClear, $outputClear, $retClear);

        \Log::info('Cache config nettoyé', [
            'outputClear' => $outputClear,
            'retClear' => $retClear
        ]);

        // Vérifier que la clé a bien été écrite
        $envAfter = file_get_contents($envPath);
        if (!preg_match('/^APP_KEY=base64:/m', $envAfter)) {
            throw new \Exception('La clé d\'application n\'a pas été écrite correctement. Contenu du .env : ' . $envAfter);
        }

        \Log::info('Clé générée avec succès', [
            'tenantPath' => $tenantPath,
            'appKey' => $key
        ]);
    }

    public function runMigrationsAndSeeders($folderPath, $databaseName)
    {
        // VÉRIFICATION: S'assurer qu'on est dans le bon dossier
        if (!file_exists($folderPath . '/artisan')) {
            throw new \Exception("Le fichier artisan n'existe pas dans : $folderPath");
        }
        
        Config::set('database.connections.tenant.database', $databaseName);
        DB::purge('tenant');
        DB::reconnect('tenant');
        \Log::info('Connexion DB tenant configurée', ['database' => $databaseName]);
        \Artisan::call('migrate', [
            '--database' => 'tenant',
            '--force' => true,
        ]);
        \Log::info('Migrations exécutées', [
            'output' => \Artisan::output()
        ]);
        \Artisan::call('db:seed', [
            '--database' => 'tenant',
            '--class' => 'ProjetSeeder',
            '--force' => true,
        ]);
        \Log::info('ProjetSeeder exécuté pour le tenant', ['folder' => $folderPath]);
    }

    private function getDefaultEnvContent(string $companyName, string $subdomain, string $databaseName): string
    {
        $mainEnvPath = base_path('.env');
        $env = file_exists($mainEnvPath) ? file_get_contents($mainEnvPath) : '';
        if (!$env) {
            $env = "APP_NAME=\"$companyName\"\nAPP_ENV=local\nAPP_KEY=\nAPP_DEBUG=true\nAPP_URL=http://www.$subdomain.localhost:8000\n";
        }
        $replacements = [
            'APP_NAME' => 'APP_NAME="' . $companyName . '"',
            'APP_URL' => 'APP_URL=http://www.' . $subdomain . '.localhost:8000',
            'DB_DATABASE' => 'DB_DATABASE=' . $databaseName,
            'DB_USERNAME' => 'DB_USERNAME=laravel',
            'DB_PASSWORD' => 'DB_PASSWORD=root',
            'SESSION_DRIVER' => 'SESSION_DRIVER=file',
            'CACHE_DRIVER' => 'CACHE_DRIVER=file',
            'QUEUE_CONNECTION' => 'QUEUE_CONNECTION=sync',
        ];
        // Supprimer CACHE_STORE si présent
        $env = preg_replace('/^CACHE_STORE=.*/m', '', $env);
        foreach ($replacements as $key => $value) {
            if (preg_match('/^' . preg_quote($key, '/') . '=.*/m', $env)) {
                $env = preg_replace('/^' . preg_quote($key, '/') . '=.*/m', $value, $env);
            } else {
                $env .= "\n" . $value;
            }
        }
        // Nettoyer les lignes vides multiples
        $env = preg_replace("/\n{2,}/", "\n", $env);
        return $env;
    }

    private function updateEnvContent(string $envPath, string $companyName, string $subdomain, string $databaseName): void
    {
        if (!file_exists($envPath)) {
            throw new \Exception("Le fichier .env n'existe pas : $envPath");
        }

        $env = file_get_contents($envPath);
        $serverIp = getenv('SERVER_IP') ?: '168.231.116.65'; // Mets ici l'IP de ton serveur
        $replacements = [
            'APP_NAME' => 'APP_NAME="' . $companyName . '"',
            'APP_URL' => 'APP_URL=http://' . $serverIp,
            'DB_CONNECTION' => 'DB_CONNECTION=mysql',
            'DB_HOST' => 'DB_HOST=127.0.0.1',
            'DB_PORT' => 'DB_PORT=3306',
            'DB_DATABASE' => 'DB_DATABASE=' . $databaseName,
            'DB_USERNAME' => 'DB_USERNAME=root',
            'DB_PASSWORD' => 'DB_PASSWORD=Root@1234',
            'SESSION_DRIVER' => 'SESSION_DRIVER=file',
            'CACHE_DRIVER' => 'CACHE_DRIVER=file',
            'QUEUE_CONNECTION' => 'QUEUE_CONNECTION=sync',
            'MAIL_MAILER' => 'MAIL_MAILER=log',
        ];

        foreach ($replacements as $key => $value) {
            if (preg_match('/^' . preg_quote($key, '/') . '=.*/m', $env)) {
                $env = preg_replace('/^' . preg_quote($key, '/') . '=.*/m', $value, $env);
            } else {
                $env .= "\n" . $value;
            }
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'env_update_');
        file_put_contents($tempFile, $env);
        exec("sudo cp " . escapeshellarg($tempFile) . " " . escapeshellarg($envPath) . " 2>&1", $output, $returnCode);
        unlink($tempFile);

        if ($returnCode !== 0) {
            throw new \Exception("Impossible d'écrire le .env : " . implode("\n", $output));
        }
        // Corriger les permissions après modification
        exec("sudo chown www-data:www-data " . escapeshellarg($envPath) . " 2>&1");
        exec("sudo chmod 664 " . escapeshellarg($envPath) . " 2>&1");

        \Log::info("Variables .env mises à jour", ['folder' => dirname($envPath)]);
    }

    private function safeWriteEnv($envPath, $content) {
        $tempFile = tempnam(sys_get_temp_dir(), 'env_');
        file_put_contents($tempFile, $content);
        exec("sudo cp " . escapeshellarg($tempFile) . " " . escapeshellarg($envPath) . " 2>&1", $output, $returnCode);
        unlink($tempFile);
        exec("sudo chown www-data:www-data " . escapeshellarg($envPath) . " 2>&1");
        exec("sudo chmod 664 " . escapeshellarg($envPath) . " 2>&1");
        if ($returnCode !== 0) {
            throw new \Exception("Impossible d'écrire le .env : " . implode("\n", $output));
        }
    }
}
