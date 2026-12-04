
<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Import Controller
use App\Http\Controllers\BookController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\LoanController;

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

    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | ROUTE AJAX / JSON
    | Harus diletakkan sebelum Route::resource()
    |--------------------------------------------------------------------------
    */

    // Pencarian data buku
    Route::get('/books/search', [BookController::class, 'search'])
        ->name('books.search');

    // Pencarian data anggota
    Route::get('/members/search', [MemberController::class, 'search'])
        ->name('members.search');

    // Validasi NIS/NIM secara realtime
    Route::get('/members/cek-nis', [MemberController::class, 'cekNis'])
        ->name('members.cek-nis');


    /*
    |--------------------------------------------------------------------------
    | ROUTE CRUD BUKU
    |--------------------------------------------------------------------------
    */

    Route::resource('books', BookController::class);


    /*
    |--------------------------------------------------------------------------
    | ROUTE CRUD ANGGOTA
    |--------------------------------------------------------------------------
    */

    Route::resource('members', MemberController::class);


    /*
    |--------------------------------------------------------------------------
    | ROUTE PEMINJAMAN
    |--------------------------------------------------------------------------
    | Hanya index, create, dan store.
    | Pengembalian akan dibuat pada Pertemuan 12.
    |--------------------------------------------------------------------------
    */

    Route::resource('loans', LoanController::class)
        ->only(['index', 'create', 'store']);

});


/*
|--------------------------------------------------------------------------
| ROUTE AUTENTIKASI LARAVEL BREEZE
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';
