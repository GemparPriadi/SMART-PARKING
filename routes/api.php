<?php

use App\Http\Controllers\AppController;
use Illuminate\Support\Facades\Route;

Route::post('/add/card', [AppController::class, 'addCard']);
Route::get('/check/card/{uid}/{status}/{from?}', [AppController::class, 'checkCard']);
Route::post('/delete/card', [AppController::class, 'deleteCard']);
Route::post('/edit/card', [AppController::class, 'editCard']);
Route::get('/list/card', [AppController::class, 'listCard']);
Route::post('/add/iot', [AppController::class, 'addIot']);
Route::post('/update/iot', [AppController::class, 'updateIot']);
Route::get("/list/iot", [AppController::class,"listIot"]);
Route::post("/monitoring", [AppController::class,"monitoring"]);
Route::get("/data", [AppController::class,"realtimeMonitoring"]);
Route::post('/rfid', [AppController::class,'gerbang']);
Route::post('/selot', [AppController::class,'selot']);
Route::get('/parkiran',[AppController::class,'cekSelotParkiran']);
Route::get('/status/gerbang',[AppController::class,'statusGerbang']);
Route::get('/riwayat/{uid?}', [AppController::class, 'showRiwayat']);