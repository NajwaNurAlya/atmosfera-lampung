<?php

use App\Http\Controllers\Api\PublicApiController;
use App\Http\Controllers\PublicPortalController;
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
