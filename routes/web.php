<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoutingDemoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('demo')->name('demo.routing.')->group(function () {
    Route::get('/', [RoutingDemoController::class, 'index'])->name('index');
    Route::get('/health', [RoutingDemoController::class, 'health'])->name('health');
    Route::post('/optimize', [RoutingDemoController::class, 'optimize'])->middleware('throttle:30,1,demo_optimize')->name('optimize');
    Route::post('/pdf', [RoutingDemoController::class, 'pdf'])->middleware('throttle:15,1,demo_pdf')->name('pdf');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['de', 'en'], true)) {
        session(['locale' => $locale]);
    }

    return redirect()->back();
})->name('lang.switch');
