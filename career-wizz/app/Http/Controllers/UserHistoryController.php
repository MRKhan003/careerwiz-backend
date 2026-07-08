<?php

namespace App\Http\Controllers;

use App\Services\UserHistoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UserHistoryController extends Controller
{
    protected $userHistoryService;

    public function __construct(UserHistoryService $userHistoryService)
    {
        $this->userHistoryService = $userHistoryService;
    }

    public function getUserHistory(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|string',
                'page' => 'sometimes|integer|min:1',
                'per_page' => 'sometimes|integer|min:1|max:100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $userId = $request->user_id;
            $page = $request->get('page', 1);
            $perPage = $request->get('per_page', 10);
            $offset = ($page - 1) * $perPage;
            
            // Get user history with pagination
            $history = $this->userHistoryService->getUserHistory($userId, $perPage, $offset);
            
            // Get total count for pagination metadata
            $totalCount = $this->userHistoryService->getUserHistoryCount($userId);
            $totalPages = ceil($totalCount / $perPage);

            return response()->json([
                'success' => true,
                'message' => 'User history retrieved successfully',
                'user_id' => $userId,
                'history' => $history,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total_items' => $totalCount,
                    'total_pages' => $totalPages,
                    'has_next_page' => $page < $totalPages,
                    'has_prev_page' => $page > 1,
                    'next_page' => $page < $totalPages ? $page + 1 : null,
                    'prev_page' => $page > 1 ? $page - 1 : null,
                ],
                'count' => count($history),
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve user history',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function storeUserHistory(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|string',
                'sector' => 'required|string|in:IT,Health,Law,Educational,Finance,Others',
                'userCv' => 'sometimes|array',
                'userCv.path' => 'sometimes|string',
                'userCv.job_description' => 'sometimes|string',
                'userCv.job_title' => 'sometimes|string',
                'userCv.cv_summary' => 'sometimes|string',
                'suggestions' => 'sometimes|array',
                'suggestions.requirements' => 'sometimes|array',
                'suggestions.matching_score' => 'sometimes|numeric|min:0|max:100',
                'suggestions.missing_skills' => 'sometimes|array',
                'suggestions.suggestions' => 'sometimes|array',
                'result' => 'sometimes|array',
                'result.interview_score' => 'sometimes|numeric|min:0|max:100',
                'result.interview_result' => 'sometimes|string',
                'result.answered_questions' => 'sometimes|string',
                'result.questions_generated' => 'sometimes|numeric',
                'result.time_taken' => 'sometimes|numeric|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $userId = $request->user_id;
            
            // Prepare history data - only include fields that are provided
            $historyData = ['userId' => $userId, 'sector' => $request->sector];
            
            if ($request->has('userCv') && !empty($request->userCv)) {
                $historyData['userCv'] = $request->userCv;
            }
            
            if ($request->has('suggestions') && !empty($request->suggestions)) {
                $historyData['suggestions'] = $request->suggestions;
            }
            
            if ($request->has('result') && !empty($request->result)) {
                $historyData['result'] = $request->result;
            }

            // Create new history
            $result = $this->userHistoryService->createUserHistory($historyData);

            return response()->json([
                'success' => true,
                'message' => 'User history created successfully',
                'user_id' => $userId,
                'history_id' => $result->id(),
                'created_fields' => array_keys($historyData),
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            \Log::error('User history creation failed: ' . $e->getMessage(), [
                'user_id' => $request->user_id ?? 'not_provided',
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create user history',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateUserHistory(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'history_id' => 'required|string',
                'sector' => 'sometimes|string|in:IT,Health,Law,Educational,Finance,others',
                'userCv' => 'sometimes|array',
                'userCv.path' => 'sometimes|string',
                'userCv.job_description' => 'sometimes|string',
                'userCv.job_title' => 'sometimes|string',
                'userCv.cv_summary' => 'sometimes|string',
                'suggestions' => 'sometimes|array',
                'suggestions.requirements' => 'sometimes|array',
                'suggestions.matching_score' => 'sometimes|numeric|min:0|max:100',
                'suggestions.missing_skills' => 'sometimes|array',
                'suggestions.suggestions' => 'sometimes|array',
                'result' => 'sometimes|array',
                'result.interview_score' => 'sometimes|numeric|min:0|max:100',
                'result.interview_result' => 'sometimes|string',
                'result.answered_questions' => 'sometimes|string',
                'result.questions_generated' => 'sometimes|numeric',
                'result.time_taken' => 'sometimes|numeric|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $historyId = $request->history_id;
            
            // Check if history exists
            $existingHistory = $this->userHistoryService->getUserHistoryById($historyId);
            if (!$existingHistory) {
                return response()->json([
                    'success' => false,
                    'message' => 'User history not found'
                ], 404);
            }

            // Prepare update data (only include fields that are being updated)
            $updateData = [];
            if ($request->has('sector')) {
                $updateData['sector'] = $request->sector;
            }
            if ($request->has('userCv')) {
                $updateData['userCv'] = $request->userCv;
            }
            if ($request->has('suggestions')) {
                $updateData['suggestions'] = $request->suggestions;
            }
            if ($request->has('result')) {
                $updateData['result'] = $request->result;
            }

            if (empty($updateData)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No fields to update'
                ], 400);
            }

            // Update user history
            $result = $this->userHistoryService->updateUserHistory($historyId, $updateData);

            return response()->json([
                'success' => true,
                'message' => 'User history updated successfully',
                'history_id' => $historyId,
                'updated_fields' => array_keys($updateData),
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            \Log::error('User history update failed: ' . $e->getMessage(), [
                'history_id' => $request->history_id ?? 'not_provided',
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update user history',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getSpecificUserHistory(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'history_id' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $historyId = $request->history_id;
            
            // Get specific user history
            $history = $this->userHistoryService->getUserHistoryById($historyId);
            
            if (!$history) {
                return response()->json([
                    'success' => false,
                    'message' => 'User history not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'User history retrieved successfully',
                'history_id' => $historyId,
                'history' => $history,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve user history',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function deleteUserHistory(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'history_id' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $historyId = $request->history_id;
            
            // Check if history exists
            $existingHistory = $this->userHistoryService->getUserHistoryById($historyId);
            if (!$existingHistory) {
                return response()->json([
                    'success' => false,
                    'message' => 'User history not found'
                ], 404);
            }

            // Delete user history
            $result = $this->userHistoryService->deleteUserHistory($historyId);

            return response()->json([
                'success' => true,
                'message' => 'User history deleted successfully',
                'history_id' => $historyId,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete user history',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
