<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\ScreeningController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [ScreeningController::class, 'index']);

Route::get('/movies/search', [MovieController::class, 'search']);
Route::get('/movies/{tmdb_id}', [MovieController::class, 'show']);

Route::post('/screenings', [ScreeningController::class, 'store']);
Route::patch('/screenings/{id}', [ScreeningController::class, 'update']);
Route::delete('/screenings/{id}', [ScreeningController::class, 'destroy']);
