<?php

namespace App\Http\Controllers;

use App\Services\FirestoreService;
use App\Services\UserService;
use App\Services\SSOUserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class InterviewPrepAnalyticsController extends Controller
{
    protected $firestoreService;
    protected $userService;
    protected $ssoUserService;

    public function __construct(FirestoreService $firestoreService, UserService $userService, SSOUserService $ssoUserService)
    {
        $this->firestoreService = $firestoreService;
        $this->userService = $userService;
        $this->ssoUserService = $ssoUserService;
    }

    public function getInterviewPrepAnalytics(Request $request)
    {
        try {
            $cacheKey = 'analytics:interview-prep:v2';
            $payload = Cache::remember($cacheKey, 120, function () {
                // Feature Users: total users count from Users collection
                $totalUsers = $this->countUsers();

                // Aggregate UserHistory
                $stats = $this->aggregateUserHistory();

                return [
                    'feature_users' => $totalUsers,
                    'avg_questions_generated' => $stats['avg_questions_generated'],
                    'mock_interviews_completed' => $stats['mock_interviews_completed'],
                    'avg_feedback_score' => $stats['avg_feedback_score'],
                    'attempts' => [
                        'users_who_attempted' => $stats['users_who_attempted'],
                        'first_attempt_success' => $stats['first_attempt_success'],
                        'required_retry' => $stats['required_retry']
                    ]
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Interview prep analytics retrieved successfully',
                'data' => $payload,
                'timestamp' => now()->toISOString()
            ]);
        } catch (\Exception $e) {
            \Log::error('Interview prep analytics failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve interview prep analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function countUsers()
    {
        try {
            // Match AnalyticsController logic: total signups = regular users + SSO users
            $regularUsers = $this->userService->getAllUsers();
            $ssoUsers = $this->ssoUserService->getAllSSOUsers();
            return count($regularUsers) + count($ssoUsers);
        } catch (\Exception $e) {
            \Log::error('Error counting users: ' . $e->getMessage());
            return 0;
        }
    }

    private function aggregateUserHistory()
    {
        $mockCompleted = 0;
        $sumScores = 0.0;
        $scoreCount = 0;
        $attemptUserIds = [];
        $firstSuccess = 0;
        $requiredRetry = 0;
        $sumQuestionsGenerated = 0.0;
        $questionsCount = 0;

        try {
            $query = $this->firestoreService->getDb()->collection('UserHistory');
            $documents = $query->documents();

            foreach ($documents as $document) {
                $data = $document->data();

                // Consider records with a non-empty result as completed mock interviews
                if (isset($data['result']) && !empty($data['result']) && is_array($data['result'])) {
                    $mockCompleted++;

                    // Track users who attempted
                    if (isset($data['userId'])) {
                        $attemptUserIds[] = $data['userId'];
                    }

                    // Average feedback score from result.interview_score if numeric
                    if (isset($data['result']['interview_score']) && is_numeric($data['result']['interview_score'])) {
                        $sumScores += (float)$data['result']['interview_score'];
                        $scoreCount++;
                    }

                    // Average questions generated from result.questions_generated if numeric
                    if (isset($data['result']['answered_questions']) && is_numeric($data['result']['answered_questions'])) {
                        $sumQuestionsGenerated += (float)$data['result']['answered_questions'];
                        $questionsCount++;
                    }

                    // First attempt success/fail based on result.interview_result
                    if (isset($data['result']['interview_result'])) {
                        $res = strtolower((string)$data['result']['interview_result']);
                        if ($res === 'pass' || $res === 'passed' || $res === 'success') {
                            $firstSuccess++;
                        } elseif ($res === 'fail' || $res === 'failed') {
                            $requiredRetry++;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::error('Error aggregating UserHistory for interview prep: ' . $e->getMessage());
        }

        $avgScore = $scoreCount > 0 ? round($sumScores / $scoreCount, 2) : 0;
        $avgQuestionsGenerated = $questionsCount > 0 ? round($sumQuestionsGenerated / $questionsCount, 1) : 0;

        return [
            'avg_questions_generated' => $avgQuestionsGenerated,
            'mock_interviews_completed' => $mockCompleted,
            'avg_feedback_score' => $avgScore,
            'users_who_attempted' => count(array_unique($attemptUserIds)),
            'first_attempt_success' => $firstSuccess,
            'required_retry' => $requiredRetry,
        ];
    }
}


