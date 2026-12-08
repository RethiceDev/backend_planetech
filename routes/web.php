<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PresenceController;

// Controllers
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\DevisController;
use App\Http\Controllers\DomaineController;
use App\Http\Controllers\EquipeController;
use App\Http\Controllers\PartenaireController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RealisationController;
use App\Http\Controllers\SousCategorieController;
use App\Http\Controllers\RegistreController;
use App\Http\Controllers\Admin\DechargeController;
use App\Http\Controllers\Admin\ProcurationController;
use App\Http\Controllers\LivraisonController;
use App\Http\Controllers\EntretienController;
use App\Http\Controllers\Admin\AttestationController;
use App\Http\Controllers\EmployeeController;

Route::get('/livraisons/{livraison}/whatsapp-ou-notif', [LivraisonController::class, 'notifierOuPartagerWhatsapp'])
    ->name('livraisons.whatsapp_ou_notif');
    
Route::get('/livraisons/{livraison}/pdf', [LivraisonController::class, 'telechargerPdf'])
    ->name('livraisons.pdf');

 Route::middleware('role:admin')->group(function () {
    Route::get('/presence', [PresenceController::class, 'index'])->name('presence.index');
    Route::put('/presence/settings', [PresenceController::class, 'updateSettings'])->name('presence.settings');
    Route::post('/presence/reports/send', [PresenceController::class, 'sendMonthlyReportsNow'])->name('presence.reports.send');
});

// Dans le groupe middleware(['auth', 'role:admin']) :
Route::get('/employes', [EmployeeController::class, 'index'])->name('employees.index');
Route::post('/employes', [EmployeeController::class, 'store'])->name('employees.store');
Route::get('/employes/{id}/modifier', [EmployeeController::class, 'edit'])->name('employees.edit');
Route::put('/employes/{id}', [EmployeeController::class, 'update'])->name('employees.update');
Route::delete('/employes/{id}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

// ... dans le groupe admin existant (prefix 'admin', name 'admin.', middleware auth)
Route::get('attestations', [AttestationController::class, 'index'])->name('attestations.index');
Route::post('attestations', [AttestationController::class, 'store'])->name('attestations.store');
Route::get('attestations/{attestation}/pdf/voir', [AttestationController::class, 'view'])->name('attestations.pdf.view');
Route::get('attestations/{attestation}/pdf/telecharger', [AttestationController::class, 'download'])->name('attestations.pdf.download');

Route::get('/entretiens/tous/pdf', [EntretienController::class, 'tousPdf'])->name('admin.entretiens.tous.pdf');

Route::post('/commandes/{commande}/cloturer', [CommandeController::class, 'cloturerDossier'])
    ->name('commandes.cloturer');

// 1. Affichage du dossier virtuel de la commande (Méthode GET)
Route::get('/commandes/{commande}', [CommandeController::class, 'show'])
    ->name('commandes.show');

// 2. Traitement et enregistrement du Bon de Commande officiel (Méthode POST)
Route::post('/commandes/{commande}/enregistrer-bc', [CommandeController::class, 'enregistrerBc'])
    ->name('commandes.enregistrer-bc');

// 3. Enregistrement d'une livraison (partielle ou totale) et génération du BL (Méthode POST)
Route::post('/commandes/{commande}/livraisons', [LivraisonController::class, 'enregistrerLivraison'])
    ->name('livraisons.store');

Route::get('/admin/entretiens-du-jour/pdf', [RegistreController::class, 'pdfAujourdhui'])->name('admin.entretiens.jour.pdf');

Route::get('/admin/entretiens-du-jour', [RegistreController::class, 'aujourdhui'])->name('admin.entretiens.jour');

Route::get('/historique-des-entretiens', [EntretienController::class, 'index'])->name('admin.entretiens');
/*
|--------------------------------------------------------------------------
| AUTHENTIFICATION ADMINISTRATEUR
|--------------------------------------------------------------------------
*/
Route::get('/entretiens/tous', [EntretienController::class, 'tous'])->name('admin.entretiens.tous');

Route::get('/commande/{commande}/proforma', [CommandeController::class, 'voirProforma'])
    ->name('commande.proforma');


// Page de connexion
Route::get('/Administateur', [AdminAuthController::class, 'showLogin'])
    ->name('admin.login');

// Traitement de la connexion (5 tentatives maximum par minute)
Route::post('/Administateur/login', [AdminAuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('admin.login.submit');

// Déconnexion
Route::post('/Administateur/logout', [AdminAuthController::class, 'logout'])
    ->name('admin.logout');


/*
|--------------------------------------------------------------------------
| ESPACE ADMINISTRATEUR (PROTÉGÉ)
|--------------------------------------------------------------------------
|
| Toutes les routes ci-dessous nécessitent une authentification administrateur.
|
*/

Route::middleware([
    \App\Http\Middleware\AdminAuthMiddleware::class,
    \App\Http\Middleware\AdminSessionGuard::class,
    \App\Http\Middleware\AdminNoCache::class,
])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | TABLEAU DE BORD
    |--------------------------------------------------------------------------
    */
    Route::get('/', [AdminAuthController::class, 'dashboard'])
        ->name('admin.accueil');


    /*
    |--------------------------------------------------------------------------
    | PROFIL ADMINISTRATEUR
    |--------------------------------------------------------------------------
    */
    Route::get('/profil', [AdminAuthController::class, 'profil'])
        ->name('admin.profil');

    Route::put('/profil', [AdminAuthController::class, 'updateProfil'])
        ->name('admin.profil.update');

    Route::put('/profil/mot-de-passe', [AdminAuthController::class, 'updatePassword'])
        ->name('admin.profil.password');


    /*
    |--------------------------------------------------------------------------
    | DEMANDES DE DEVIS & PDF
    |--------------------------------------------------------------------------
    */
    Route::get('/devis', [DevisController::class, 'listes'])
        ->name('admin.devis');

    Route::get('/demandes/{demandeDevis}/voir-devis', [DevisController::class, 'voirPdf'])
        ->name('admin.devis.pdf');

    Route::get('/demandes/{demandeDevis}/creer-devis', [DevisController::class, 'creerDevis'])
        ->name('admin.devis.chiffrer');

    Route::post('/demandes/{demandeDevis}/creer-devis', [DevisController::class, 'store'])
        ->name('admin.devis.store');

    Route::delete('/demandes/{demandeDevis}', [DevisController::class, 'destroy'])
        ->name('admin.demandes.destroy');


    /*
    |--------------------------------------------------------------------------
    | RÉALISATIONS
    |--------------------------------------------------------------------------
    */
    Route::get('/realisations', [RealisationController::class, 'index'])
        ->name('realisations.index');

    Route::post('/realisations', [RealisationController::class, 'store'])
        ->name('realisations.store');

    Route::get('/realisations/{realisation}/edit', [RealisationController::class, 'edit'])
        ->name('realisations.edit');

    Route::put('/realisations/{realisation}', [RealisationController::class, 'update'])
        ->name('realisations.update');

    Route::delete('/realisations/{realisation}', [RealisationController::class, 'destroy'])
        ->name('realisations.destroy');


    /*
    |--------------------------------------------------------------------------
    | PRODUITS & BOUTIQUE
    |--------------------------------------------------------------------------
    */
    Route::resource('produits', ProductController::class)->parameters([
        'produits' => 'product',
    ]);

    Route::get('/boutique', function () {
        return redirect()->route('produits.index');
    })->name('admin.boutique');


    /*
    |--------------------------------------------------------------------------
    | CATÉGORIES & SOUS-CATÉGORIES
    |--------------------------------------------------------------------------
    */
    Route::resource('categories', CategoryController::class);

    Route::resource('sous-categories', SousCategorieController::class)->parameters([
        'sous-categories' => 'sousCategorie',
    ]);


    /*
    |--------------------------------------------------------------------------
    | PARTENAIRES, ÉQUIPE & DOMAINES
    |--------------------------------------------------------------------------
    */
    Route::resource('partenaires', PartenaireController::class);
    Route::resource('equipes', EquipeController::class);
    Route::resource('domaines', DomaineController::class);


    /*
    |--------------------------------------------------------------------------
    | COMMANDES
    |--------------------------------------------------------------------------
    */
    Route::get('/commande', [CommandeController::class, 'index'])
        ->name('admin.commandes');

    Route::post('/commande/{commande}/devis', [CommandeController::class, 'envoyerDevis'])
        ->name('commande.devis');


   /*
    |--------------------------------------------------------------------------
    | PROCURATIONS, ATTESTATIONS & DÉCHARGES
    |--------------------------------------------------------------------------
    */
    // Procurations
    Route::get('/procurations', [ProcurationController::class, 'index'])->name('admin.procurations.index');
    Route::post('/procurations', [ProcurationController::class, 'store'])->name('admin.procurations.store');
    Route::get('/procurations/{id}/pdf', [ProcurationController::class, 'viewPdf'])->name('admin.procurations.pdf.view');
    Route::get('/procurations/{id}/download', [ProcurationController::class, 'downloadPdf'])->name('admin.procurations.pdf.download');

    // Attestations
   // Attestations
    Route::get('/admin/attestations', [AttestationController::class, 'index'])->name('admin.attestations.index');
    Route::post('/admin/attestations', [AttestationController::class, 'store'])->name('admin.attestations.store');
    Route::get('/admin/attestations/{attestation}/pdf/voir', [AttestationController::class, 'view'])->name('admin.attestations.pdf.view');
    Route::get('/admin/attestations/{attestation}/pdf/telecharger', [AttestationController::class, 'download'])->name('admin.attestations.pdf.download');
    // Décharges
    Route::get('/decharges', [DechargeController::class, 'index'])->name('admin.decharges.index');
    Route::post('/decharges', [DechargeController::class, 'store'])->name('admin.decharges.store');
    Route::get('/decharges/{decharge}/pdf', [DechargeController::class, 'pdf'])->name('admin.decharges.pdf');

    Route::get('/procuration', function () {
        return view('admin.procuration');
    });
});
