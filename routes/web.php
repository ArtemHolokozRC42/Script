<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\CabinetController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\FilterController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\GameTranslationController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ---------- ЗАХИЩЕНІ МАРШРУТИ (потрібен вхід) ----------
Route::middleware('auth')->group(function () {
    // Кабінет і профіль (доступні будь-якій ролі)
    Route::get('/cabinet', [CabinetController::class, 'index'])->name('cabinet');
    Route::redirect('/dashboard', '/cabinet')->name('dashboard'); // Breeze веде сюди після входу
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Лише роль admin: користувачі, довідники
    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::resource('filters', FilterController::class)->except(['show']);
        Route::resource('country', CountryController::class)->except(['index', 'show']);
    });

    // Статистика: правило Gate viewStats
    Route::middleware('can:viewStats')->group(function () {
        Route::get('/stats', [StatsController::class, 'pages'])->name('stats.pages');
        Route::get('/stats/detail', [StatsController::class, 'detail'])->name('stats.detail');
        Route::get('/stats/games', [StatsController::class, 'games'])->name('stats.games');
    });

    // Ігри: адмінка за дозволом, решту перевіряють політики в контролері
    Route::get('/games/admin', [GameController::class, 'admin'])
        ->middleware('permission:createGame')
        ->name('games.admin');
    Route::resource('games', GameController::class)->except(['index', 'show']);
    Route::get('/games/{game}/translations', [GameTranslationController::class, 'edit'])
        ->name('games.translations.edit');
    Route::put('/games/{game}/translations', [GameTranslationController::class, 'update'])
        ->name('games.translations.update');

    // Блог
    Route::get('/blog/admin', [BlogController::class, 'admin'])
        ->middleware('permission:createPost')
        ->name('blog.admin');
    Route::get('/blog/{blog}/tags', [BlogController::class, 'tags'])->name('blog.tags');
    Route::post('/blog/{blog}/tags', [BlogController::class, 'tagsStore'])->name('blog.tags.store');
    Route::resource('blog', BlogController::class)->except(['index', 'show']);
});

// ---------- ПУБЛІЧНІ МАРШРУТИ ----------
Route::get('/', function () {
    return view('welcome');
});

Route::get('/contact', [ContactController::class, 'showContactForm'])->name('contact.show');
Route::post('/contact', [ContactController::class, 'submitContactForm'])->name('contact.send');
Route::get('/contact/thanks', [ContactController::class, 'showContactThanks'])->name('contact.thanks');

Route::get('/platforms', [PlatformController::class, 'index'])->name('platforms.index');

Route::get('/games', [GameController::class, 'index'])->name('games.index');
Route::get('/games/{game}', [GameController::class, 'show'])->name('games.show');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{blog}', [BlogController::class, 'show'])->name('blog.show');

Route::get('/country', [CountryController::class, 'index'])->name('country.index');
Route::get('/country/{country}', [CountryController::class, 'show'])->name('country.show');

require __DIR__ . '/auth.php';
