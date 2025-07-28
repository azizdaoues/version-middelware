<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\Tenant;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;

class TenantAuthController extends Controller
{
    public function showLoginForm(Request $request)
    {
        $projet_id = $request->query('projet'); // pour pré-remplir si besoin
        return view('auth.tenant-login', compact('projet_id'));
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Recherche du tenant par email
        $tenant = Tenant::where('email', $request->email)->first();
        if (!$tenant) {
            return back()->withErrors(['email' => 'Aucun compte trouvé avec cet email.'])->withInput();
        }

        // Vérification du mot de passe
        if (!Hash::check($request->password, $tenant->password)) {
            return back()->withErrors(['password' => 'Mot de passe incorrect.'])->withInput();
        }

        // Après vérification du mot de passe
        $subdomain = $tenant->subdomain;
        $token = Str::random(40);

        // Stocker le token temporairement (ex: 2 minutes)
        Cache::put('dashboard_token_' . $token, $tenant->id, now()->addMinutes(2));

        // Rediriger avec le token dans l’URL
        $dashboardUrl = "https://$subdomain.cokitana.ddnsfree.com/dashboard?token=$token";
        return redirect()->away($dashboardUrl);    
    }
}
