<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\RequirePasswordChange;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth')->name('login');
    Route::view('/register', 'auth', ['register' => true])->name('register');
    Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:6,1');
    Route::post('/register', [SessionController::class, 'register'])->middleware('throttle:5,10');
});

Route::middleware(['auth', 'auth.session', RequirePasswordChange::class])->group(function () {
    Route::view('/', 'home')->name('home');
    Route::view('/account', 'account')->name('account');
    Route::put('/account/password', [SessionController::class, 'password'])->middleware('throttle:5,1')->name('password.update');
    Route::post('/logout', [SessionController::class, 'logout'])->name('logout');
    Route::get('/customers/create', [CustomerController::class, 'create'])
        ->can('customers.add')->name('customers.create');
    Route::post('/customers/lookup', [CustomerController::class, 'lookup'])
        ->can('customers.retrieve')->middleware('throttle:30,1')->name('customers.lookup');
    Route::post('/customers', [CustomerController::class, 'store'])
        ->can('customers.add')->middleware('throttle:10,1')->name('customers.store');
    Route::get('/access', [AccessController::class, 'index'])->can('users.retrieve')->name('access');
    Route::put('/access/{user}', [AccessController::class, 'update'])
        ->can('users.edit')->can('users.retrieve')->name('access.update');
});
