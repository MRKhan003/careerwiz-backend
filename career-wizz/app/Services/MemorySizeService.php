<?php

namespace App\Services;

use App\Services\FirestoreService;

class MemorySizeService
{
    protected $firestore;

    public function __construct(FirestoreService $firestore)
    {
        $this->firestore = $firestore;
    }

    private function convertToBytes($size, $unit)
    {
        $unit = strtoupper(trim($unit));
        $size = (float) $size;

        switch ($unit) {
            case 'KB':
                return $size * 1024;
            case 'MB':
                return $size * 1024 * 1024;
            case 'GB':
                return $size * 1024 * 1024 * 1024;
            case 'B':
            default:
                return $size;
        }
    }

    private function convertFromBytes($bytes)
    {
        if ($bytes >= 1024 * 1024 * 1024) {
            return [
                'size' => round($bytes / (1024 * 1024 * 1024), 2),
                'unit' => 'GB'
            ];
        } elseif ($bytes >= 1024 * 1024) {
            return [
                'size' => round($bytes / (1024 * 1024), 2),
                'unit' => 'MB'
            ];
        } elseif ($bytes >= 1024) {
            return [
                'size' => round($bytes / 1024, 2),
                'unit' => 'KB'
            ];
        } else {
            return [
                'size' => round($bytes, 2),
                'unit' => 'B'
            ];
        }
    }

    public function createOrIncrementMemorySize($memoryLabel, $size, $unit)
    {
        $newSizeBytes = $this->convertToBytes($size, $unit);

        $existingDoc = $this->getMemorySizeByLabel($memoryLabel);
        
        if ($existingDoc) {
            $existingData = $existingDoc['data'];
            $existingSize = $existingData['memory_size'] ?? 0;
            $existingUnit = $existingData['memory_unit'] ?? 'B';
            
            $existingSizeBytes = $this->convertToBytes($existingSize, $existingUnit);
            $totalBytes = $existingSizeBytes + $newSizeBytes;
            
            $converted = $this->convertFromBytes($totalBytes);
            
            $updateData = [
                ['path' => 'memory_size', 'value' => $converted['size']],
                ['path' => 'memory_unit', 'value' => $converted['unit']],
                ['path' => 'updated_at', 'value' => now()->toISOString()]
            ];
            
            $this->firestore->getDb()
                ->collection('MemorySizes')
                ->document($existingDoc['id'])
                ->update($updateData);
            
            return [
                'id' => $existingDoc['id'],
                'memory_label' => $memoryLabel,
                'memory_size' => $converted['size'],
                'memory_unit' => $converted['unit'],
                'previous_size' => $existingSize,
                'previous_unit' => $existingUnit,
                'added_size' => $size,
                'added_unit' => $unit
            ];
        } else {
            $converted = $this->convertFromBytes($newSizeBytes);
            
            $memoryData = [
                'memory_label' => $memoryLabel,
                'memory_size' => $converted['size'],
                'memory_unit' => $converted['unit'],
                'created_at' => now()->toISOString(),
                'updated_at' => now()->toISOString()
            ];
            
            $docRef = $this->firestore->getDb()
                ->collection('MemorySizes')
                ->add($memoryData);
            
            $docRef->update([
                ['path' => 'uid', 'value' => $docRef->id()]
            ]);
            
            return [
                'id' => $docRef->id(),
                'memory_label' => $memoryLabel,
                'memory_size' => $converted['size'],
                'memory_unit' => $converted['unit'],
                'previous_size' => 0,
                'previous_unit' => 'B',
                'added_size' => $size,
                'added_unit' => $unit
            ];
        }
    }

    public function getMemorySizeByLabel($memoryLabel)
    {
        $query = $this->firestore->getDb()
            ->collection('MemorySizes')
            ->where('memory_label', '=', $memoryLabel)
            ->limit(1);
        
        $documents = $query->documents();
        
        foreach ($documents as $document) {
            return [
                'id' => $document->id(),
                'data' => $document->data()
            ];
        }
        
        return null;
    }

    public function getStorageUsage($totalStorageGB = 5)
    {
        $userCvDoc = $this->getMemorySizeByLabel('user cv');
        $profilePicDoc = $this->getMemorySizeByLabel('profile picture');
        
        $totalBytes = 0;
        $memorySizes = [];
        
        if ($userCvDoc) {
            $data = $userCvDoc['data'];
            $size = $data['memory_size'] ?? 0;
            $unit = $data['memory_unit'] ?? 'B';
            $totalBytes += $this->convertToBytes($size, $unit);
            $memorySizes[] = [
                'id' => $userCvDoc['id'],
                'memory_label' => 'user cv',
                'memory_size' => $size,
                'memory_unit' => $unit
            ];
        }
        
        if ($profilePicDoc) {
            $data = $profilePicDoc['data'];
            $size = $data['memory_size'] ?? 0;
            $unit = $data['memory_unit'] ?? 'B';
            $totalBytes += $this->convertToBytes($size, $unit);
            $memorySizes[] = [
                'id' => $profilePicDoc['id'],
                'memory_label' => 'profile picture',
                'memory_size' => $size,
                'memory_unit' => $unit
            ];
        }
        
        $totalStorageBytes = $totalStorageGB * 1024 * 1024 * 1024;
        $usagePercentage = ($totalBytes / $totalStorageBytes) * 100;
        
        $converted = $this->convertFromBytes($totalBytes);
        
        if ($usagePercentage < 0.01) {
            $formattedPercentage = round($usagePercentage, 4);
        } elseif ($usagePercentage < 1) {
            $formattedPercentage = round($usagePercentage, 2);
        } else {
            $formattedPercentage = round($usagePercentage, 2);
        }
        
        return [
            'total_bytes' => $totalBytes,
            'total_storage_bytes' => $totalStorageBytes,
            'total_storage_gb' => $totalStorageGB,
            'usage_percentage' => $formattedPercentage,
            'used_storage' => $converted['size'],
            'used_storage_unit' => $converted['unit'],
            'memory_sizes' => $memorySizes
        ];
    }
}
