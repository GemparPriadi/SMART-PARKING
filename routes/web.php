<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\UserController;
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

Route::get('/', [UserController::class,'index'])->name('index');
Route::get('/kelola-user', [UserController::class, 'kelolaUser'])->name('kelola.user');

Route::get('/reg', function () {
    return view('register');
});

Route::get('/login', function () {
    return view('index');
});

Route::post('/login',[UserController::class,'login'])->name('login');
Route::post('/register',[UserController::class,'register'])->name('register');
Route::get('/logout',[UserController::class,'logout'])->name('logout');
Route::post('/user', [UserController::class, 'store'])->name('user.store');
Route::delete('/user/{id}', [UserController::class, 'destroy'])->name('user.destroy');
Route::put('/update/user/{id}', [UserController::class, 'update'])->name('user.update');
Route::post('/update/card', [AppController::class, 'editCard'])->name('card.update');
Route::post('/delete/card', [AppController::class, 'deleteCard'])->name('card.delete');
Route::get('/list/card', [AppController::class, 'listCard'])->name('card.list');
Route::post('/add/card', [AppController::class, 'addCard'])->name('card.add');
Route::get('/export/riwayat', [AppController::class, 'exportRiwayat'])->name('riwayat.export');
