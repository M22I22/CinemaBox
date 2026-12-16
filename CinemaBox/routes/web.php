<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BookAwardsController;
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

Route::get('/', function () {
    return view('welcome');
});


Route::get('/authors',[BookAwardsController::class,'authors']);


Route::get('/books',[BookAwardsController::class,'books']);


Route::get('/leaderboard',[BookAwardsController::class,'leaderboard']);


Route::get('/books/{id}',[BookAwardsController::class,'show']);

