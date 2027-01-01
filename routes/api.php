<?php

use App\Http\Controllers\Api\V1\BookController;
use App\Http\Controllers\Api\V1\TokenController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/v1/books', [BookController::class, 'index'])
    ->name('api.books.index');
Route::post('/v1/books', [BookController::class, 'store'])
    ->name('api.books.store')
    ->middleware('auth:sanctum');
Route::get('/v1/books/{book}', [BookController::class, 'show'])
    ->name('api.books.show');
Route::put('/v1/books/{book}', [BookController::class, 'update'])
    ->name('api.books.update')
    ->middleware('auth:sanctum');
Route::delete('/v1/books/{book}', [BookController::class, 'destroy'])
    ->name('api.books.destroy')
    ->middleware('auth:sanctum');
Route::post('/v1/tokens', [TokenController::class, 'store'])
    ->name('api.tokens.store')
    ->middleware('throttle:5,1');
