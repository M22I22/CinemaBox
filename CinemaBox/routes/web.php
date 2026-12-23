<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\ScreeningController;
use App\Http\Controllers\TicketController;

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

Route::get('/reservations', [TicketController::class, 'index']);
Route::get('/screenings/{id}/tickets/create', [TicketController::class, 'create']);
Route::post('/screenings/{id}/tickets', [TicketController::class, 'store']);
Route::patch('/tickets/{id}/cancel', [TicketController::class, 'cancel']);