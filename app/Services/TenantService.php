<?php

namespace App\Services;

use Exception;
use App\Models\Tenant;
use App\Models\Projet;
use App\Services\TenantFolderService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Auth\Events\Registered;
use App\Services\TenantDatabaseService;
use App\Services\TenantGitService;
use App\Services\TenantVhostService;
use App\Services\TenantEnvService;
use App\Services\TenantSSHService;
use Illuminate\Support\Str;

class TenantService
{
    protected $dbService;
    protected $gitService;
    protected $vhostService;
    protected $envService;
    protected $folderService;
    protected $sshService;

    public function __construct(
        TenantDatabaseService $dbService,
        TenantGitService $gitService,
        TenantVhostService $vhostService,
        TenantEnvService $envService,
        TenantFolderService $folderService,
        TenantSSHService $sshService
    ) {
        $this->dbService = $dbService;
        $this->gitService = $gitService;
        $this->vhostService = $vhostService;
        $this->envService = $envService;
        $this->folderService = $folderService;
        $this->sshService = $sshService;
    }

    public function createTenant(array $data)
    {
        // CORRECTION 1: S'assurer qu'il n'y a pas de transaction active au début
        $this->ensureNoActiveTransaction();

        // Générer le nom court à partir de company_name (mp)
        $mp = Str::slug($data['company_name'], '_');
        $subdomain = $mp;
        $databaseName = 'tenant_' . $mp;
        $databaseTestName = 'tenant_' . $mp . '_test';
        $projet = Projet::findOrFail($data['projet_id']);
        $domain = config('app.domain', 'localhost');

        $tenant = null;
        $sshInfo = null;
        $projectPath = null;

        try {
            \Log::info('Début création tenant', ['company' => $data['company_name'], 'subdomain' => $subdomain]);

            // === PHASE 1: INFRASTRUCTURE ===

            // 1. Création des bases de données
            \Log::info('Création des bases de données');
            $this->dbService->createDatabase($databaseName);
            $this->dbService->createDatabase($databaseTestName);

            // 2. Créer l'utilisateur SSH et l'environnement chroot
            \Log::info('Création utilisateur SSH');
            $sshInfo = $this->sshService->createSSHUser($data['company_name'], $subdomain);
            $chrootPath = $sshInfo['chroot_path'];

            // CORRECTION: Définir le chemin de base correctement
            $baseProjectPath = "$chrootPath/htdocs/www.$subdomain.localhost";

            // 3. Cloner le repository Git directement dans le chroot
            \Log::info('Clonage repository Git');
            $this->gitService->cloneRepository($projet->lien_git, $baseProjectPath);

            // CORRECTION: Le vrai chemin du projet après clonage (nom du projet depuis Git)
            $actualProjectPath = "$baseProjectPath/{$projet->nom_projet}";

            // VÉRIFICATION: S'assurer que le projet cloné existe bien
            if (!file_exists($actualProjectPath)) {
                // Essayer de trouver le dossier réellement créé
                $dirs = glob($baseProjectPath . '/*', GLOB_ONLYDIR);
                if (!empty($dirs)) {
                    $actualProjectPath = $dirs[0]; // Prendre le premier dossier trouvé
                    \Log::info('Chemin du projet détecté automatiquement', ['path' => $actualProjectPath]);
                } else {
                    throw new \Exception("Aucun dossier de projet trouvé après clonage dans $baseProjectPath");
                }
            }

            // Vérifier que composer.json existe dans le bon chemin
            if (!file_exists($actualProjectPath . '/composer.json')) {
                throw new \Exception("Le fichier composer.json n'existe pas dans : $actualProjectPath");
            }

            // 4. Configurer l'application Laravel clonée - UTILISER LE BON CHEMIN
            \Log::info('Configuration Laravel', ['project_path' => $actualProjectPath]);
            $this->envService->configureLaravelApp($actualProjectPath, $data['company_name'], $subdomain, $databaseName);

            // Installer les dépendances et configurer Laravel - UTILISER LE BON CHEMIN
            \Log::info('Installation dépendances');
            $this->setupLaravelProject($actualProjectPath);

            // 5. Créer le virtual host Apache
            \Log::info('Création virtual host');
            $this->vhostService->addHostEntry($subdomain);

            // 6. Configurer Nginx/SSL
            \Log::info('Configuration Nginx/SSL');
            $this->provisionNginxSSL($subdomain);

            // CORRECTION 2: S'assurer qu'il n'y a pas de transaction avant création tenant
            $this->ensureNoActiveTransaction();

            // 7. Création du tenant dans la base principale
            \Log::info('Création tenant en base');
            $tenant = $this->createTenantRecord($data, $subdomain, $databaseName, $actualProjectPath);

            // === PHASE 2: CONFIGURATION TENANT ===
            \Log::info('Configuration base tenant');
            $user = $this->setupTenantDatabase($tenant, $data, $projet);

            $loginUrl = "https://$subdomain.cokitana.ddnsfree.com";

            \Log::info('Création du tenant terminée avec succès', ['tenant_id' => $tenant->id]);

            return [
                'tenant_name' => $tenant->name,
                'login_url' => $loginUrl,
                'admin_email' => $user->email,
                'folder_path' => $actualProjectPath, // RETOURNER LE VRAI CHEMIN DU PROJET
                'subdomain' => $tenant->subdomain,
                'ssh_username' => $sshInfo['username'],
                'ssh_port' => $sshInfo['ssh_port'],
                'chroot_path' => $sshInfo['chroot_path'],
                'ssh_password' => $sshInfo['ssh_password'],
            ];

        } catch (\Exception $e) {
            // Nettoyage en cas d'erreur
            $this->cleanupFailedTenant($tenant, $sshInfo, $projectPath, $subdomain);

            \Log::error('Erreur lors de la création du tenant', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * CORRECTION 3: Nouvelle méthode pour s'assurer qu'il n'y a pas de transaction active
     */
    private function ensureNoActiveTransaction(): void
    {
        // Si une transaction est active, la terminer proprement
        while (DB::transactionLevel() > 0) {
            \Log::warning('Transaction active détectée, rollback en cours', [
                'level' => DB::transactionLevel()
            ]);
            try {
                DB::rollback();
            } catch (\Exception $e) {
                \Log::error('Erreur lors du rollback de transaction', [
                    'error' => $e->getMessage()
                ]);
                break; // Éviter une boucle infinie
            }
        }
        
        \Log::info('Aucune transaction active, ready to proceed', [
            'transaction_level' => DB::transactionLevel()
        ]);
    }

    /**
     * Créer l'enregistrement tenant en base (SANS TRANSACTION)
     */
    private function createTenantRecord(array $data, string $subdomain, string $databaseName, string $projectPath): Tenant
    {
        try {
            // CORRECTION 4: Vérification plus robuste des transactions
            if (DB::transactionLevel() > 0) {
                \Log::error('Transaction encore active lors de createTenantRecord', [
                    'level' => DB::transactionLevel()
                ]);
                // Forcer le rollback de toutes les transactions
                $this->ensureNoActiveTransaction();
                
                // Si on a encore une transaction après rollback, c'est un problème plus profond
                if (DB::transactionLevel() > 0) {
                    throw new \Exception('Impossible de fermer les transactions actives');
                }
            }

            \Log::info('Création du tenant record', [
                'subdomain' => $subdomain,
                'database' => $databaseName,
                'transaction_level_before' => DB::transactionLevel()
            ]);

            // CORRECTION 5: Utiliser une nouvelle connexion pour éviter les conflits
            $tenant = new Tenant();
            $tenant->name = $data['company_name'];
            $tenant->subdomain = $subdomain;
            $tenant->database = $databaseName;
            $tenant->folder_path = $projectPath;
            $tenant->is_active = true;
            $tenant->email = $data['admin_email'];
            $tenant->password = Hash::make($data['admin_password']);
            
            // Sauvegarder sans transaction explicite
            $tenant->save();

            \Log::info('Tenant record créé avec succès', [
                'tenant_id' => $tenant->id,
                'transaction_level_after' => DB::transactionLevel()
            ]);

            return $tenant;

        } catch (\Exception $e) {
            \Log::error('Erreur création tenant record', [
                'error' => $e->getMessage(),
                'transaction_level' => DB::transactionLevel(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Configuration de Laravel après clonage
     */
    private function setupLaravelProject(string $projectPath): void
    {
        // Vérifier que le chemin existe et contient les fichiers Laravel
        if (!file_exists($projectPath . '/composer.json')) {
            throw new \Exception("Le fichier composer.json n'existe pas dans : $projectPath");
        }

        // Installer les dépendances Composer
        exec("cd " . escapeshellarg($projectPath) . " && composer install --no-interaction --no-progress 2>&1", $outputComposer, $retComposer);
        if ($retComposer !== 0) {
            throw new \Exception('Erreur composer install : ' . implode(PHP_EOL, $outputComposer));
        }

        // Génération de la clé
        $this->envService->generateAppKey($projectPath);

        // Correction des permissions
        $this->setProjectPermissions($projectPath);
    }

    /**
     * Configuration des permissions du projet
     */
    private function setProjectPermissions(string $projectPath): void
    {
        exec('chown -R www-data:www-data ' . escapeshellarg($projectPath));
        exec('chmod -R 775 ' . escapeshellarg($projectPath));
        exec('chown www-data:www-data ' . escapeshellarg($projectPath . '/.env'));
        exec('chmod 664 ' . escapeshellarg($projectPath . '/.env'));
    }

    /**
     * Configuration Nginx/SSL
     */
    private function provisionNginxSSL(string $subdomain): void
    {
        $command = "sudo /usr/local/bin/provision_tenant.sh " . escapeshellarg($subdomain);
        \Log::info("Exécution du script de provisioning", ['command' => $command]);

        // Ajouter timeout et meilleur error handling
        $descriptorspec = [
            0 => ["pipe", "r"],
            1 => ["pipe", "w"],
            2 => ["pipe", "w"]
        ];

        $process = proc_open($command, $descriptorspec, $pipes);
        
        if (!is_resource($process)) {
            throw new \Exception("Impossible d'exécuter le script de provisioning");
        }

        // Fermer stdin
        fclose($pipes[0]);

        // Lire stdout et stderr
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        
        fclose($pipes[1]);
        fclose($pipes[2]);

        $returnCode = proc_close($process);

        // Toujours logger la sortie pour le débogage
        \Log::info("Sortie du script de provisioning", [
            'subdomain' => $subdomain,
            'returnCode' => $returnCode,
            'output' => $output,
            'error' => $error
        ]);

        if ($returnCode !== 0) {
            \Log::error("Erreur lors de la création du certificat/config Nginx pour $subdomain", [
                'output' => $output,
                'error' => $error,
                'returnCode' => $returnCode,
                'command' => $command
            ]);

            $logFile = "/var/log/tenant-provision/{$subdomain}.log";
            if (file_exists($logFile)) {
                $logContent = $this->tail($logFile, 50);
                \Log::error("Contenu du log de provisioning", [
                    'subdomain' => $subdomain,
                    'log_file' => $logFile,
                    'log_content' => $logContent
                ]);
            }

            // Créer un message d'erreur plus détaillé
            $errorMessage = "Erreur lors de la configuration Nginx/SSL pour le domaine $subdomain";
            
            // Prioriser l'erreur stderr, puis stdout
            $errorDetail = !empty($error) ? $error : $output;
            if (!empty($errorDetail)) {
                $lines = explode("\n", trim($errorDetail));
                $lastLines = array_slice($lines, -5); // 5 dernières lignes
                $errorMessage .= ". Détails: " . implode(" | ", $lastLines);
            }

            throw new \Exception($errorMessage);
        }
    }

    /**
     * Lire les dernières lignes d'un fichier (comme la commande tail)
     */
    private function tail(string $filename, int $lines = 10): string
    {
        if (!file_exists($filename)) {
            return "Fichier non trouvé: $filename";
        }

        if (!is_readable($filename)) {
            return "Fichier non lisible: $filename";
        }

        $file = file($filename, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($file === false) {
            return "Impossible de lire le fichier: $filename";
        }

        return implode("\n", array_slice($file, -$lines));
    }

    /**
     * Configuration de la base de données tenant (SANS TRANSACTION)
     */
     /**
     * Configuration de la base de données tenant (AVEC MIGRATIONS)
     */
    private function setupTenantDatabase(Tenant $tenant, array $data, Projet $projet)
    {
        // S'assurer qu'il n'y a pas de transaction avant configuration tenant
        $this->ensureNoActiveTransaction();

        // Configurer la connexion tenant
        $this->configureTenantConnection($tenant->database);

        try {
            \Log::info('Début configuration base tenant', ['tenant_id' => $tenant->id]);

            // CORRECTION 1: Exécuter d'abord les migrations tenant
            \Log::info('Exécution des migrations tenant');
            
            // Vérifier si un dossier de migrations tenant existe
            $tenantMigrationsPath = database_path('migrations/tenant');
            
            if (is_dir($tenantMigrationsPath)) {
                // Utiliser le chemin spécifique pour les migrations tenant
                \Artisan::call('migrate', [
                    '--database' => 'tenant',
                    '--path' => 'database/migrations/tenant',
                    '--force' => true,
                ]);
                \Log::info('Migrations tenant exécutées', ['path' => $tenantMigrationsPath]);
            } else {
                // Fallback: exécuter toutes les migrations sur la connexion tenant
                \Artisan::call('migrate', [
                    '--database' => 'tenant',
                    '--force' => true,
                ]);
                \Log::info('Migrations générales exécutées sur connexion tenant');
            }

            // CORRECTION 2: Vérifier que la table projets existe maintenant
            if (!$this->tableExists('projets', 'tenant')) {
                // Créer la table projets manuellement si elle n'existe pas
                $this->createProjetsTable();
            }

            // CORRECTION 3: Lancer le seeder ProjetSeeder seulement si nécessaire
            try {
                \Artisan::call('db:seed', [
                    '--database' => 'tenant',
                    '--class' => 'ProjetSeeder',
                    '--force' => true,
                ]);
                \Log::info('ProjetSeeder exécuté pour le tenant', ['tenant_id' => $tenant->id]);
            } catch (\Exception $e) {
                \Log::warning('ProjetSeeder échoué, mais continuation', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenant->id
                ]);
            }

            // Création de l'admin (sans transaction)
            $userId = DB::connection('tenant')->table('users')->insertGetId([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => Hash::make($data['admin_password']),
                'is_admin' => true,
                'tenant_id' => $tenant->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Ajout du projet initial dans tenant_projects (sans transaction)
            $this->addProjectToTenantDatabase($projet->id);

            $user = DB::connection('tenant')->table('users')->where('id', $userId)->first();

            // Déclencher l'événement Registered
            event(new Registered($user));

            \Log::info('Tenant et projet initial créés avec succès', [
                'tenant_id' => $tenant->id,
                'projet_id' => $projet->id
            ]);

            return $user;

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la configuration tenant database', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Vérifier si une table existe sur une connexion donnée
     */
    private function tableExists(string $tableName, string $connection = null): bool
    {
        try {
            $conn = $connection ? DB::connection($connection) : DB::connection();
            return $conn->getSchemaBuilder()->hasTable($tableName);
        } catch (\Exception $e) {
            \Log::error('Erreur vérification existence table', [
                'table' => $tableName,
                'connection' => $connection,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Créer manuellement la table projets si elle n'existe pas
     */
    private function createProjetsTable(): void
    {
        try {
            \Log::info('Création manuelle de la table projets');
            
            DB::connection('tenant')->statement("
                CREATE TABLE IF NOT EXISTS `projets` (
                    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                    `nom_projet` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
                    `description` text COLLATE utf8mb4_unicode_ci,
                    `lien_git` varchar(255) COLLATE utf8mb4_unicode_ci,
                    `status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'active',
                    `created_at` timestamp NULL DEFAULT NULL,
                    `updated_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `projets_nom_projet_unique` (`nom_projet`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Insérer le projet ERP par défaut si nécessaire
            $erpExists = DB::connection('tenant')
                ->table('projets')
                ->where('nom_projet', 'erp')
                ->exists();

            if (!$erpExists) {
                DB::connection('tenant')->table('projets')->insert([
                    'nom_projet' => 'erp',
                    'description' => 'Système ERP intégré',
                    'lien_git' => 'https://github.com/your-repo/erp.git',
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            \Log::info('Table projets créée manuellement avec succès');

        } catch (\Exception $e) {
            \Log::error('Erreur création manuelle table projets', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    /**
     * Configurer la connexion tenant
     */
    private function configureTenantConnection(string $databaseName): void
    {
        Config::set('database.connections.tenant.database', $databaseName);
        DB::purge('tenant');

        // Test de la connexion
        try {
            DB::connection('tenant')->getPdo();
            \Log::info('Connexion tenant configurée', ['database' => $databaseName]);
        } catch (\Exception $e) {
            \Log::error('Erreur configuration connexion tenant', [
                'database' => $databaseName,
                'error' => $e->getMessage()
            ]);
            throw new \Exception("Impossible de se connecter à la base tenant: {$databaseName}");
        }
    }

    /**
     * Ajouter un projet dans la table tenant_projects (SANS TRANSACTION)
     */
    private function addProjectToTenantDatabase(int $projetId): void
    {
        // Vérifier si le projet n'existe pas déjà
        $existingProject = DB::connection('tenant')
            ->table('tenant_projects')
            ->where('projet_id', $projetId)
            ->exists();

        if ($existingProject) {
            \Log::warning("Le projet $projetId existe déjà dans tenant_projects");
            return;
        }

        DB::connection('tenant')->table('tenant_projects')->insert([
            'projet_id' => $projetId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \Log::info('Projet ajouté dans tenant_projects', ['projet_id' => $projetId]);
    }

    /**
     * Ajouter un projet existant à un tenant
     */
    public function addProjectToTenant(int $tenantId, int $projetId): array
    {
        $tenant = null;
        $projet = null;

        try {
            $tenant = Tenant::findOrFail($tenantId);
            $projet = Projet::findOrFail($projetId);

            // Configurer la connexion tenant
            $this->configureTenantConnection($tenant->database);

            // Vérifier si le projet n'existe pas déjà pour ce tenant
            $existingProject = DB::connection('tenant')
                ->table('tenant_projects')
                ->where('projet_id', $projet->id)
                ->exists();

            if ($existingProject) {
                throw new \Exception("Le projet {$projet->name} existe déjà pour ce tenant");
            }

            // CORRECTION: Récupérer le dossier parent du tenant
            $tenantBaseDir = dirname($tenant->folder_path);
            $projectPath = $tenantBaseDir . '/' . $projet->name;

            // Opérations SANS transaction pour éviter les conflits

            // 1. Clonage du projet
            $this->gitService->cloneRepository($projet->lien_git, dirname($projectPath));

            // Le vrai chemin après clonage
            $realProjectPath = $projectPath;

            // 2. Migration avec préfixe (si applicable)
            $this->runProjectMigrations($projet);

            // 3. Ajout dans tenant_projects
            $this->addProjectToTenantDatabase($projet->id);

            // 4. Mise à jour Nginx
            $this->provisionNginxSSL($tenant->subdomain);

            \Log::info('Projet ajouté au tenant avec succès', [
                'tenant_id' => $tenantId,
                'projet_id' => $projetId,
                'project_path' => $realProjectPath
            ]);

            return [
                'success' => true,
                'message' => "Projet {$projet->name} ajouté avec succès au tenant {$tenant->name}",
                'project_path' => $realProjectPath
            ];

        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'ajout du projet au tenant', [
                'tenant_id' => $tenantId,
                'projet_id' => $projetId,
                'tenant_name' => $tenant ? $tenant->name : 'unknown',
                'projet_name' => $projet ? $projet->name : 'unknown',
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Exécuter les migrations d'un projet
     */
    private function runProjectMigrations(Projet $projet): void
    {
        $migrationPath = "database/migrations/{$projet->name}";
        if (file_exists(base_path($migrationPath))) {
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => $migrationPath,
                '--force' => true,
            ]);
            \Log::info('Migrations exécutées', ['projet' => $projet->name, 'path' => $migrationPath]);
        }
    }

    /**
     * Nettoyage en cas d'échec
     */
    private function cleanupFailedTenant($tenant, $sshInfo, $projectPath, $subdomain): void
    {
        try {
            // S'assurer qu'il n'y a pas de transaction active avant cleanup
            $this->ensureNoActiveTransaction();

            // Supprimer le tenant de la base si créé
            if ($tenant && $tenant->id) {
                $tenant->delete();
                \Log::info('Tenant supprimé lors du cleanup', ['tenant_id' => $tenant->id]);
            }

            // Autres nettoyages si nécessaire (fichiers, utilisateur SSH, etc.)
            // À implémenter selon vos besoins

        } catch (\Exception $e) {
            \Log::error('Erreur lors du cleanup', ['error' => $e->getMessage()]);
        }
    }
}
