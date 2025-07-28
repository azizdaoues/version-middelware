<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\Projet;
use App\Services\TenantFolderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use App\Mail\CustomVerifyEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\URL;
use App\Services\TenantService;
use App\Mail\TenantSuccessMail;
use Illuminate\Support\Facades\Log;

class TenantRegistrationController extends Controller
{
    protected $folderService;
    protected $tenantService;

    public function __construct(TenantFolderService $folderService, TenantService $tenantService)
    {
        $this->folderService = $folderService;
        $this->tenantService = $tenantService;
    }

    public function showRegistrationForm(Request $request)
    {
        $projets = Projet::all();
        $selectedProjetId = $request->query('projet_id');
        
        // CORRECTION: Passer la variable avec le bon nom pour la vue
        return view('auth.tenant-register', [
            'projets' => $projets,
            'projet_id' => $selectedProjetId  // Utiliser 'projet_id' au lieu de 'selectedProjetId'
        ]);
    }
    public function showSuccessPage()
    {
        // Vérifier si les données de session sont disponibles
        if (!session('tenant_name') || !session('login_url')) {
            // Si pas de données, rediriger vers la création
            return redirect()->route('tenant.register')
                ->with('info', 'Session expirée. Veuillez créer un nouvel espace.');
        }

        // Exemple de génération du nom SSH
        $subdomain = session('subdomain');
        $sshUser = $subdomain;
        $chrootPath = '/home/' . $sshUser;

        // Passe ces valeurs à la vue
        $tenant_name = $subdomain; // ou la valeur correcte
        $admin_email = session('admin_email');
        return view('auth.tenant-success', [
            'tenant_name'   => $tenant_name,
            'admin_email'   => $admin_email,
            'folder_path'   => session('folder_path'),
            'ssh_username'  => $sshUser,
            'chroot_path'   => $chrootPath,
            'subdomain'     => $subdomain,
            'login_url'     => session('login_url'),
            'ssh_port'      => 22, // ou la valeur dynamique si besoin
            'ssh_password'  => session('ssh_password'),
        ]);
    }

    public function register(Request $request)
    {
        // Log pour débugger
        Log::info('Début de création tenant', [
            'company_name' => $request->input('company_name'),
            'admin_email' => $request->input('admin_email')
        ]);

        $validator = Validator::make($request->all(), [
            'company_name' => 'required|string|max:255',
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|string|email|max:255',
            'admin_password' => ['required', 'confirmed', Password::min(8)],
            'projet_id' => 'required|exists:projets,id',
        ]);

        if ($validator->fails()) {
            Log::warning('Validation échouée', $validator->errors()->toArray());
            return redirect()->route('tenant.register', ['projet_id' => $request->input('projet_id')])
                        ->withErrors($validator)
                        ->withInput();
        }

        $validated = $validator->validated();
        
        // Normaliser le nom de l'entreprise pour la vérification
        $companyName = trim($validated['company_name']);
        
        // Vérifications multiples pour être sûr
        Log::info('Vérification existence tenant', [
            'company_name_original' => $companyName,
            'company_name_lower' => strtolower($companyName)
        ]);

        // CORRECTION 1: Faire les vérifications d'existence SANS transaction
        // pour éviter de bloquer le service
        $subdomain = Str::slug($companyName, '_');
        
        // Vérifier l'existence avant de commencer la création
        if ($this->tenantExists($companyName, $subdomain)) {
            Log::warning('Tenant existant détecté avant création', [
                'company_name' => $companyName,
                'subdomain' => $subdomain
            ]);

            return redirect()->route('tenant.register', ['projet_id' => $request->input('projet_id')])
                ->withErrors(['company_name' => 'Ce nom d\'entreprise existe déjà.'])
                ->with('show_login_btn', true)
                ->withInput();
        }

        // Générer le sous-domaine à partir du nom de l'entreprise
        $validated['subdomain'] = $subdomain;

        Log::info('Création tenant - données validées', [
            'company_name' => $companyName,
            'subdomain' => $subdomain,
            'admin_email' => $validated['admin_email']
        ]);

        try {
            // CORRECTION 2: SUPPRIMER la transaction externe 
            // Le service TenantService gère lui-même ses transactions internes
            Log::info('Appel du service de création tenant');
            
            $result = $this->tenantService->createTenant($validated);

            Log::info('Tenant créé avec succès', [
                'result_keys' => array_keys(is_array($result) ? $result : [])
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur création tenant', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->route('tenant.register', ['projet_id' => $request->input('projet_id')])
                ->withErrors(['error' => 'Une erreur est survenue lors de la création de votre espace: ' . $e->getMessage()])
                ->withInput();
        }

        // Traitement du résultat
        if ($result instanceof \Illuminate\Http\JsonResponse) {
            $data = $result->getData(true);
        } else {
            $data = $result;
        }

        // Envoi de l'email de succès au client
        try {
            Mail::to($data['admin_email'])->send(new TenantSuccessMail(
                $data['tenant_name'] ?? $data['subdomain'] ?? '',
                $validated['admin_name'] ?? '',
                $data['admin_email'] ?? '',
                $data['folder_path'] ?? '',
                $data['subdomain'] ?? '',
                $data['login_url'] ?? '',
                $data['ssh_username'] ?? '',
                $data['ssh_password'] ?? '',
                $data['ssh_port'] ?? 22,
                $data['chroot_path'] ?? ''
            ));
            
            Log::info('Email de succès envoyé', ['email' => $data['admin_email']]);
        } catch (\Exception $e) {
            Log::error('Erreur envoi email', ['message' => $e->getMessage()]);
            // Continue même si l'email échoue
        }

        // Mettre les informations en session flash pour la page de succès
        return redirect()->route('tenant.register.success')->with([
            'tenant_name' => $data['tenant_name'],
            'login_url' => $data['login_url'],
            'admin_email' => $data['admin_email'],
            'folder_path' => $data['folder_path'],
            'subdomain' => $data['subdomain'],
            'ssh_username' => $data['ssh_username'],
            'ssh_password' => $data['ssh_password'],
        ]);
    }

    /**
     * CORRECTION 3: Nouvelle méthode pour vérifier l'existence du tenant
     * SANS utiliser de transaction pour éviter les conflits
     */
    private function tenantExists(string $companyName, string $subdomain): bool
    {
        try {
            // Vérification exacte (sensible à la casse)
            $exactMatch = Tenant::where('name', $companyName)->first();
            
            // Vérification insensible à la casse
            $caseInsensitiveMatch = Tenant::whereRaw('LOWER(name) = ?', [strtolower($companyName)])->first();
            
            // Vérification par subdomain
            $subdomainMatch = Tenant::where('subdomain', $subdomain)->first();

            Log::info('Résultats vérifications existence', [
                'exact_match' => $exactMatch ? $exactMatch->id : null,
                'case_insensitive_match' => $caseInsensitiveMatch ? $caseInsensitiveMatch->id : null,
                'subdomain_match' => $subdomainMatch ? $subdomainMatch->id : null,
                'generated_subdomain' => $subdomain
            ]);

            // Si l'un des tenants existe
            if ($exactMatch || $caseInsensitiveMatch || $subdomainMatch) {
                $existingTenant = $exactMatch ?? $caseInsensitiveMatch ?? $subdomainMatch;
                
                Log::warning('Tenant existant trouvé', [
                    'existing_tenant_id' => $existingTenant->id,
                    'existing_tenant_name' => $existingTenant->name,
                    'existing_tenant_subdomain' => $existingTenant->subdomain ?? 'N/A'
                ]);

                return true;
            }

            return false;

        } catch (\Exception $e) {
            Log::error('Erreur lors de la vérification existence tenant', [
                'error' => $e->getMessage(),
                'company_name' => $companyName,
                'subdomain' => $subdomain
            ]);
            
            // En cas d'erreur, on considère qu'il n'existe pas pour ne pas bloquer
            return false;
        }
    }

    public function checkTenantExists(Request $request)
    {
        $companyName = trim($request->input('company_name'));
        
        if (empty($companyName)) {
            return response()->json(['exists' => false]);
        }

        // CORRECTION 4: Utiliser la nouvelle méthode
        $subdomain = Str::slug($companyName, '_');
        $exists = $this->tenantExists($companyName, $subdomain);
        
        Log::info('Vérification existence via AJAX', [
            'company_name' => $companyName,
            'subdomain' => $subdomain,
            'exists' => $exists
        ]);

        return response()->json(['exists' => $exists]);
    }
}
