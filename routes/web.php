<?php

use App\Http\Controllers\SendController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AmoController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [AmoController::class, 'index']);
Route::post('/generate', [AmoController::class, 'generateContacts'])->name('generate');
Route::post('/find-duplicates', [AmoController::class, 'findDuplicates'])->name('find-duplicates');
Route::post('/send', [SendController::class, 'send'])->name('send');
Route::post('/generate-duplicates', [AmoController::class, 'createDuplicates'])->name('generate-duplicates');


