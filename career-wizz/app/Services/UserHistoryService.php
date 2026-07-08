<?php

namespace App\Services;

use App\Services\FirestoreService;

class UserHistoryService
{
    protected $firestore;

    public function __construct(FirestoreService $firestore)
    {
        $this->firestore = $firestore;
    }

    public function getUserHistory($userId, $limit = null, $offset = 0)
    {
        $query = $this->firestore->getDb()->collection('UserHistory')
            ->where('userId', '=', $userId);
        
        if ($limit !== null) {
            $query = $query->limit($limit);
        }
        
        if ($offset > 0) {
            $query = $query->offset($offset);
        }
        
        $documents = $query->documents();
        
        $history = [];
        foreach ($documents as $document) {
            $history[] = [
                'id' => $document->id(),
                'data' => $document->data()
            ];
        }
        
        // Sort by created_at in PHP since Firestore composite index is not available
        usort($history, function($a, $b) {
            $createdAtA = $a['data']['created_at'] ?? '';
            $createdAtB = $b['data']['created_at'] ?? '';
            return strcmp($createdAtB, $createdAtA); // DESC order
        });
        
        return $history;
    }

    public function getUserHistoryById($historyId)
    {
        $document = $this->firestore->getDb()->collection('UserHistory')->document($historyId)->snapshot();
        
        if ($document->exists()) {
            return [
                'id' => $document->id(),
                'data' => $document->data()
            ];
        }
        
        return null;
    }

    public function createUserHistory($historyData)
    {
        // Add timestamps
        $historyData['created_at'] = now()->toISOString();
        $historyData['updated_at'] = now()->toISOString();
        
        // Create the document and get the document reference
        $docRef = $this->firestore->getDb()->collection('UserHistory')->add($historyData);
        
        // Update the document with the uid field using the correct Firestore format
        $docRef->update([
            ['path' => 'uid', 'value' => $docRef->id()]
        ]);
        
        return $docRef;
    }

    public function updateUserHistory($historyId, $updateData)
    {
        // Prepare update data in Firestore format
        $firestoreUpdateData = [];
        
        foreach ($updateData as $field => $value) {
            // Add field path for Firestore update
            $firestoreUpdateData[] = [
                'path' => $field,
                'value' => $value
            ];
        }
        
        // Add updated_at timestamp
        $firestoreUpdateData[] = [
            'path' => 'updated_at',
            'value' => now()->toISOString()
        ];
        
        // Update the document in Firestore using the correct format
        $this->firestore->getDb()->collection('UserHistory')->document($historyId)->update($firestoreUpdateData);
        
        return true;
    }

    public function storeOrUpdateUserHistory($userId, $historyData)
    {
        // Check if user history already exists
        $existingHistory = $this->firestore->getDb()
            ->collection('UserHistory')
            ->where('userId', '=', $userId)
            ->limit(1)
            ->documents();
        
        $existingDoc = null;
        foreach ($existingHistory as $document) {
            $existingDoc = $document;
            break;
        }
        
        if ($existingDoc) {
            // Update existing history
            return $this->updateUserHistory($existingDoc->id(), $historyData);
        } else {
            // Create new history
            $historyData['userId'] = $userId;
            return $this->createUserHistory($historyData);
        }
    }

    public function deleteUserHistory($historyId)
    {
        $this->firestore->getDb()->collection('UserHistory')->document($historyId)->delete();
        return true;
    }

    public function deleteAllUserHistory($userId)
    {
        $query = $this->firestore->getDb()->collection('UserHistory')->where('userId', '=', $userId);
        $documents = $query->documents();
        
        $deletedCount = 0;
        foreach ($documents as $document) {
            $document->reference()->delete();
            $deletedCount++;
        }
        
        return $deletedCount;
    }

    public function getAllUserHistory()
    {
        $documents = $this->firestore->getDb()->collection('UserHistory')->documents();
        $history = [];
        
        foreach ($documents as $document) {
            $history[] = [
                'id' => $document->id(),
                'uid' => $document->id(),
                'data' => $document->data()
            ];
        }
        
        return $history;
    }

    public function getUserHistoryCount($userId)
    {
        $query = $this->firestore->getDb()->collection('UserHistory')->where('userId', '=', $userId);
        $documents = $query->documents();
        
        $count = 0;
        foreach ($documents as $document) {
            $count++;
        }
        
        return $count;
    }
}
