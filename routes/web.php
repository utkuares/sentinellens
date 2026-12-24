<?php

use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectKeyRotationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/dashboard', 'dashboard')->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::resource('projects', ProjectController::class)->only(['index', 'store']);
    Route::post('projects/{project}/key-rotations', [ProjectKeyRotationController::class, 'store'])
        ->name('projects.key-rotations.store');
});
