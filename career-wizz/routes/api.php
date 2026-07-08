<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FirestoreController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserHistoryController;
use App\Http\Controllers\CompanyDocumentController;
use App\Http\Controllers\SSOController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\CvJobProcessingController;
use App\Http\Controllers\InterviewPrepAnalyticsController;
use App\Http\Controllers\UserDemographicsController;
use App\Http\Controllers\SystemLogController;
use App\Http\Controllers\MemorySizeController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Protected routes that require session validation
Route::middleware('session.validate')->group(function () {
    Route::get('/auth/user', [UserController::class, 'getUser']);
    Route::put('/auth/update', [UserController::class, 'updateUser']);
    Route::delete('/auth/delete', [UserController::class, 'deleteUser']);
    Route::post('/auth/change-password', [UserController::class, 'changePassword']);
    
    // User History Routes
    Route::get('/user-history', [UserHistoryController::class, 'getUserHistory']);
    Route::get('/history', [UserHistoryController::class, 'getSpecificUserHistory']);
    Route::post('/user-history', [UserHistoryController::class, 'storeUserHistory']);
    Route::put('/user-history', [UserHistoryController::class, 'updateUserHistory']);
    Route::delete('/user-history', [UserHistoryController::class, 'deleteUserHistory']);
    
    // Company Documents Routes
    Route::get('/company-documents', [CompanyDocumentController::class, 'index']);
    Route::get('/company-documents/{type}', [CompanyDocumentController::class, 'getByType']);
    Route::post('/company-documents', [CompanyDocumentController::class, 'store']);

    
    Route::get('/auth/sso-user', [SSOController::class, 'getSSOUser']);
    Route::get('/auth/sso-users', [SSOController::class, 'getAllSSOUsers']);
    Route::delete('/auth/sso-user', [SSOController::class, 'deleteSSOUser']);
    
    // System Logs Routes
    Route::post('/system-logs', [SystemLogController::class, 'storeSystemLog']);
    Route::get('/system-logs/all', [SystemLogController::class, 'getAllSystemLogs']);
    
    // Memory Size Routes
    Route::post('/memory-size', [MemorySizeController::class, 'createMemorySize']);
    Route::get('/memory-size/usage', [MemorySizeController::class, 'getStorageUsage']);
});

Route::get('/test', function () {
    return response()->json([
        'message' => 'Hello from Laravel API!',
        'timestamp' => now(),
        'data' => [
            'users' => ['John', 'Jane', 'Bob'],
            'status' => 'active'
        ]
    ]);
});

Route::get('/firestore', [FirestoreController::class, 'index']);

// Public Authentication Routes (no session required)
Route::post('/auth/signup', [UserController::class, 'signup']);
Route::post('/auth/login', [UserController::class, 'login']);
Route::post('/auth/admin/login', [UserController::class, 'adminLogin']);
Route::post('/auth/logout', [UserController::class, 'logout']);
Route::post('/auth/check-email', [UserController::class, 'checkEmailExists']);
Route::post('/auth/forgot-password', [UserController::class, 'forgotPassword']);
Route::post('/auth/reset-password', [UserController::class, 'resetPassword']);

// SSO Authentication Routes
Route::post('/auth/google-login', [SSOController::class, 'googleLogin']);
Route::post('/auth/apple-login', [SSOController::class, 'appleLogin']);
Route::post('/auth/sso-logout', [SSOController::class, 'logout']);
Route::post('/auth/check-sso-email', [SSOController::class, 'checkSSOEmailExists']);
Route::get('/company-documents/show/{id}', [CompanyDocumentController::class, 'show']);
Route::put('/company-documents/{id}', [CompanyDocumentController::class, 'update']);
Route::delete('/company-documents/{id}', [CompanyDocumentController::class, 'destroy']);
Route::patch('/company-documents/{id}/deactivate', [CompanyDocumentController::class, 'deactivate']);

// Analytics Routes
Route::get('/analytics/user-growth-engagement', [AnalyticsController::class, 'getUserGrowthEngagement']);
Route::get('/analytics/user-growth-trends', [AnalyticsController::class, 'getUserGrowthTrends']);
Route::get('/analytics/session-analytics', [AnalyticsController::class, 'getSessionAnalytics']);
Route::get('/analytics/cv-job-processing', [CvJobProcessingController::class, 'getCvJobProcessingAnalytics']);
Route::get('/analytics/interview-prep', [InterviewPrepAnalyticsController::class, 'getInterviewPrepAnalytics']);
Route::get('/analytics/user-demographics', [UserDemographicsController::class, 'getUserDemographics']);
