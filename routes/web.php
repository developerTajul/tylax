<?php
use App\Controllers\AuthController;
use App\Controllers\PortfolioController;
use Pecee\SimpleRouter\SimpleRouter as Route;

Route::get('/', function() {
    return 'স্বাগতম! আপনার MVC ফ্রেমওয়ার্ক কাজ করছে।';
});

// কন্ট্রোলার ব্যবহার করলে নিচের মতো হবে
Route::get('/portfolios', [PortfolioController::class, 'index']);

Route::get('/portfolios/create', [PortfolioController::class, 'create']);
Route::post('/portfolios/store', [PortfolioController::class, 'store'])->name('portfolios.store');
Route::get('/portfolios/{id}', [PortfolioController::class, 'show'])->name('portfolios.show');


Route::get('/register', [AuthController::class, 'register'])->name('auth.register');
Route::post('/register', [AuthController::class, 'store'])->name('auth.store');