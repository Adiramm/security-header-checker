<?php

use App\Http\Controllers\ScanController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ScanController::class, 'index'])->name('scans.index');
Route::post('/scans', [ScanController::class, 'store'])->name('scans.store');
