<?php

use App\Http\Controllers\Api\ObatAcuanController;
use Illuminate\Support\Facades\Route;

Route::get('/klinik/obat-acuan', [ObatAcuanController::class, 'index'])->name('api.klinik.obat_acuan');
