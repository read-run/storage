<?php

use App\Http\Controllers\Api\CapacityController;
use App\Http\Controllers\Api\CapacityForecastController;
use App\Http\Controllers\Api\SyncConfigController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\WarehouseController;
use App\Http\Controllers\Api\WmsController;
use Illuminate\Support\Facades\Route;

Route::get('/warehouses', [WarehouseController::class, 'index']);
Route::get('/capacity-records', [CapacityController::class, 'index']);
Route::get('/capacity-forecast', [CapacityForecastController::class, 'index']);
Route::get('/wms-overviews', [WmsController::class, 'index']);

Route::get('/sync-configs', [SyncConfigController::class, 'index']);
Route::post('/sync-configs/feishu', [SyncConfigController::class, 'storeFeishu']);
Route::put('/sync-configs/feishu/{id}', [SyncConfigController::class, 'updateFeishu']);
Route::delete('/sync-configs/feishu/{id}', [SyncConfigController::class, 'destroyFeishu']);
Route::post('/sync-configs/feishu/{id}/activate', [SyncConfigController::class, 'activateFeishu']);
Route::post('/sync-configs/wms', [SyncConfigController::class, 'storeWms']);
Route::put('/sync-configs/wms/{id}', [SyncConfigController::class, 'updateWms']);
Route::delete('/sync-configs/wms/{id}', [SyncConfigController::class, 'destroyWms']);
Route::post('/sync-configs/wms/{id}/activate', [SyncConfigController::class, 'activateWms']);

Route::post('/sync/feishu', [SyncController::class, 'syncFeishu']);
Route::post('/sync/wms', [SyncController::class, 'syncWms']);
