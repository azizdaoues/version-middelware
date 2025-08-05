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
use App\Services\GoogleSheetsService;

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

            // NOUVEAU: Configurer le préfixe des tables dans config/database.php SEULEMENT
            \Log::info('Configuration du préfixe des tables Laravel');
            $this->configureLaravelTablePrefix($actualProjectPath, $projet->nom_projet);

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

            // NOUVEAU: Ajouter l'association tenant-projet dans la base globale
            \Log::info('Ajout de la relation tenant-projet dans la base globale');
            $this->addTenantProjectGlobal($tenant->id, $projet->id);

            // === PHASE 2: CONFIGURATION TENANT ===
            \Log::info('Configuration base tenant');
            $user = $this->setupTenantDatabase($tenant, $data, $projet, $actualProjectPath);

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
     * CORRIGÉ: Configurer le préfixe des tables dans le fichier config/database.php de Laravel SEULEMENT
     */
    private function configureLaravelTablePrefix(string $projectPath, string $projectName): void
    {
        try {
            \Log::info('Configuration du préfixe des tables Laravel pour le projet', [
                'project_path' => $projectPath,
                'project_name' => $projectName
            ]);

            $configDatabaseFile = $projectPath . '/config/database.php';
            $prefix = Str::slug($projectName, '_') . '_';

            if (file_exists($configDatabaseFile)) {
                \Log::info('Fichier config/database.php trouvé, configuration du préfixe');

                // Créer une sauvegarde
                $backupFile = $configDatabaseFile . '.backup.' . date('YmdHis');
                copy($configDatabaseFile, $backupFile);
                \Log::info('Sauvegarde créée', ['backup_file' => $backupFile]);

                // Lire le contenu du fichier
                $content = file_get_contents($configDatabaseFile);

                if ($content === false) {
                    throw new \Exception("Impossible de lire le fichier config/database.php");
                }

                // Modifier la configuration MySQL pour ajouter le préfixe
                if (strpos($content, "'prefix' => ''") !== false) {
                    // Remplacer le préfixe vide par le préfixe du projet
                    $content = str_replace(
                        "'prefix' => ''",
                        "'prefix' => env('DB_PREFIX', '{$prefix}')",
                        $content
                    );
                    \Log::info('Préfixe des tables configuré (remplacement)', ['prefix' => $prefix]);

                } elseif (preg_match("/'prefix'\s*=>\s*.+/", $content)) {
                    // Le préfixe existe déjà, le mettre à jour
                    $content = preg_replace(
                        "/'prefix'\s*=>\s*.+/",
                        "'prefix' => env('DB_PREFIX', '{$prefix}'),",
                        $content
                    );
                    \Log::info('Préfixe des tables mis à jour', ['prefix' => $prefix]);

                } else {
                    // Ajouter la ligne de préfixe dans la configuration mysql
                    $pattern = "/(mysql.*?=>\s*\[.*?'database'\s*=>\s*env\([^)]+\),)/s";
                    if (preg_match($pattern, $content)) {
                        $replacement = "$1\n            'prefix' => env('DB_PREFIX', '{$prefix}'),";
                        $content = preg_replace($pattern, $replacement, $content);
                        \Log::info('Ligne de préfixe ajoutée', ['prefix' => $prefix]);
                    } else {
                        // Fallback: ajouter après charset si database pattern non trouvé
                        $pattern = "/(mysql.*?=>\s*\[.*?'charset'\s*=>\s*[^,]+,)/s";
                        if (preg_match($pattern, $content)) {
                            $replacement = "$1\n            'prefix' => env('DB_PREFIX', '{$prefix}'),";
                            $content = preg_replace($pattern, $replacement, $content);
                            \Log::info('Ligne de préfixe ajoutée après charset', ['prefix' => $prefix]);
                        } else {
                            \Log::warning('Impossible de localiser la section mysql pour ajouter le préfixe');
                        }
                    }
                }

                // Sauvegarder le fichier modifié
                file_put_contents($configDatabaseFile, $content);
                \Log::info('Fichier config/database.php mis à jour avec le préfixe', ['prefix' => $prefix]);

            } else {
                \Log::warning('Fichier config/database.php non trouvé, création d\'un fichier basique');

                // Créer le dossier config s'il n'existe pas
                $configDir = $projectPath . '/config';
                if (!is_dir($configDir)) {
                    mkdir($configDir, 0755, true);
                }

                // Créer un fichier de configuration basique
                $databaseConfig = $this->generateBasicDatabaseConfig($prefix);
                file_put_contents($configDatabaseFile, $databaseConfig);

                \Log::info('Fichier config/database.php créé avec préfixe', [
                    'config_file' => $configDatabaseFile,
                    'prefix' => $prefix
                ]);
            }

            // Mettre à jour le fichier .env avec le préfixe
            $this->updateEnvWithPrefix($projectPath, $prefix);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la configuration du préfixe des tables Laravel', [
                'project_path' => $projectPath,
                'project_name' => $projectName,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw new \Exception('Impossible de configurer le préfixe des tables: ' . $e->getMessage());
        }
    }

    /**
     * NOUVEAU: Générer un fichier config/database.php basique avec préfixe
     */
    private function generateBasicDatabaseConfig(string $prefix): string
    {
        return <<<PHP
<?php

return [
    'default' => env('DB_CONNECTION', 'mysql'),

    'connections' => [
        'mysql' => [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => env('DB_PREFIX', '{$prefix}'),
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],
    ],

    'migrations' => 'migrations',

    'redis' => [
        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Illuminate\Support\Str::slug(env('APP_NAME', 'laravel'), '_').'_database_'),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD', null),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD', null),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
        ],
    ],
];
PHP;
    }

    /**
     * NOUVEAU: Mettre à jour le fichier .env avec le préfixe DB_PREFIX
     */
    private function updateEnvWithPrefix(string $projectPath, string $prefix): void
    {
        try {
            $envFile = $projectPath . '/.env';

            if (!file_exists($envFile)) {
                \Log::warning('Fichier .env non trouvé pour mise à jour du préfixe', ['env_file' => $envFile]);
                return;
            }

            $envContent = file_get_contents($envFile);
            if ($envContent === false) {
                throw new \Exception('Impossible de lire le fichier .env');
            }

            // Vérifier si DB_PREFIX existe déjà
            if (strpos($envContent, 'DB_PREFIX=') !== false) {
                // Mettre à jour la valeur existante
                $envContent = preg_replace('/^DB_PREFIX=.*$/m', "DB_PREFIX={$prefix}", $envContent);
                \Log::info('DB_PREFIX mis à jour dans .env', ['prefix' => $prefix]);
            } else {
                // Ajouter DB_PREFIX après les autres variables de base de données
                if (strpos($envContent, 'DB_DATABASE=') !== false) {
                    $envContent = preg_replace(
                        '/(DB_DATABASE=.*\n)/m',
                        "$1DB_PREFIX={$prefix}\n",
                        $envContent
                    );
                } else {
                    // Ajouter à la fin du fichier
                    $envContent = rtrim($envContent) . "\n\nDB_PREFIX={$prefix}\n";
                }
                \Log::info('DB_PREFIX ajouté dans .env', ['prefix' => $prefix]);
            }

            // Sauvegarder le fichier .env
            file_put_contents($envFile, $envContent);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la mise à jour du .env avec le préfixe', [
                'project_path' => $projectPath,
                'prefix' => $prefix,
                'error' => $e->getMessage()
            ]);
            // Ne pas faire échouer le processus pour cette erreur
        }
    }

    /**
     * NOUVEAU: Ajouter l'association tenant-projet dans la base de données globale
     */
    private function addTenantProjectGlobal(int $tenantId, int $projetId): void
    {
        try {
            // S'assurer qu'il n'y a pas de transaction active
            $this->ensureNoActiveTransaction();

            // Créer la table tenant_projects si elle n'existe pas dans la base globale
            $this->createTenantProjectsTableGlobal();

            // Vérifier si l'association n'existe pas déjà
            $existingAssociation = DB::table('tenant_projects')
                ->where('tenant_id', $tenantId)
                ->where('projet_id', $projetId)
                ->exists();

            if ($existingAssociation) {
                \Log::warning('Association tenant-projet existe déjà dans la base globale', [
                    'tenant_id' => $tenantId,
                    'projet_id' => $projetId
                ]);
                return;
            }

            // Insérer l'association dans la base globale
            DB::table('tenant_projects')->insert([
                'tenant_id' => $tenantId,
                'projet_id' => $projetId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            \Log::info('Association tenant-projet ajoutée dans la base globale', [
                'tenant_id' => $tenantId,
                'projet_id' => $projetId
            ]);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'ajout de l\'association tenant-projet globale', [
                'tenant_id' => $tenantId,
                'projet_id' => $projetId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * NOUVEAU: Créer la table tenant_projects dans la base de données globale si elle n'existe pas
     */
    private function createTenantProjectsTableGlobal(): void
    {
        try {
            // Vérifier si la table existe déjà dans la base globale
            if (DB::getSchemaBuilder()->hasTable('tenant_projects')) {
                \Log::info('Table tenant_projects existe déjà dans la base globale');
                return;
            }

            \Log::info('Création de la table tenant_projects dans la base globale');

            DB::statement("
                CREATE TABLE tenant_projects (
                    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                    tenant_id bigint(20) unsigned NOT NULL,
                    projet_id bigint(20) unsigned NOT NULL,
                    created_at timestamp NULL DEFAULT NULL,
                    updated_at timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (id),
                    KEY tenant_projects_tenant_id_index (tenant_id),
                    KEY tenant_projects_projet_id_index (projet_id),
                    UNIQUE KEY tenant_projects_tenant_projet_unique (tenant_id, projet_id),
                    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
                    FOREIGN KEY (projet_id) REFERENCES projets(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            \Log::info('Table tenant_projects créée avec succès dans la base globale');

        } catch (\Exception $e) {
            \Log::error('Erreur création table tenant_projects globale', [
                'error' => $e->getMessage()
            ]);
            throw new \Exception("Impossible de créer la table tenant_projects: " . $e->getMessage());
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
            $tenant->subscription_expire_at = now()->addDays(14);
            // Sauvegarder sans transaction explicite
            $tenant->save();

            (new GoogleSheetsService())->addUserRow($tenant);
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
     * CORRIGÉ: Configuration de la base de données tenant - utiliser seulement le préfixe database.php
     */
    private function setupTenantDatabase(Tenant $tenant, array $data, Projet $projet, string $actualProjectPath)
    {
        // S'assurer qu'il n'y a pas de transaction avant configuration tenant
        $this->ensureNoActiveTransaction();

        // Configurer la connexion tenant
        $this->configureTenantConnection($tenant->database);

        try {
            \Log::info('Début configuration base tenant', ['tenant_id' => $tenant->id]);

            // CORRIGÉ: Exécuter les migrations normales - Laravel utilisera automatiquement le préfixe via database.php
            \Log::info('Exécution des migrations du projet avec préfixe automatique via database.php', ['project_path' => $actualProjectPath]);
            $this->runOriginalProjectMigrations($actualProjectPath, $tenant->database);

            // Générer le préfixe pour vérifier l'existence de la table users
            $projectPrefix = Str::slug($projet->nom_projet, '_') . '_';
            $usersTableName = $projectPrefix . 'users';

            // Valider que la table users avec préfixe existe avant création de l'admin
            if (!$this->tableExists($usersTableName, 'tenant')) {
                throw new \Exception("La table {$usersTableName} n'existe pas après l'exécution des migrations");
            }

            // Création de l'admin dans la table avec préfixe (sans transaction)
            $userId = DB::connection('tenant')->table($usersTableName)->insertGetId([
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => Hash::make($data['admin_password']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $user = DB::connection('tenant')->table($usersTableName)->where('id', $userId)->first();

            // Déclencher l'événement Registered
            event(new Registered($user));

            \Log::info('Tenant créé avec succès - projet avec préfixe automatique', [
                'tenant_id' => $tenant->id,
                'projet_id' => $projet->id,
                'user_id' => $userId,
                'users_table' => $usersTableName,
                'table_prefix' => $projectPrefix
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
     * CORRIGÉ: Exécuter les migrations originales - Laravel appliquera automatiquement le préfixe
     */
    private function runOriginalProjectMigrations(string $projectPath, string $databaseName): void
    {
        try {
            // Chemin vers les migrations du projet cloné
            $migrationsPath = $projectPath . '/database/migrations';

            \Log::info('Vérification des migrations du projet cloné', [
                'migrations_path' => $migrationsPath,
                'exists' => file_exists($migrationsPath)
            ]);

            if (!file_exists($migrationsPath)) {
                \Log::warning('Aucun dossier de migrations trouvé dans le projet cloné', [
                    'path' => $migrationsPath
                ]);
                // Créer uniquement la table users minimale de secours
                $projectPrefix = Str::slug(basename($projectPath), '_') . '_';
                $this->createMinimalUsersTable($databaseName, $projectPrefix);
                return;
            }

            // Lister les fichiers de migration disponibles
            $migrationFiles = glob($migrationsPath . '/*.php');
            \Log::info('Fichiers de migration trouvés', [
                'count' => count($migrationFiles),
                'files' => array_map('basename', $migrationFiles)
            ]);

            if (empty($migrationFiles)) {
                \Log::warning('Aucun fichier de migration trouvé dans le projet cloné');
                // Créer uniquement la table users minimale de secours
                $projectPrefix = Str::slug(basename($projectPath), '_') . '_';
                $this->createMinimalUsersTable($databaseName, $projectPrefix);
                return;
            }

            // Le préfixe sera automatiquement appliqué par Laravel via la config database.php
            $projectPrefix = Str::slug(basename($projectPath), '_') . '_';
            \Log::info('Préfixe qui sera automatiquement appliqué par Laravel', ['prefix' => $projectPrefix]);

            // Utiliser exec() avec cd pour exécuter depuis le dossier du projet cloné
            $dbHost = config('database.connections.mysql.host');
            $dbPort = config('database.connections.mysql.port');
            $dbUsername = config('database.connections.mysql.username');
            $dbPassword = config('database.connections.mysql.password');

            // Construire la commande pour exécuter les migrations avec préfixe automatique
            $command = sprintf(
                'cd %s && DB_HOST=%s DB_PORT=%s DB_DATABASE=%s DB_USERNAME=%s DB_PASSWORD=%s DB_PREFIX=%s php artisan migrate --force 2>&1',
                escapeshellarg($projectPath),
                escapeshellarg($dbHost),
                escapeshellarg($dbPort),
                escapeshellarg($databaseName),
                escapeshellarg($dbUsername),
                escapeshellarg($dbPassword),
                escapeshellarg($projectPrefix)
            );

            \Log::info('Exécution des migrations originales avec préfixe automatique', [
                'command' => preg_replace('/DB_PASSWORD=[^ ]+/', 'DB_PASSWORD=***', $command),
                'project_path' => $projectPath,
                'table_prefix' => $projectPrefix
            ]);

            exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                \Log::error('Erreur lors de l\'exécution des migrations originales', [
                    'return_code' => $returnCode,
                    'output' => implode("\n", $output),
                    'project_path' => $projectPath,
                    'table_prefix' => $projectPrefix
                ]);

                // En cas d'échec, créer la table users minimale avec préfixe
                $this->createMinimalUsersTable($databaseName, $projectPrefix);
                return;
            }

            \Log::info('Migrations originales exécutées avec succès - préfixe appliqué automatiquement', [
                'output' => implode("\n", $output),
                'database' => $databaseName,
                'table_prefix' => $projectPrefix
            ]);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'exécution des migrations originales', [
                'project_path' => $projectPath,
                'database' => $databaseName,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // En cas d'erreur, créer la table users minimale
            $projectPrefix = Str::slug(basename($projectPath), '_') . '_';
            $this->createMinimalUsersTable($databaseName, $projectPrefix);
        }
    }

    /**
     * CORRIGÉ: Créer uniquement la table users minimale de secours avec préfixe
     */
    private function createMinimalUsersTable(string $databaseName, string $prefix = ''): void
    {
        try {
            \Log::info('Création de la table users minimale de secours', [
                'database' => $databaseName,
                'prefix' => $prefix
            ]);

            // Utiliser la connexion directe à la base tenant
            $this->configureTenantConnection($databaseName);

            // Nom de la table avec préfixe
            $tableName = $prefix . 'users';

            DB::connection('tenant')->statement("
                CREATE TABLE IF NOT EXISTS `{$tableName}` (
                    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                    name varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
                    email varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
                    email_verified_at timestamp NULL DEFAULT NULL,
                    password varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
                    is_admin tinyint(1) NOT NULL DEFAULT 0,
                    tenant_id bigint(20) unsigned DEFAULT NULL,
                    remember_token varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
                    created_at timestamp NULL DEFAULT NULL,
                    updated_at timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (id),
                    UNIQUE KEY `{$tableName}_email_unique` (email)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            \Log::info('Table users minimale créée avec succès', [
                'table_name' => $tableName,
                'prefix' => $prefix
            ]);

        } catch (\Exception $e) {
            \Log::error('Erreur création table users minimale', [
                'database' => $databaseName,
                'prefix' => $prefix,
                'error' => $e->getMessage()
            ]);
            throw new \Exception("Impossible de créer la table users: " . $e->getMessage());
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
     * NOUVEAU: Récupérer tous les projets associés à un tenant depuis la base globale
     */
    public function getTenantProjects(int $tenantId): array
    {
        try {
            \Log::info('Récupération des projets du tenant depuis la base globale', ['tenant_id' => $tenantId]);

            $projects = DB::table('tenant_projects')
                ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
                ->where('tenant_projects.tenant_id', $tenantId)
                ->select(
                    'projets.*',
                    'tenant_projects.created_at as association_created_at'
                )
                ->get();

            \Log::info('Projets récupérés', [
                'tenant_id' => $tenantId,
                'projects_count' => $projects->count()
            ]);

            return $projects->toArray();

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la récupération des projets du tenant', [
                'tenant_id' => $tenantId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * NOUVEAU: Supprimer l'association tenant-projet de la base globale
     */
    public function removeTenantProjectGlobal(int $tenantId, int $projetId): bool
    {
        try {
            \Log::info('Suppression de l\'association tenant-projet de la base globale', [
                'tenant_id' => $tenantId,
                'projet_id' => $projetId
            ]);

            $deleted = DB::table('tenant_projects')
                ->where('tenant_id', $tenantId)
                ->where('projet_id', $projetId)
                ->delete();

            if ($deleted > 0) {
                \Log::info('Association tenant-projet supprimée avec succès', [
                    'tenant_id' => $tenantId,
                    'projet_id' => $projetId
                ]);
                return true;
            } else {
                \Log::warning('Aucune association à supprimer trouvée', [
                    'tenant_id' => $tenantId,
                    'projet_id' => $projetId
                ]);
                return false;
            }

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la suppression de l\'association tenant-projet', [
                'tenant_id' => $tenantId,
                'projet_id' => $projetId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * NOUVEAU: Récupérer tous les tenants utilisant un projet spécifique
     */
    public function getTenantsUsingProject(int $projetId): array
    {
        try {
            \Log::info('Récupération des tenants utilisant le projet', ['projet_id' => $projetId]);

            $tenants = DB::table('tenant_projects')
                ->join('tenants', 'tenant_projects.tenant_id', '=', 'tenants.id')
                ->where('tenant_projects.projet_id', $projetId)
                ->select(
                    'tenants.*',
                    'tenant_projects.created_at as association_created_at'
                )
                ->get();

            \Log::info('Tenants récupérés', [
                'projet_id' => $projetId,
                'tenants_count' => $tenants->count()
            ]);

            return $tenants->toArray();

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la récupération des tenants utilisant le projet', [
                'projet_id' => $projetId,
                'error' => $e->getMessage()
            ]);
            throw $e;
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
                // NOUVEAU: Supprimer aussi les associations tenant_projects
                DB::table('tenant_projects')->where('tenant_id', $tenant->id)->delete();
                \Log::info('Associations tenant_projects supprimées lors du cleanup', ['tenant_id' => $tenant->id]);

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
