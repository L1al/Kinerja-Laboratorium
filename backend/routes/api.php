<?php

use App\Http\Controllers\Api\DashboardMonitoringController;
use Illuminate\Support\Facades\Route;

Route::get('/kpi', [DashboardMonitoringController::class, 'kpi']);
Route::get('/kerusakan', [DashboardMonitoringController::class, 'kerusakan']);
Route::get('/utilisasi', [DashboardMonitoringController::class, 'utilisasi']);
Route::get('/peringatan', [DashboardMonitoringController::class, 'peringatan']);
Route::get('/kategori-masalah', [DashboardMonitoringController::class, 'kategoriMasalah']);
