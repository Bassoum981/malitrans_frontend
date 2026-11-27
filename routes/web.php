<?php

use App\Http\Controllers\Admin\AdminEmployeController;
use App\Http\Controllers\Admin\AffectationAdminController;
use App\Http\Controllers\Admin\AppareilAdminController;
use App\Http\Controllers\Admin\Billetterie\BilletController;
use App\Http\Controllers\Admin\Billetterie\OffreAbonnementController;
use App\Http\Controllers\Admin\Billetterie\TitreTransportController;
use App\Http\Controllers\Admin\Caisse\ServiceReceveurController;
use App\Http\Controllers\Admin\LigneAdminController;
use App\Http\Controllers\Admin\PassagerAdminController;
use App\Http\Controllers\Admin\RapportController;
use App\Http\Controllers\Admin\TableauDeBordController;
use App\Http\Controllers\Admin\UtilisateurAdminController;
use App\Http\Controllers\Admin\VehiculeAdminController;
use App\Http\Controllers\AdminAuthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/dashboard');

// Auth Admin
Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

// Routes protégées par le middleware admin.auth
Route::middleware(['admin.auth'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/dashboard', TableauDeBordController::class)->name('dashboard');

    // --- 1 à 6. Employés : /api/admin/employes/{type} ---
    // Noms de routes conservés : admin.chauffeurs.index, admin.caissiers.store, etc.
    foreach (['chauffeurs', 'caissiers', 'mecaniciens', 'responsables-flotte', 'agents-exploitation', 'controleurs'] as $type) {
        Route::prefix("employes/{$type}")->name("{$type}.")->controller(AdminEmployeController::class)->group(function () use ($type) {
            Route::get('/create', 'create')->name('create')->defaults('type', $type);
            Route::get('/', 'index')->name('index')->defaults('type', $type);
            Route::post('/', 'store')->name('store')->defaults('type', $type);
            Route::put('/{id}', 'update')->name('update')->defaults('type', $type)->whereNumber('id');
            Route::delete('/{id}', 'destroy')->name('destroy')->defaults('type', $type)->whereNumber('id');
        });
    }

    // --- 7. Flotte : véhicules ---
    Route::controller(VehiculeAdminController::class)->prefix('vehicules')->name('vehicules.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::put('/{id}', 'update')->name('update')->whereNumber('id');
        Route::patch('/{id}/etat', 'changerEtat')->name('etat')->whereNumber('id');
        Route::delete('/{id}', 'destroy')->name('destroy')->whereNumber('id');
    });

    // --- 8. Trajets (affectations) : planification, cycle de vie, réaffectation ---
    Route::controller(AffectationAdminController::class)->prefix('affectations')->name('affectations.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::get('/a-reaffecter', 'aReaffecter')->name('a-reaffecter');
        Route::post('/', 'store')->name('store');
        Route::put('/{id}', 'update')->name('update')->whereNumber('id');
        Route::delete('/{id}', 'destroy')->name('destroy')->whereNumber('id');
        Route::post('/{id}/demarrer', 'demarrer')->name('demarrer')->whereNumber('id');
        Route::post('/{id}/terminer', 'terminer')->name('terminer')->whereNumber('id');
        Route::post('/{id}/interrompre', 'interrompre')->name('interrompre')->whereNumber('id');
    });

    // --- 9. Réseau : lignes de transport et arrêts ---
    Route::controller(LigneAdminController::class)->prefix('lignes')->name('lignes.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}', 'show')->name('show')->whereNumber('id');
        Route::put('/{id}', 'update')->name('update')->whereNumber('id');
        Route::delete('/{id}', 'destroy')->name('destroy')->whereNumber('id');

        Route::post('/{id}/arrets', 'storeArret')->name('arrets.store')->whereNumber('id');
        Route::put('/{id}/arrets/{arretId}', 'updateArret')->name('arrets.update')->whereNumber(['id', 'arretId']);
        Route::delete('/{id}/arrets/{arretId}', 'destroyArret')->name('arrets.destroy')->whereNumber(['id', 'arretId']);
    });

    // --- 10. Commercial : billets, abonnements, offres ---
    Route::prefix('billetterie')->name('billetterie.')->group(function () {
        // Billets ponctuels : consultation par trajet et annulation (la vente se fait à bord)
        Route::get('/billets', [BilletController::class, 'index'])->name('billets.index');
        Route::post('/billets/{id}/annuler', [BilletController::class, 'annuler'])->name('billets.annuler')->whereNumber('id');

        // Abonnements (titres de transport)
        Route::controller(TitreTransportController::class)->prefix('titres-transport')->name('titres.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{code}/qr', 'qr')->name('qr');
            Route::post('/{code}/suspendre', 'suspendre')->name('suspendre');
            Route::post('/{code}/reactiver', 'reactiver')->name('reactiver');
        });

        // Offres d'abonnement
        Route::controller(OffreAbonnementController::class)->prefix('offres')->name('offres.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{id}', 'update')->name('update')->whereNumber('id');
        });
    });

    // --- 11. Passagers ---
    Route::controller(PassagerAdminController::class)->prefix('passagers')->name('passagers.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}', 'show')->name('show')->whereNumber('id');
        Route::put('/{id}', 'update')->name('update')->whereNumber('id');
        Route::delete('/{id}', 'destroy')->name('destroy')->whereNumber('id');
    });

    // --- 13. Caisse : services receveur et versements ---
    Route::controller(ServiceReceveurController::class)->prefix('caisse/services')->name('caisse.services.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{id}', 'show')->name('show')->whereNumber('id');
        Route::post('/{id}/cloturer', 'cloturer')->name('cloturer')->whereNumber('id');
        Route::post('/{id}/versement', 'versement')->name('versement')->whereNumber('id');
    });

    // --- 14. Terminaux POS ---
    Route::controller(AppareilAdminController::class)->prefix('appareils')->name('appareils.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/{id}/revoquer', 'revoquer')->name('revoquer')->whereNumber('id');
    });

    // --- 15. Pilotage : rapports et exports CSV ---
    Route::controller(RapportController::class)->prefix('rapports')->name('rapports.')->group(function () {
        Route::get('/recettes', 'recettes')->name('recettes');
        Route::get('/ecarts', 'ecarts')->name('ecarts');
        Route::get('/anomalies', 'anomalies')->name('anomalies');
        Route::get('/exports', 'exports')->name('exports');
        Route::get('/exports/{type}.csv', 'telecharger')->name('exports.telecharger')->whereIn('type', ['ventes', 'versements', 'validations']);
    });

    // --- 12. Suspension / réactivation de tout compte (employés et passagers) ---
    Route::post('/utilisateurs/{id}/suspendre', [UtilisateurAdminController::class, 'suspendre'])->name('utilisateurs.suspendre')->whereNumber('id');
    Route::post('/utilisateurs/{id}/reactiver', [UtilisateurAdminController::class, 'reactiver'])->name('utilisateurs.reactiver')->whereNumber('id');
});
