<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TenantRegistrationController;
use App\Http\Controllers\TenantAuthController;
use App\Models\Projet;

// Route d'accueil
Route::get('/', function () {
    $projets = \App\Models\Projet::all();
    return view('welcome', compact('projets'));
});

// Routes d'inscription du locataire
Route::get('/register/tenant', [TenantRegistrationController::class, 'showRegistrationForm'])->name('tenant.register');
Route::post('/register/tenant', [TenantRegistrationController::class, 'register'])->name('tenant.register.submit');
Route::get('/register/tenant/success', [TenantRegistrationController::class, 'showSuccessPage'])->name('tenant.register.success');
Route::post('/check-tenant-exists', [\App\Http\Controllers\TenantRegistrationController::class, 'checkTenantExists'])->name('tenant.check.exists');

Route::get('/test-key', function () {
    return config('app.key');
});

Route::get('/log-test', function () {
    \Log::info('Test log route');
    return 'ok';
});

Route::get('/tenant/login', [TenantAuthController::class, 'showLoginForm'])->name('tenant.login');
Route::post('/tenant/login', [TenantAuthController::class, 'login'])->name('tenant.login.submit');
Route::get('/tenant/subscription-expired', function () {
    return view('auth.tenant-subscription-expired');
})->name('tenant.subscription.expired');
