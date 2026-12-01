<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\StopController as AdminStopController;
use App\Http\Controllers\Admin\TripController as AdminTripController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StopController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Student Side Routes (Phase 4: Map & Search)
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/map', [HomeController::class, 'map'])->name('map');
Route::get('/stops.json', [StopController::class, 'stopsJson'])->name('stops.json');
Route::get('/stops/{stop}', [StopController::class, 'show'])->name('stops.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');

/*
|--------------------------------------------------------------------------
| Authentication Routes (Phase 9: Unified Accounts)
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('login.post');

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('admin.login.post');

Route::get('/register', [RegistrationController::class, 'showRegister'])->name('register');
Route::post('/register', [RegistrationController::class, 'register'])
    ->middleware('throttle:5,1')
    ->name('register.post');
Route::get('/register/verify', [RegistrationController::class, 'showVerification'])->name('register.verify');
Route::post('/register/verify', [RegistrationController::class, 'verify'])
    ->middleware('throttle:5,1')
    ->name('register.verify.post');
Route::post('/register/resend', [RegistrationController::class, 'resend'])
    ->middleware('throttle:3,1')
    ->name('register.resend');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Reservation Routes (Phase 5)
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/trips/{trip}/reserve', [ReservationController::class, 'create'])->name('trips.reserve');
    Route::post('/trips/{trip}/reserve', [ReservationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('trips.reserve.store');

    Route::get('/reservation/confirmation', [ReservationController::class, 'confirmation'])->name('reservations.confirmation');

    Route::get('/my-reservations', [ReservationController::class, 'myReservations'])->name('reservations.my');

    // Legacy lookup URL now points to the account-based reservations page.
    Route::get('/reservation/lookup', [ReservationController::class, 'lookupForm'])->name('reservations.lookup');

    Route::post('/reservation/cancel', [ReservationController::class, 'cancel'])
        ->middleware('throttle:5,1')
        ->name('reservations.cancel');
});

/*
|--------------------------------------------------------------------------
| Admin Module Routes (Phase 6)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Stops CRUD
    Route::resource('stops', AdminStopController::class)->except(['show']);

    // Trips CRUD
    Route::resource('trips', AdminTripController::class)->except(['show']);

    // Boarding List & Attendance
    Route::get('/reservations', [AdminReservationController::class, 'index'])->name('reservations.index');
    Route::patch('/reservations/{reservation}/status', [AdminReservationController::class, 'updateStatus'])->name('reservations.update_status');
});
