<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/', function () {
        return redirect()->route('login');
    });
    
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'webLogin']);
    
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'webRegister']);
});

// Protected/Auth Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return redirect('/chat');
    })->name('dashboard');

    Route::get('/chat', function () {
        return view('chat');
    })->name('chat');

    Route::get('/documents', function () {
        return view('documents');
    })->name('documents');

    Route::get('/history', function () {
        return view('history');
    })->name('history');

    Route::post('/logout', [AuthController::class, 'webLogout'])->name('logout');
});
