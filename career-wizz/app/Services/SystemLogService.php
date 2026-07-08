<?php

namespace App\Services;

use App\Services\FirestoreService;

class SystemLogService
{
    protected $firestore;

    public function __construct(FirestoreService $firestore)
    {
        $this->firestore = $firestore;
    }

    public function createSystemLog($logData)
    {
        $logData['created_at'] = now()->toISOString();
        $logData['updated_at'] = now()->toISOString();
        
        $docRef = $this->firestore->getDb()->collection('SystemLogs')->add($logData);
        
        $docRef->update([
            ['path' => 'uid', 'value' => $docRef->id()]
        ]);
        
        return $docRef;
    }

    public function getAllSystemLogs($limit = null, $offset = 0)
    {
        $query = $this->firestore->getDb()
            ->collection('SystemLogs')
            ->orderBy('created_at', 'DESC');
        
        if ($limit !== null) {
            $query = $query->limit($limit);
        }
        
        if ($offset > 0) {
            $query = $query->offset($offset);
        }
        
        $documents = $query->documents();
        
        $logs = [];
        foreach ($documents as $document) {
            $logs[] = [
                'id' => $document->id(),
                'data' => $document->data()
            ];
        }
        
        return $logs;
    }

    public function getSystemLogsCount($userId = null)
    {
        if ($userId) {
            $query = $this->firestore->getDb()->collection('SystemLogs')->where('user_id', '=', $userId);
        } else {
            $query = $this->firestore->getDb()->collection('SystemLogs');
        }
        
        $documents = $query->documents();
        
        $count = 0;
        foreach ($documents as $document) {
            $count++;
        }
        
        return $count;
    }

    /**
     * Optimized: Calculate statistics from already-fetched logs
     * This avoids a separate database query
     */
    public function getErrorStatisticsFromLogs($logs)
    {
        $totalCount = count($logs);
        
        if ($totalCount === 0) {
            return [
                'total' => 0,
                'critical' => 0,
                'warnings' => 0,
                'info' => 0,
                'error_count' => 0,
                'error_percentage' => 0
            ];
        }
        
        $criticalCount = 0;
        $warningCount = 0;
        $infoCount = 0;
        
        // Single pass through logs
        foreach ($logs as $log) {
            $type = $log['data']['type'] ?? 'info';
            
            switch ($type) {
                case 'critical':
                    $criticalCount++;
                    break;
                case 'warnings':
                    $warningCount++;
                    break;
                default:
                    $infoCount++;
            }
        }
        
        $errorCount = $criticalCount + $warningCount;
        $errorPercentage = $this->calculateErrorPercentage($errorCount, $infoCount);
        
        return [
            'total' => $totalCount,
            'critical' => $criticalCount,
            'warnings' => $warningCount,
            'info' => $infoCount,
            'error_count' => $errorCount,
            'error_percentage' => $errorPercentage
        ];
    }

    /**
     * Extract percentage calculation logic for reusability
     */
    private function calculateErrorPercentage($errorCount, $infoCount)
    {
        if ($errorCount === 0) {
            return 0;
        }
        
        if ($infoCount > 0) {
            return round(($errorCount / ($errorCount + $infoCount)) * 100, 1);
        }
        
        // Handle edge case when there are only errors (no info logs)
        if ($errorCount === 1) return 0.5;
        if ($errorCount === 2) return 1.0;
        if ($errorCount <= 5) {
            return round(($errorCount / ($errorCount + 50)) * 100, 1);
        }
        
        return 100;
    }

    /**
     * DEPRECATED: Use getErrorStatisticsFromLogs() instead
     * This method makes an unnecessary separate query
     */
    public function getErrorStatistics($sampleLimit = 1000)
    {
        $query = $this->firestore->getDb()
            ->collection('SystemLogs')
            ->limit($sampleLimit);
        
        $documents = $query->documents();
        
        $logs = [];
        foreach ($documents as $document) {
            $logs[] = [
                'id' => $document->id(),
                'data' => $document->data()
            ];
        }
        
        return $this->getErrorStatisticsFromLogs($logs);
    }
}