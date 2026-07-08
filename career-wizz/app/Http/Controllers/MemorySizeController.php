<?php

namespace App\Http\Controllers;

use App\Services\MemorySizeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MemorySizeController extends Controller
{
    protected $memorySizeService;

    public function __construct(MemorySizeService $memorySizeService)
    {
        $this->memorySizeService = $memorySizeService;
    }

    public function createMemorySize(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'key' => 'required|string|in:user cv,profile picture',
                'size' => 'required|numeric|min:0',
                'unit' => 'required|string|in:KB,MB,GB,B',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $result = $this->memorySizeService->createOrIncrementMemorySize(
                $request->key,
                $request->size,
                $request->unit
            );

            return response()->json([
                'success' => true,
                'message' => 'Memory size created/incremented successfully',
                'data' => $result,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            \Log::error('Memory size creation failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create/increment memory size',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getStorageUsage(Request $request)
    {
        try {
            $totalStorageGB = $request->get('total_storage_gb', 5);
            $usage = $this->memorySizeService->getStorageUsage($totalStorageGB);

            return response()->json([
                'success' => true,
                'message' => 'Storage usage calculated successfully',
                'data' => [
                    'usage_percentage' => $usage['usage_percentage'],
                    'used_storage' => $usage['used_storage'] . ' ' . $usage['used_storage_unit'],
                    'total_storage' => $totalStorageGB . ' GB',
                    'memory_breakdown' => $usage['memory_sizes']
                ],
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to calculate storage usage',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
