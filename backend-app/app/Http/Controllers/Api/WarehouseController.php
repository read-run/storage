<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;

class WarehouseController extends Controller
{
    public function index(): JsonResponse
    {
        $warehouses = Warehouse::query()
            ->orderBy('id')
            ->get(['id', 'code', 'name']);

        return response()->json([
            'success' => true,
            'data' => $warehouses,
        ]);
    }
}
