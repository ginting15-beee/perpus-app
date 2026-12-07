
<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Import Controller
use App\Http\Controllers\BookController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\DashboardController;

/*
|--------------------------------------------------------------------------
| HALAMAN UTAMA
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('dashboard');
});

/*
|--------------------------------------------------------------------------
| ROUTE YANG MEMBUTUHKAN LOGIN
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware(['auth', 'verified'])
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | ROUTE AJAX / JSON
    |--------------------------------------------------------------------------
    */

    Route::get('/books/search', [BookController::class, 'search'])
        ->name('books.search');

    Route::get('/members/search', [MemberController::class, 'search'])
        ->name('members.search');

    Route::get('/members/cek-nis', [MemberController::class, 'cekNis'])
        ->name('members.cek-nis');

    /*
    |--------------------------------------------------------------------------
    | CRUD BUKU
    |--------------------------------------------------------------------------
    */

    Route::resource('books', BookController::class);

    /*
    |--------------------------------------------------------------------------
    | CRUD ANGGOTA
    |--------------------------------------------------------------------------
    */

    Route::resource('members', MemberController::class);

    /*
    |--------------------------------------------------------------------------
    | ROUTE PEMINJAMAN
    |--------------------------------------------------------------------------
    */

    Route::resource('loans', LoanController::class)
        ->only(['index', 'create', 'store']);

    /*
    |--------------------------------------------------------------------------
    | ROUTE PENGEMBALIAN BUKU
    |--------------------------------------------------------------------------
    */

    Route::patch('/loans/{loan}/kembalikan', [LoanController::class, 'kembalikan'])
        ->name('loans.kembalikan');

});

/*
|--------------------------------------------------------------------------
| ROUTE AUTENTIKASI LARAVEL BREEZE
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';
