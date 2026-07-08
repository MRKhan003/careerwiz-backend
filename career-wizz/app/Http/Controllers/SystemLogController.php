<?php

namespace App\Http\Controllers;

use App\Services\SystemLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SystemLogController extends Controller
{
    protected $systemLogService;

    public function __construct(SystemLogService $systemLogService)
    {
        $this->systemLogService = $systemLogService;
    }

    public function storeSystemLog(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'title' => 'required|string|max:255',
                'type' => 'required|string|in:critical,warnings,info',
                'error_description' => 'required|string',
                'user_id' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $logData = [
                'title' => $request->title,
                'type' => $request->type,
                'error_description' => $request->error_description,
                'user_id' => $request->user_id,
            ];

            $result = $this->systemLogService->createSystemLog($logData);

            return response()->json([
                'success' => true,
                'message' => 'System log created successfully',
                'log_id' => $result->id(),
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            \Log::error('System log creation failed: ' . $e->getMessage(), [
                'user_id' => $request->user_id ?? 'not_provided',
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create system log',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getAllSystemLogs(Request $request)
    {
        try {
            $perPage = $request->input('per_page', 20);
            $page = $request->input('page', 1);
            $offset = ($page - 1) * $perPage;

            // Single database query
            $logs = $this->systemLogService->getAllSystemLogs($perPage, $offset);

            // Calculate statistics from the fetched logs (no extra query)
            $statistics = $this->systemLogService->getErrorStatisticsFromLogs($logs);

            return response()->json([
                'success' => true,
                'logs' => $logs,
                'error_statistics' => $statistics,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $statistics['total']
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch system logs',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

