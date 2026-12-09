<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('users')->name('users.')->group(function (): void {
    Route::get('/', [UserController::class, 'get'])->name('get');
    Route::post('/', [UserController::class, 'create'])->name('create');
    Route::post('/login', [UserController::class, 'login'])->name('login');
    Route::match(['put', 'patch'], '/username', [UserController::class, 'updateUsername'])->name('update_username');
    Route::match(['put', 'patch'], '/email', [UserController::class, 'updateEmail'])->name('update_email');
    Route::match(['put', 'patch'], '/password', [UserController::class, 'updatePassword'])->name('update_password');
    Route::delete('/', [UserController::class, 'delete'])->name('delete');
});
