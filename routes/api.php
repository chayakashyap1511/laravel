<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::middleware(['throttle:auth'])->group(function () {
        Route::post('/register', [AuthController::class, 'register'])->name('register');
        Route::post('/verify-otp', [AuthController::class, 'verifyOTP'])->name('verifyOTP');
        Route::post('/login', [AuthController::class, 'login'])->name('login')
            ->middleware(['precognitive']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.forgot');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.reset');
    });

    Route::get('{provider}/redirect', [AuthController::class, 'redirectToProvider']);
    Route::get('{provider}/callback', [AuthController::class, 'handleProviderCallback']);

    Route::middleware(['auth:api'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh'])->name('refresh');
    })->name('auth');
});

Route::middleware(['auth:api'])->group(function () {
    Route::get('/users/profile', [UserController::class, 'profile'])->name('profile');
    Route::post('/users/profile', [UserController::class, 'updateProfile'])->name('updateProfile');
    Route::post('/users/profile-image', [UserController::class, 'updateUserProfileImage'])->name('updateUserProfileImage');
    Route::post('/users/restore/{id}', [UserController::class, 'restore'])->name('user.restore');
    Route::patch('/users/status/{id}', [UserController::class, 'userStatus'])->name('users.status');
    Route::apiResource('users', UserController::class);
});
