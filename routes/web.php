<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\ReadingPlanController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewLikeController;
use Illuminate\Support\Facades\Route;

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

Route::get('/', [BookController::class, 'index']);
Route::get('/books', [BookController::class, 'index'])
    ->name('books.index');
Route::post('/books', [BookController::class, 'store'])
    ->name('books.store')
    ->middleware('auth');
Route::get('/books/create', [BookController::class, 'create'])
    ->name('books.create')
    ->middleware('auth');
Route::get('/books/isbn/{isbn}', [BookController::class, 'isbn'])
    ->name('books.isbn')
    ->middleware('auth');
Route::get('/books/{book}', [BookController::class, 'show'])
    ->name('books.show');
Route::put('/books/{book}', [BookController::class, 'update'])
    ->name('books.update')
    ->middleware('auth');
Route::delete('/books/{book}', [BookController::class, 'destroy'])
    ->name('books.destroy')
    ->middleware('auth');
Route::get('/books/{book}/edit', [BookController::class, 'edit'])
    ->name('books.edit')
    ->middleware('auth');
Route::post('/books/{book}/favorites', [FavoriteController::class, 'toggle'])
    ->name('favorites.toggle')
    ->middleware('auth');
Route::post('/books/{book}/reviews', [ReviewController::class, 'store'])
    ->name('reviews.store')
    ->middleware('auth');
Route::get('/favorites', [FavoriteController::class, 'index'])
    ->name('favorites.index')
    ->middleware('auth');
Route::get('/genres', [GenreController::class, 'index'])
    ->name('genres.index')
    ->middleware('auth');
Route::post('/genres', [GenreController::class, 'store'])
    ->name('genres.store')
    ->middleware('auth');
Route::get('/genres/create', [GenreController::class, 'create'])
    ->name('genres.create')
    ->middleware('auth');
Route::get('/genres/{genre}', [GenreController::class, 'show'])
    ->name('genres.show')
    ->middleware('auth');
Route::put('/genres/{genre}', [GenreController::class, 'update'])
    ->name('genres.update')
    ->middleware('auth');
Route::delete('/genres/{genre}', [GenreController::class, 'destroy'])
    ->name('genres.destroy')
    ->middleware('auth');
Route::get('/genres/{genre}/edit', [GenreController::class, 'edit'])
    ->name('genres.edit')
    ->middleware('auth');
Route::get('/notifications', [NotificationController::class, 'index'])
    ->name('notifications.index')
    ->middleware('auth');
Route::get('/ranking', [RankingController::class, 'index'])
    ->name('ranking.index');
Route::get('/reading-plans', [ReadingPlanController::class, 'index'])
    ->name('reading-plans.index')
    ->middleware('auth');
Route::get('/reports', [ReportController::class, 'index'])
    ->name('reports.index')
    ->middleware('auth');
Route::put('/reviews/{review}', [ReviewController::class, 'update'])
    ->name('reviews.update')
    ->middleware('auth');
Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])
    ->name('reviews.destroy')
    ->middleware('auth');
Route::get('/reviews/{review}/edit', [ReviewController::class, 'edit'])
    ->name('reviews.edit')
    ->middleware('auth');
Route::post('/reviews/{review}/like', [ReviewLikeController::class, 'toggle'])
    ->name('reviews.like')
    ->middleware('auth');
// パスワードの再確認の機能は使わないが、Fortify の設定では外せないため、その URL を 404 にする。
Route::get('/user/confirm-password', fn () => abort(404));
Route::post('/user/confirm-password', fn () => abort(404));
Route::get('/user/confirmed-password-status', fn () => abort(404));
