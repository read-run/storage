<?php

use App\Http\Controllers\Api\CapacityController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\WarehouseController;
use App\Http\Controllers\Api\WmsController;
use Illuminate\Support\Facades\Route;

Route::get('/warehouses', [WarehouseController::class, 'index']);
Route::get('/capacity-records', [CapacityController::class, 'index']);
Route::get('/wms-overviews', [WmsController::class, 'index']);

Route::post('/sync/feishu', [SyncController::class, 'syncFeishu']);
Route::post('/sync/wms', [SyncController::class, 'syncWms']);
