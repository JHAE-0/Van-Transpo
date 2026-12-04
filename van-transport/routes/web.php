<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Operator\AuthController as OperatorAuthController;
use App\Http\Controllers\Operator\DashboardController as OperatorDashboardController;
use App\Http\Controllers\Operator\LogController as OperatorLogController;
use App\Http\Controllers\Operator\ReservationController as OperatorReservationController;
use App\Http\Controllers\Operator\TerminalController as OperatorTerminalController;
use App\Http\Controllers\Operator\TripController as OperatorTripController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StopController;
use App\Http\Controllers\SuperAdmin\AuthController as SuperAdminAuthController;
use App\Http\Controllers\SuperAdmin\LogController as SuperAdminLogController;
use App\Http\Controllers\SuperAdmin\OperatorController as SuperAdminOperatorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Student Side Routes (Phase 4: Map & Search)
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/health', HealthController::class)->name('health');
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

Route::get('/operator/login', [OperatorAuthController::class, 'showLogin'])->name('operator.login');
Route::post('/operator/login', [OperatorAuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('operator.login.post');

Route::get('/system/login', [SuperAdminAuthController::class, 'showLogin'])->name('system.login');
Route::post('/system/login', [SuperAdminAuthController::class, 'login'])
    ->middleware('throttle:5,1')
    ->name('system.login.post');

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
    Route::get('/my-reservations/{reservation}/receipt', [ReservationController::class, 'receipt'])->name('reservations.receipt');

    // Legacy lookup URL now points to the account-based reservations page.
    Route::get('/reservation/lookup', [ReservationController::class, 'lookupForm'])->name('reservations.lookup');

    Route::post('/reservation/cancel', [ReservationController::class, 'cancel'])
        ->middleware('throttle:5,1')
        ->name('reservations.cancel');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'requestUpdate'])
        ->middleware('throttle:5,1')
        ->name('profile.update.request');
    Route::get('/profile/verify', [ProfileController::class, 'showVerification'])->name('profile.verify');
    Route::post('/profile/verify', [ProfileController::class, 'verifyUpdate'])
        ->middleware('throttle:5,1')
        ->name('profile.verify.post');
    Route::post('/profile/resend', [ProfileController::class, 'resend'])
        ->middleware('throttle:3,1')
        ->name('profile.resend');
});

/*
|--------------------------------------------------------------------------
| Terminal Operator Module Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'operator', 'record_activity'])->prefix('operator')->name('operator.')->group(function () {
    Route::get('/', [OperatorDashboardController::class, 'index'])->name('dashboard');
    Route::get('/logs', [OperatorLogController::class, 'index'])->name('logs');

    // Operator's own terminal details
    Route::get('/terminal', [OperatorTerminalController::class, 'edit'])->name('terminal.edit');
    Route::put('/terminal', [OperatorTerminalController::class, 'update'])->name('terminal.update');

    // Trips CRUD (scoped to the operator's terminal)
    Route::resource('trips', OperatorTripController::class)->except(['show']);

    // Boarding List & Attendance
    Route::get('/reservations', [OperatorReservationController::class, 'index'])->name('reservations.index');
    Route::patch('/reservations/{reservation}/status', [OperatorReservationController::class, 'updateStatus'])->name('reservations.update_status');
});

/*
|--------------------------------------------------------------------------
| System Owner (Super Admin) Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'super_admin', 'record_activity'])->prefix('system')->name('system.')->group(function () {
    Route::get('/', [SuperAdminOperatorController::class, 'index'])->name('operators.index');
    Route::get('/logs', [SuperAdminLogController::class, 'index'])->name('logs');
    Route::get('/operators/create', [SuperAdminOperatorController::class, 'create'])->name('operators.create');
    Route::post('/operators', [SuperAdminOperatorController::class, 'store'])->name('operators.store');
    Route::patch('/operators/{operator}/status', [SuperAdminOperatorController::class, 'updateStatus'])->name('operators.update_status');
    Route::patch('/operators/{operator}/phone', [SuperAdminOperatorController::class, 'updatePhone'])->name('operators.update_phone');
    Route::patch('/operators/{operator}/password', [SuperAdminOperatorController::class, 'updatePassword'])->name('operators.update_password');
    Route::delete('/operators/{operator}', [SuperAdminOperatorController::class, 'destroy'])->name('operators.destroy');
});
