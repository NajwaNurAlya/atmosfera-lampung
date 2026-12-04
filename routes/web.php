<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DatasetController;
use App\Http\Controllers\Api\PublicApiController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

// Halaman Publik (Tanpa Login)
Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/peta', [PublicPortalController::class, 'map'])->name('map');
Route::get('/tren-data', [PublicPortalController::class, 'trends'])->name('trends');
Route::get('/tentang', [PublicPortalController::class, 'about'])->name('about');

// API Publik (Hanya Data Terpublikasi)
Route::prefix('api/v1')->name('api.')->group(function () {
    Route::get('/districts', [PublicApiController::class, 'districts'])->name('districts');
    Route::get('/districts/{district}', [PublicApiController::class, 'districtProfile'])->name('districts.profile');
    Route::get('/periods', [PublicApiController::class, 'periods'])->name('periods');
    Route::get('/layers/{slug}', [PublicApiController::class, 'layerGeoJson'])->name('layers.geojson');
    Route::get('/choropleth', [PublicApiController::class, 'choropleth'])->name('choropleth');
    Route::get('/trends', [PublicApiController::class, 'trends'])->name('trends');
    Route::get('/export.csv', [PublicApiController::class, 'exportCsv'])->name('export.csv');
});

// Autentikasi Admin (Tidak ada registrasi publik)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware(['auth', EnsureAdmin::class])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DatasetController::class, 'dashboard'])->name('dashboard');

        Route::get('/data-no2', [DatasetController::class, 'index'])->name('datasets.index');
        Route::get('/data-no2/template-csv', [DatasetController::class, 'downloadTemplate'])->name('datasets.template');
        Route::get('/data-no2/tambah', [DatasetController::class, 'create'])->name('datasets.create');
        Route::post('/data-no2', [DatasetController::class, 'store'])->name('datasets.store');

        Route::get('/data-no2/{dataset}', [DatasetController::class, 'show'])->name('datasets.show');
        Route::get('/data-no2/{dataset}/edit', [DatasetController::class, 'edit'])->name('datasets.edit');
        Route::put('/data-no2/{dataset}', [DatasetController::class, 'update'])->name('datasets.update');

        Route::get('/data-no2/{dataset}/validasi', [DatasetController::class, 'validateView'])->name('datasets.validate.view');
        Route::post('/data-no2/{dataset}/validasi', [DatasetController::class, 'runValidation'])->name('datasets.validate.run');

        Route::get('/data-no2/{dataset}/pratinjau', [DatasetController::class, 'preview'])->name('datasets.preview');
        Route::post('/data-no2/{dataset}/publikasi', [DatasetController::class, 'publish'])->name('datasets.publish');
        Route::post('/data-no2/{dataset}/tarik', [DatasetController::class, 'unpublish'])->name('datasets.unpublish');

        Route::delete('/data-no2/{dataset}', [DatasetController::class, 'destroy'])->name('datasets.destroy');

        Route::get('/sampah', [DatasetController::class, 'trash'])->name('datasets.trash');
        Route::post('/sampah/{id}/pulihkan', [DatasetController::class, 'restore'])->name('datasets.restore');

        Route::get('/data-spasial', [DatasetController::class, 'spatialLayers'])->name('spatial-layers');
        Route::get('/riwayat', [DatasetController::class, 'auditLogs'])->name('audit-logs');
    });
});
