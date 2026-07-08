<?php

namespace App\Http\Controllers;

use App\Services\UserHistoryService;
use App\Services\UserService;
use App\Services\SSOUserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class CvJobProcessingController extends Controller
{
    protected $userHistoryService;
    protected $userService;
    protected $ssoUserService;

    public function __construct(UserHistoryService $userHistoryService, UserService $userService, SSOUserService $ssoUserService)
    {
        $this->userHistoryService = $userHistoryService;
        $this->userService = $userService;
        $this->ssoUserService = $ssoUserService;
    }

    public function getCvJobProcessingAnalytics(Request $request)
    {
        try {
            $cacheKey = 'analytics:cv-job-processing';
            $data = Cache::remember($cacheKey, 120, function () {
                // Get all user histories
                $histories = $this->userHistoryService->getAllUserHistory();

                // Single-pass aggregation across histories
                $totalCvUploads = 0;
                $jobLinkCount = 0;
                $applicationsCount = 0;
                $dateRange = [];
                $daySlots = [];
                for ($hour = 0; $hour < 24; $hour++) {
                    $daySlots[sprintf('%02d:00', $hour)] = 0;
                }
                $weekSlots = ['Monday' => 0, 'Tuesday' => 0, 'Wednesday' => 0, 'Thursday' => 0, 'Friday' => 0, 'Saturday' => 0, 'Sunday' => 0];
                $monthSlots = [];
                for ($m = 1; $m <= 12; $m++) {
                    $monthSlots[Carbon::create()->month($m)->format('F')] = 0;
                }
                $timeRanges = [
                    '9 AM', '10 AM', '11 AM', '12 PM', '1 PM', '2 PM', '3 PM', '4 PM', '5 PM', '6 PM'
                ];
                $timeSlots = array_fill_keys($timeRanges, 0);
                $allowedSectors = ['IT', 'Health', 'Law', 'Educational', 'Finance', 'others'];
                $sectorCounts = array_fill_keys($allowedSectors, 0);

                foreach ($histories as $history) {
                    $data = $history['data'] ?? $history;

                    $hasCv = isset($data['userCv']) && !empty($data['userCv']);
                    $hasSug = isset($data['suggestions']) && !empty($data['suggestions']);
                    $hasRes = isset($data['result']) && !empty($data['result']);

                    if ($hasCv) {
                        $totalCvUploads++;
                    }
                    if ($hasSug) {
                        $jobLinkCount++;
                    }
                    if ($hasRes) {
                        $applicationsCount++;
                    }

                    if ($hasCv && isset($data['created_at'])) {
                        $createdAt = Carbon::parse($data['created_at']);
                        $date = $createdAt->format('Y-m-d');
                        if (!isset($dateRange[$date])) {
                            $dateRange[$date] = 0;
                        }
                        $dateRange[$date]++;

                        $hourKey = $createdAt->format('H:00');
                        if (isset($daySlots[$hourKey])) {
                            $daySlots[$hourKey]++;
                        }
                        $dow = $createdAt->format('l');
                        if (isset($weekSlots[$dow])) {
                            $weekSlots[$dow]++;
                        }
                        $monthName = $createdAt->format('F');
                        if (isset($monthSlots[$monthName])) {
                            $monthSlots[$monthName]++;
                        }

                        $hour = (int)$createdAt->format('G');
                        $timeMap = [
                            9 => '9 AM', 10 => '10 AM', 11 => '11 AM', 12 => '12 PM',
                            13 => '1 PM', 14 => '2 PM', 15 => '3 PM', 16 => '4 PM',
                            17 => '5 PM', 18 => '6 PM'
                        ];
                        $slot = $timeMap[$hour] ?? null;
                        if ($slot && isset($timeSlots[$slot])) {
                            $timeSlots[$slot]++;
                        }
                    }

                    $rawSector = $data['sector'] ?? null;
                    $sector = in_array($rawSector, $allowedSectors, true) ? $rawSector : 'others';
                    $sectorCounts[$sector]++;
                }

                $uniqueDays = count($dateRange);
                $averageDaily = $uniqueDays > 0 ? round($totalCvUploads / $uniqueDays, 1) : 0;

                $cvUploadsOverTime = [
                    'day' => array_values($daySlots),
                    'week' => array_values($weekSlots),
                    'month' => array_values($monthSlots),
                    'day_labels' => array_keys($daySlots),
                    'week_labels' => array_keys($weekSlots),
                    'month_labels' => array_keys($monthSlots)
                ];

                $total = array_sum($sectorCounts);
                $total = $total > 0 ? $total : 1;
                $sectorStats = [];
                foreach ($allowedSectors as $sectorName) {
                    $count = $sectorCounts[$sectorName];
                    $percentage = round(($count / $total) * 100, 1);
                    $sectorStats[] = [
                        'name' => $sectorName,
                        'applications' => $count,
                        'percentage' => $percentage,
                    ];
                }

                $conversionRate = $totalCvUploads > 0 ? round(($jobLinkCount / $totalCvUploads) * 100, 1) : 0;

                $countryStats = $this->calculateCountryStats($histories);

                return [
                    'daily_cv_uploads' => [
                        'total_uploads' => $totalCvUploads,
                        'unique_days' => $uniqueDays,
                        'average_daily' => $averageDaily
                    ],
                    'job_link_processing' => $jobLinkCount,
                    'conversion_rate' => $conversionRate,
                    'applications_generated' => $applicationsCount,
                    'cv_uploads_over_time' => $cvUploadsOverTime,
                    'busiest_times' => $timeSlots,
                    'sector_stats' => $sectorStats,
                    'country_stats' => $countryStats
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve CV job processing analytics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function calculateDailyCvUploads($histories)
    {
        // Count total CV uploads (histories with userCv key)
        $totalCvUploads = 0;
        $dateRange = [];
        
        foreach ($histories as $history) {
            $data = $history['data'] ?? $history;
            if (isset($data['userCv']) && !empty($data['userCv'])) {
                $totalCvUploads++;
                
                // Extract date from history timestamp
                if (isset($data['created_at'])) {
                    $date = Carbon::parse($data['created_at'])->format('Y-m-d');
                    if (!isset($dateRange[$date])) {
                        $dateRange[$date] = 0;
                    }
                    $dateRange[$date]++;
                }
            }
        }
        
        // Calculate average daily uploads
        $uniqueDays = count($dateRange);
        $averageDaily = $uniqueDays > 0 ? round($totalCvUploads / $uniqueDays, 1) : 0;
        
        return [
            'total_uploads' => $totalCvUploads,
            'unique_days' => $uniqueDays,
            'average_daily' => $averageDaily
        ];
    }

    private function calculateJobLinkProcessing($histories)
    {
        // Count histories with suggestions key (job link processing)
        $jobLinkCount = 0;
        
        foreach ($histories as $history) {
            $data = $history['data'] ?? $history;
            if (isset($data['suggestions']) && !empty($data['suggestions'])) {
                $jobLinkCount++;
            }
        }
        
        return $jobLinkCount;
    }

    private function calculateConversionRate($histories)
    {
        $totalJobLinks = $this->calculateJobLinkProcessing($histories);
        $totalCvUploads = 0;
        
        foreach ($histories as $history) {
            $data = $history['data'] ?? $history;
            if (isset($data['userCv']) && !empty($data['userCv'])) {
                $totalCvUploads++;
            }
        }
        
        if ($totalCvUploads > 0) {
            $conversionRate = round(($totalJobLinks / $totalCvUploads) * 100, 1);
        } else {
            $conversionRate = 0;
        }
        
        return $conversionRate;
    }

    private function calculateApplicationsGenerated($histories)
    {
        // Count histories with result key (applications generated)
        $applicationsCount = 0;
        
        foreach ($histories as $history) {
            $data = $history['data'] ?? $history;
            if (isset($data['result']) && !empty($data['result'])) {
                $applicationsCount++;
            }
        }
        
        return $applicationsCount;
    }

    private function calculateCvUploadsOverTime($histories)
    {
        $dayData = [];
        $weekData = [];
        $monthData = [];
        
        // Initialize time slots for day (12 AM to 11 PM)
        $daySlots = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $daySlots[sprintf('%02d:00', $hour)] = 0;
        }
        
        // Initialize week data (Monday to Sunday)
        $weekSlots = ['Monday' => 0, 'Tuesday' => 0, 'Wednesday' => 0, 'Thursday' => 0, 'Friday' => 0, 'Saturday' => 0, 'Sunday' => 0];
        
        // Initialize month data (January to December)
        $monthSlots = [];
        for ($month = 1; $month <= 12; $month++) {
            $monthSlots[Carbon::create()->month($month)->format('F')] = 0;
        }
        
        foreach ($histories as $history) {
            $data = $history['data'] ?? $history;
            if (isset($data['userCv']) && !empty($data['userCv']) && isset($data['created_at'])) {
                $createdAt = Carbon::parse($data['created_at']);
                
                // Day data - by hour
                $hour = $createdAt->format('H:00');
                if (isset($daySlots[$hour])) {
                    $daySlots[$hour]++;
                }
                
                // Week data - by day of week
                $dayOfWeek = $createdAt->format('l');
                if (isset($weekSlots[$dayOfWeek])) {
                    $weekSlots[$dayOfWeek]++;
                }
                
                // Month data - by month
                $monthName = $createdAt->format('F');
                if (isset($monthSlots[$monthName])) {
                    $monthSlots[$monthName]++;
                }
            }
        }
        
        return [
            'day' => array_values($daySlots),
            'week' => array_values($weekSlots),
            'month' => array_values($monthSlots),
            'day_labels' => array_keys($daySlots),
            'week_labels' => array_keys($weekSlots),
            'month_labels' => array_keys($monthSlots)
        ];
    }

    private function calculateBusiestUploadTimes($histories)
    {
        $timeSlots = [];
        
        // Initialize time slots (9 AM to 6 PM)
        $timeRanges = [
            '9 AM', '10 AM', '11 AM', '12 PM', '1 PM', '2 PM', '3 PM', '4 PM', '5 PM', '6 PM'
        ];
        
        foreach ($timeRanges as $time) {
            $timeSlots[$time] = 0;
        }
        
        foreach ($histories as $history) {
            $data = $history['data'] ?? $history;
            if (isset($data['userCv']) && !empty($data['userCv']) && isset($data['created_at'])) {
                $createdAt = Carbon::parse($data['created_at']);
                $hour = $createdAt->hour;
                
                // Map hour to time slot
                $timeSlot = $this->getTimeSlot($hour);
                if (isset($timeSlots[$timeSlot])) {
                    $timeSlots[$timeSlot]++;
                }
            }
        }
        
        return $timeSlots;
    }

    private function getTimeSlot($hour)
    {
        $timeMap = [
            9 => '9 AM', 10 => '10 AM', 11 => '11 AM', 12 => '12 PM',
            13 => '1 PM', 14 => '2 PM', 15 => '3 PM', 16 => '4 PM',
            17 => '5 PM', 18 => '6 PM'
        ];
        
        return $timeMap[$hour] ?? 'Other';
    }

    private function calculateSectorStats($histories)
    {
        $allowedSectors = ['IT', 'Health', 'Law', 'Educational', 'Finance', 'others'];
        $sectorCounts = array_fill_keys($allowedSectors, 0);

        foreach ($histories as $history) {
            $data = $history['data'] ?? $history;
            $rawSector = $data['sector'] ?? null;
            if (!$rawSector || !in_array($rawSector, $allowedSectors, true)) {
                $sector = 'others';
            } else {
                $sector = $rawSector;
            }
            $sectorCounts[$sector]++;
        }

        $total = array_sum($sectorCounts);
        $total = $total > 0 ? $total : 1; // avoid division by zero

        $stats = [];
        foreach ($allowedSectors as $sectorName) {
            $count = $sectorCounts[$sectorName];
            $percentage = round(($count / $total) * 100, 1);
            $stats[] = [
                'name' => $sectorName,
                'applications' => $count,
                'percentage' => $percentage,
            ];
        }

        return $stats;
    }

    private function calculateCountryStats($histories)
    {
        $countryStats = [];
        $userCache = [];
        
        foreach ($histories as $history) {
            $data = $history['data'] ?? $history;
            $userId = $data['userId'] ?? null;
            
            if (!$userId) {
                continue;
            }
            
            $country = null;
            
            if (!isset($userCache[$userId])) {
                $user = $this->userService->findUserById($userId);
                if ($user) {
                    $country = $user['data']['country'] ?? 'Unknown';
                } else {
                    $ssoUser = $this->ssoUserService->getSSOUserById($userId);
                    if ($ssoUser) {
                        $country = $ssoUser['data']['country'] ?? 'Unknown';
                    } else {
                        $country = 'Unknown';
                    }
                }
                $userCache[$userId] = $country;
            } else {
                $country = $userCache[$userId];
            }
            
            if (!$country || $country === 'Unknown') {
                $country = 'Unknown';
            }
            
            if (!isset($countryStats[$country])) {
                $countryStats[$country] = [
                    'cv_uploads' => 0,
                    'job_link_processing' => 0,
                    'application_submission' => 0
                ];
            }
            
            $hasCv = isset($data['userCv']) && !empty($data['userCv']);
            $hasSug = isset($data['suggestions']) && !empty($data['suggestions']);
            $hasRes = isset($data['result']) && !empty($data['result']);
            
            if ($hasCv) {
                $countryStats[$country]['cv_uploads']++;
            }
            if ($hasSug) {
                $countryStats[$country]['job_link_processing']++;
            }
            if ($hasRes) {
                $countryStats[$country]['application_submission']++;
            }
        }
        
        $result = [];
        $totalCvUploads = 0;
        $totalJobLinks = 0;
        $totalApplications = 0;
        
        foreach ($countryStats as $country => $stats) {
            $totalCvUploads += $stats['cv_uploads'];
            $totalJobLinks += $stats['job_link_processing'];
            $totalApplications += $stats['application_submission'];
        }
        
        foreach ($countryStats as $country => $stats) {
            $cvPercentage = $totalCvUploads > 0 ? round(($stats['cv_uploads'] / $totalCvUploads) * 100, 1) : 0;
            $jobLinkPercentage = $totalJobLinks > 0 ? round(($stats['job_link_processing'] / $totalJobLinks) * 100, 1) : 0;
            $applicationPercentage = $totalApplications > 0 ? round(($stats['application_submission'] / $totalApplications) * 100, 1) : 0;
            
            $result[] = [
                'country' => $country,
                'cv_uploads' => [
                    'total' => $stats['cv_uploads'],
                    'percentage' => $cvPercentage
                ],
                'job_link_processing' => [
                    'total' => $stats['job_link_processing'],
                    'percentage' => $jobLinkPercentage
                ],
                'application_submission' => [
                    'total' => $stats['application_submission'],
                    'percentage' => $applicationPercentage
                ]
            ];
        }
        
        usort($result, function($a, $b) {
            return $b['cv_uploads']['total'] <=> $a['cv_uploads']['total'];
        });
        
        return $result;
    }
}
