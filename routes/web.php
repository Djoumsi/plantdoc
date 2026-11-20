<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\AdminArticleController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\DiagnosticController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PlantationController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SuiviController;
use App\Http\Controllers\TableauDeBordController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
| Tous les services sont accessibles sans compte : un visiteur est reconnu par un cookie
| (middleware IdentifierVisiteur). Seuls le mot de passe et l'administration exigent un compte.
*/

// Photos (storage/app/public) quand le lien public/storage n'existe pas :
// PC de démonstration, clé USB… Avec le lien, Apache sert le fichier et cette route n'est pas appelée.
Route::get('/storage/{chemin}', function (string $chemin) {
    abort_if(str_contains($chemin, '..') || ! preg_match('#^(diagnostics|activites|traitements|articles)/[\w.-]+$#', $chemin), 404);
    abort_unless(Storage::disk('public')->exists($chemin), 404);

    return Storage::disk('public')->response($chemin, null, ['Cache-Control' => 'public, max-age=604800']);
})->where('chemin', '.*')->name('photos');

// Pages publiques
Route::get('/', [AccueilController::class, 'index'])->name('accueil');
Route::get('/about', [AccueilController::class, 'about'])->name('about');
Route::get('/contact', [AccueilController::class, 'contactForm'])->name('contact');
Route::post('/contact', [AccueilController::class, 'contactSend']);
Route::get('/setlang/{code}', [AccueilController::class, 'setLanguage'])->name('lang');

// Catalogue, articles, carte et météo
Route::get('/maladies', [CatalogueController::class, 'maladies'])->name('maladies.index');
Route::get('/maladies/{maladie}', [CatalogueController::class, 'maladie'])->name('maladies.show');
Route::get('/articles', [CatalogueController::class, 'articles'])->name('articles.index');
Route::get('/articles/{article}', [CatalogueController::class, 'article'])->name('articles.show');
Route::get('/map', [CatalogueController::class, 'carte'])->name('carte');
Route::get('/regions/{region}', [CatalogueController::class, 'region'])->name('regions.show');

// Espace personnel — sans compte
Route::get('/dashboard', TableauDeBordController::class)->name('dashboard');

Route::get('/diagnostic/new', [DiagnosticController::class, 'create'])->name('diagnostic.create');
Route::post('/diagnostic', [DiagnosticController::class, 'store'])->name('diagnostic.store');
Route::get('/diagnostic/{diagnostic}', [DiagnosticController::class, 'show'])->name('diagnostic.show');
Route::get('/diagnostic/{diagnostic}/pdf', [DiagnosticController::class, 'pdf'])->name('diagnostic.pdf');
Route::get('/history', [DiagnosticController::class, 'history'])->name('history');

Route::resource('plantations', PlantationController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
Route::post('/plantations/{plantation}/cultures', [PlantationController::class, 'ajouterCulture'])->name('cultures.store');
Route::get('/cultures/{culture}', [PlantationController::class, 'culture'])->name('cultures.show');
Route::put('/cultures/{culture}', [PlantationController::class, 'majCulture'])->name('cultures.update');
Route::delete('/cultures/{culture}', [PlantationController::class, 'supprimerCulture'])->name('cultures.destroy');
Route::post('/cultures/{culture}/activites', [PlantationController::class, 'ajouterActivite'])->name('activites.store');

Route::get('/suivis', [SuiviController::class, 'index'])->name('suivis.index');
Route::post('/diagnostic/{diagnostic}/suivis', [SuiviController::class, 'store'])->name('suivis.store');
Route::get('/suivis/{suivi}', [SuiviController::class, 'show'])->name('suivis.show');
Route::put('/suivis/{suivi}', [SuiviController::class, 'maj'])->name('suivis.update');
Route::post('/applications/{application}/effectuee', [SuiviController::class, 'effectuer'])->name('applications.effectuer');

Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
Route::post('/notifications/tout-lire', [NotificationController::class, 'toutLire'])->name('notifications.toutLire');
Route::post('/notifications/{notification}/lire', [NotificationController::class, 'lire'])->name('notifications.lire');

Route::get('/profile', [ProfilController::class, 'show'])->name('profil');
Route::post('/profile/update', [ProfilController::class, 'update'])->name('profil.update');
Route::post('/profile/password', [ProfilController::class, 'password'])->name('profil.password');

// Compte (facultatif)
Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Administration (admins et experts ; gestion des utilisateurs : admins seulement)
Route::prefix('admin')->name('admin.')->middleware('role:ADMIN,EXPERT')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/diagnostics', [AdminController::class, 'diagnostics'])->name('diagnostics');
    Route::post('/diagnostic/{diagnostic}/validate', [AdminController::class, 'valider'])->name('diagnostics.valider');
    Route::get('/export/csv', [AdminController::class, 'exportCsv'])->name('export');
    Route::get('/maladies', [AdminController::class, 'maladies'])->name('maladies');
    Route::resource('articles', AdminArticleController::class)->except('show');

    Route::middleware('role:ADMIN')->group(function () {
        Route::get('/users', [AdminController::class, 'utilisateurs'])->name('users');
        Route::post('/users/{utilisateur}/role', [AdminController::class, 'changerRole'])->name('users.role');
        Route::post('/users/{utilisateur}/status', [AdminController::class, 'basculerStatut'])->name('users.status');
        Route::post('/users/{utilisateur}/delete', [AdminController::class, 'supprimer'])->name('users.delete');
    });
});
