<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\OpstinaController;
use App\Http\Controllers\PoverenistvoController;
use App\Http\Controllers\OkrugController;
use App\Http\Controllers\PovereniciController;
use App\Http\Controllers\GlasaciController;

// Početna
Route::get('/', fn() => redirect()->route('login'));

// Login
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Dashboard (svi ulogovani)
Route::get('/dashboard', fn() => view('dashboard'))
    ->middleware('auth')
    ->name('dashboard');

// Unos glasača (svi ulogovani)
Route::middleware(['auth', 'role:admin,okruzni,opstinski'])->group(function () {

    Route::prefix('administracija/glasaci')->group(function () {
        Route::get('/', [GlasaciController::class, 'index'])->name('glasaci.index');

        Route::get('/create', [GlasaciController::class, 'create'])->name('glasaci.create');
        Route::post('/', [GlasaciController::class, 'store'])->name('glasaci.store');

        Route::get('/{id}/edit', [GlasaciController::class, 'edit'])->whereNumber('id')->name('glasaci.edit');
        Route::put('/{id}', [GlasaciController::class, 'update'])->whereNumber('id')->name('glasaci.update');

        Route::delete('/{id}', [GlasaciController::class, 'destroy'])->whereNumber('id')->name('glasaci.destroy');
    });

    Route::get('/api/nosioci', [GlasaciController::class, 'apiNosioci'])->name('api.nosioci');
    // API za formu glasača
    Route::get('/api/poverenistva/by-okrug', [GlasaciController::class,'apiPoverenistvaByOkrug'])
        ->name('glasaci.api.poverenistva');
    Route::get('/api/nosioci', [GlasaciController::class,'apiNosioci'])
        ->name('glasaci.api.nosioci');

});


// =========================
// Administracija (meni)
// =========================
// Vide je admin i okružni
Route::middleware(['auth', 'role:admin,okruzni'])->group(function () {
    Route::get('/administracija', fn() => view('admin.dashboard'))->name('admin.dashboard');

      // Opštine – sve: dostupno admin + okruzni (npr. za razne forme)
    Route::get('/opstine/sve', [OpstinaController::class, 'getSve']);
});

// =========================
// Povereništva (Okruga) – samo admin
// =========================
Route::middleware(['auth', 'role:admin'])->group(function () {
    // View sa tabovima (kreiranje/edit/brisanje okruga + prikaz “poverenistava” po okrugu)
    Route::get('/administracija/poverenistva', [PoverenistvoController::class, 'index'])
        ->name('admin.poverenistva');

    // API za listanje grupisanih povereništava (ako ti je i dalje potrebno)
    Route::get('/poverenistva/lista', [PoverenistvoController::class, 'getLista']);
    Route::post('/poverenistva', [PoverenistvoController::class, 'store']);
    Route::delete('/poverenistva/{id}', [PoverenistvoController::class, 'destroy']);

    // Okruzi CRUD (samo admin)
    Route::get('/okruzi/lista', [OkrugController::class, 'lista']);
    Route::get('/okruzi/{id}', [OkrugController::class, 'show'])->whereNumber('id');
    Route::post('/okruzi', [OkrugController::class, 'store']);
    Route::put('/okruzi/{id}', [OkrugController::class, 'update'])->whereNumber('id');
    Route::delete('/okruzi/{id}', [OkrugController::class, 'destroy'])->whereNumber('id');

    // Opštine – slobodne: koristi se u kreiranju okruga (samo admin)
    Route::get('/opstine/slobodne', [OpstinaController::class, 'getSlobodne']);
});

// Reset lozinke (gosti)
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.update');
});



Route::middleware(['auth', 'role:admin,okruzni'])->group(function () {
    Route::get('/administracija', fn () => view('admin.dashboard'))
        ->name('admin.dashboard');

    Route::prefix('administracija/poverenici')->group(function () {
        // LISTA (tabela + pretraga + brisanje)
        Route::get('/', [PovereniciController::class, 'index'])
            ->name('admin.poverenici');

        // KREIRANJE (forma)
        Route::get('/create', [PovereniciController::class, 'create'])
            ->name('admin.poverenici.create');
        Route::post('/', [PovereniciController::class, 'store'])
            ->name('admin.poverenici.store');

        // IZMENa (forma)
        Route::get('/{id}/edit', [PovereniciController::class, 'edit'])
            ->whereNumber('id')->name('admin.poverenici.edit');
        Route::put('/{id}', [PovereniciController::class, 'update'])
            ->whereNumber('id')->name('admin.poverenici.update');

        // BRISANJE
        Route::delete('/{id}', [PovereniciController::class, 'destroy'])
            ->whereNumber('id')->name('admin.poverenici.destroy');
    });

    // AJAX za popunjavanje opština (slobodna povereništva)
    Route::get('/api/poverenistva/available', [PovereniciController::class, 'available'])
        ->name('api.poverenistva.available');

    // (po potrebi negde drugde)
    Route::get('/opstine/sve', [OpstinaController::class, 'getSve'])
        ->name('opstine.sve');
});





