<?php

use App\Http\Controllers\Api\CapacityController;
use App\Http\Controllers\Api\CapacityForecastController;
use App\Http\Controllers\Api\FeishuBotPushController;
use App\Http\Controllers\Api\SyncConfigController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\WuhanArrivalQueryController;
use App\Http\Controllers\Api\WarehouseController;
use App\Http\Controllers\Api\WmsController;
use Illuminate\Support\Facades\Route;

Route::get('/warehouses', [WarehouseController::class, 'index']);
Route::get('/capacity-records', [CapacityController::class, 'index']);
Route::get('/capacity-forecast', [CapacityForecastController::class, 'index']);
Route::get('/wms-overviews', [WmsController::class, 'index']);
Route::get('/wuhan-arrival-queries', [WuhanArrivalQueryController::class, 'index']);

Route::get('/sync-configs', [SyncConfigController::class, 'index']);
Route::get('/feishu-bot-push-config', [FeishuBotPushController::class, 'index']);
Route::put('/feishu-bot-push-config', [FeishuBotPushController::class, 'update']);
Route::post('/feishu-bot-push-config/test', [FeishuBotPushController::class, 'test']);
Route::get('/feishu-bot-push-config/chats', [FeishuBotPushController::class, 'chats']);
Route::post('/sync-configs/feishu', [SyncConfigController::class, 'storeFeishu']);
Route::put('/sync-configs/feishu/{id}', [SyncConfigController::class, 'updateFeishu']);
Route::delete('/sync-configs/feishu/{id}', [SyncConfigController::class, 'destroyFeishu']);
Route::post('/sync-configs/feishu/{id}/activate', [SyncConfigController::class, 'activateFeishu']);
Route::post('/sync-configs/arrival-feishu', [SyncConfigController::class, 'storeArrivalFeishu']);
Route::put('/sync-configs/arrival-feishu/{id}', [SyncConfigController::class, 'updateArrivalFeishu']);
Route::post('/sync-configs/arrival-feishu/{id}/activate', [SyncConfigController::class, 'activateArrivalFeishu']);
Route::post('/sync-configs/wms', [SyncConfigController::class, 'storeWms']);
Route::put('/sync-configs/wms/{id}', [SyncConfigController::class, 'updateWms']);
Route::delete('/sync-configs/wms/{id}', [SyncConfigController::class, 'destroyWms']);
Route::post('/sync-configs/wms/{id}/activate', [SyncConfigController::class, 'activateWms']);
Route::post('/sync-configs/arrival-wms', [SyncConfigController::class, 'storeArrivalWms']);
Route::put('/sync-configs/arrival-wms/{id}', [SyncConfigController::class, 'updateArrivalWms']);
Route::post('/sync-configs/arrival-wms/{id}/activate', [SyncConfigController::class, 'activateArrivalWms']);

Route::post('/sync/feishu', [SyncController::class, 'syncFeishu']);
Route::post('/sync/feishu-arrival', [SyncController::class, 'syncFeishuArrival']);
Route::post('/sync/wms', [SyncController::class, 'syncWms']);
