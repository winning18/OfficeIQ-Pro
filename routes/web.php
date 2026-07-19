<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestLetterWizardController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\LetterFlowController;
use App\Http\Controllers\RecentController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/create-letter', [LetterFlowController::class, 'start'])->name('letters.start');
Route::get('/manage-letters', [LetterFlowController::class, 'recent'])->name('letters.recent');

Route::get('/letters/{letter}/pdf', [LetterController::class, 'pdf'])->name('letters.pdf');
Route::post('/letters/{letter}/send', [LetterController::class, 'send'])->name('letters.send');
Route::resource('letters', LetterController::class);

Route::prefix('guest-letter')->name('guest-letter.')->group(function () {
    Route::get('/start', [GuestLetterWizardController::class, 'start'])->name('start');
    Route::get('/letterhead', [GuestLetterWizardController::class, 'showLetterheadUpload'])->name('letterhead');
    Route::post('/letterhead', [GuestLetterWizardController::class, 'storeLetterhead'])->name('letterhead.store');

    Route::get('/calibrate', [GuestLetterWizardController::class, 'showCalibration'])->name('calibrate');
    Route::post('/calibrate', [GuestLetterWizardController::class, 'storeCalibration'])->name('calibrate.store');

    Route::get('/signature', [GuestLetterWizardController::class, 'showSignatureUpload'])->name('signature');
    Route::post('/signature', [GuestLetterWizardController::class, 'storeSignature'])->name('signature.store');

    Route::get('/form', [GuestLetterWizardController::class, 'showForm'])->name('form');
    Route::post('/form', [GuestLetterWizardController::class, 'storeDraft'])->name('form.store');

    Route::get('/preview', [GuestLetterWizardController::class, 'showPreview'])->name('preview');
    Route::post('/preview/download', [GuestLetterWizardController::class, 'downloadPreview'])->name('preview.download');
    Route::post('/preview/save', [GuestLetterWizardController::class, 'savePreview'])->name('preview.save');
    Route::post('/preview/send', [GuestLetterWizardController::class, 'sendPreview'])->name('preview.send');

    Route::get('/recent', [GuestLetterWizardController::class, 'recent'])->name('recent');
    Route::get('/recent/{letter}/edit', [GuestLetterWizardController::class, 'editRecent'])->name('recent.edit');
    Route::put('/recent/{letter}', [GuestLetterWizardController::class, 'updateRecent'])->name('recent.update');
    Route::get('/recent/{letter}/download', [GuestLetterWizardController::class, 'downloadRecent'])->name('recent.download');
    Route::post('/recent/{letter}/send', [GuestLetterWizardController::class, 'sendRecent'])->name('recent.send');
    Route::delete('/recent/{letter}', [GuestLetterWizardController::class, 'destroyRecent'])->name('recent.destroy');
});

Route::resource('assets', AssetController::class)->except(['show']);
Route::get('/recent', [RecentController::class, 'index'])->name('recent.index');
Route::get('/users', [UserController::class, 'index'])->name('users.index');
Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');


