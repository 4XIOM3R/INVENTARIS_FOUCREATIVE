<?php

use App\Http\Controllers\AdminClientController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClientOnboardingController;
use App\Http\Controllers\ExportDocumentController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('admin')->middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::post('/clients', [AdminDashboardController::class, 'store'])->name('admin.clients.store');
    Route::get('/clients/{client}', [AdminClientController::class, 'show'])->name('admin.clients.show');
    Route::put('/clients/{client}', [AdminClientController::class, 'update'])->name('admin.clients.update');
    Route::delete('/clients/{client}', [AdminClientController::class, 'destroy'])->name('admin.clients.destroy');
    Route::put('/clients/{client}/status', [AdminClientController::class, 'updateStatus'])->name('admin.clients.status');
    Route::put('/clients/{client}/modules/{module}/review', [AdminClientController::class, 'reviewModule'])->whereNumber('module')->name('admin.clients.modules.review');
    Route::post('/clients/{client}/kblis', [AdminClientController::class, 'storeKbli'])->name('admin.clients.kblis.store');
    Route::put('/clients/{client}/kblis/{kbli}', [AdminClientController::class, 'updateKbli'])->name('admin.clients.kblis.update');
    Route::delete('/clients/{client}/kblis/{kbli}', [AdminClientController::class, 'destroyKbli'])->name('admin.clients.kblis.destroy');
    Route::post('/clients/{client}/credentials', [AdminClientController::class, 'storeCredential'])->name('admin.clients.credentials.store');
    Route::get('/clients/{client}/credentials/{credential}/secret', [AdminClientController::class, 'credentialSecret'])->name('admin.clients.credentials.secret');
    Route::put('/clients/{client}/credentials/{credential}', [AdminClientController::class, 'updateCredential'])->name('admin.clients.credentials.update');
    Route::delete('/clients/{client}/credentials/{credential}', [AdminClientController::class, 'destroyCredential'])->name('admin.clients.credentials.destroy');
    Route::get('/clients/{client}/export-pdf', [ExportDocumentController::class, 'download'])->name('admin.clients.export-pdf');
});

Route::prefix('onboarding')->middleware('verify.onboarding.token')->group(function () {
    Route::get('/{token}', [ClientOnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/{token}/profile', [ClientOnboardingController::class, 'profile'])->name('onboarding.profile');
    Route::post('/{token}/legal', [ClientOnboardingController::class, 'legal'])->name('onboarding.legal');
    Route::post('/{token}/contact', [ClientOnboardingController::class, 'contact'])->name('onboarding.contact');
    Route::post('/{token}/credentials', [ClientOnboardingController::class, 'credentials'])->name('onboarding.credentials');
    Route::post('/{token}/drive/retry', [ClientOnboardingController::class, 'retryDriveFolder'])->name('onboarding.drive.retry');
    Route::post('/{token}/autosave/{module}', [ClientOnboardingController::class, 'autosave'])->whereNumber('module')->name('onboarding.autosave');
});
