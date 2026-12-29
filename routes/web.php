<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeeController;
use App\Http\Controllers\PemilikKostController;
use App\Http\Controllers\PenyewaController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Auth;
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

Route::get('/', function () {
    return view('frontend.landing');
});

// Frontend baru (mengonsumsi API v1) — halaman publik, penjagaan via JS (token).
Route::get('/kost/{id}', function ($id) {
    return view('frontend.kost-detail', ['kostId' => $id]);
})->where('id', '[0-9]+')->name('frontend.kost');

Route::get('/masuk', function () {
    return view('frontend.auth');
})->name('frontend.login');

Route::get('/daftar', function () {
    return view('frontend.auth');
})->name('frontend.register');

Route::get('/penyewa', function () {
    return view('frontend.penyewa');
})->name('frontend.penyewa');

Route::get('/pemilik', function () {
    return view('frontend.pemilik');
})->name('frontend.pemilik');

Route::get('/admin', function () {
    return view('frontend.admin');
})->name('frontend.admin');

Route::get('homee', [HomeeController::class, 'index'])->name('home');
Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::group(['middleware' => 'role:admin'], function () {
    Route::resource('dashboard-admin', AdminController::class);
    Route::get('exportPdf{id}', [AdminController::class, 'downloadPDF'])->name('dashboard-admin.exportPdf');
    Route::get('daftarUser', [AdminController::class, 'showUser'])->name('dashboard-admin.daftarUser');
    Route::get('exportUser', [AdminController::class, 'exportUser'])->name('dashboard-admin.exportUser');
    Route::get('daftarUser/tambah', [AdminController::class, 'createUser'])->name('dashboard-admin.userCreate');
    Route::post('daftarUser', [AdminController::class, 'storeUser'])->name('dashboard-admin.userStore');
    Route::get('daftarUser/{id}/edit', [AdminController::class, 'editUser'])->name('dashboard-admin.userEdit');
    Route::put('daftarUser/{id}', [AdminController::class, 'updateUser'])->name('dashboard-admin.userUpdate');
    Route::delete('daftarUser/{id}', [AdminController::class, 'destroyUser'])->name('dashboard-admin.userDestroy');
    Route::get('daftarBooking', [AdminController::class, 'showBooking'])->name('dashboard-admin.daftarBooking');
    Route::post('daftarBooking/{id}/confirm', [AdminController::class, 'confirmBooking'])->name('dashboard-admin.bookingConfirm');
    // Route::get('getKost', [AdminController::class, 'getData'])->name('dashboard-admin.getData');

});

Route::group(['middleware' => 'role:pemilik'], function () {
    Route::resource('dashboard-pemilik', PemilikKostController::class);
    Route::get('exportPdfPemilik{id}', [PemilikKostController::class, 'downloadPDF'])->name('dashboard-pemilik.exportPdf');
    Route::get('daftarBookingPemilik', [PemilikKostController::class, 'daftarBooking'])->name('dashboard-pemilik.daftarBooking');
});

Route::group(['middleware' => 'role:penyewa'], function () {
    Route::resource('dashboard-penyewa', PenyewaController::class);
    Route::resource('booking', BookingController::class);
    Route::post('wishlist/{room}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
});
