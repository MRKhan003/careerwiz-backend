<?php

namespace App\Services;

use App\Services\FirestoreService;

class CompanyDocumentService
{
    protected $firestore;

    public function __construct(FirestoreService $firestore)
    {
        $this->firestore = $firestore;
    }

    public function getAllActiveDocuments()
    {
        // First, get all documents ordered by created_at
        $query = $this->firestore->getDb()
            ->collection('companyDocuments')
            ->orderBy('created_at', 'desc');
        
        $documents = $query->documents();
        $result = [];
        
        foreach ($documents as $document) {
            $data = $document->data();
            // Filter for active documents in PHP
            if (isset($data['is_active']) && $data['is_active'] === true) {
                $result[] = [
                    'id' => $document->id(),
                    'data' => $data
                ];
            }
        }
        
        return $result;
    }

    public function getDocumentByType($type)
    {
        // Get the latest active document that contains the requested type
        $query = $this->firestore->getDb()
            ->collection('companyDocuments')
            ->where('is_active', '=', true)
            ->orderBy('created_at', 'desc');
        
        $documents = $query->documents();
        
        foreach ($documents as $document) {
            $data = $document->data();
            // Check if this document contains the requested type
            if (isset($data['documents'][$type])) {
                return [
                    'id' => $document->id(),
                    'data' => $data
                ];
            }
        }
        
        return null;
    }

    public function getDocumentById($documentId)
    {
        $document = $this->firestore->getDb()
            ->collection('companyDocuments')
            ->document($documentId)
            ->snapshot();
        
        if ($document->exists()) {
            return [
                'id' => $document->id(),
                'data' => $document->data()
            ];
        }
        
        return null;
    }

    public function createDocument($documentData)
    {
        $documentData['created_at'] = now()->toISOString();
        $documentData['updated_at'] = now()->toISOString();
        $documentData['is_active'] = true;
        
        $docRef = $this->firestore->getDb()
            ->collection('companyDocuments')
            ->add($documentData);
        
        return $docRef;
    }

    public function updateDocument($documentId, $updateData)
    {
        $firestoreUpdateData = [];
        
        foreach ($updateData as $field => $value) {
            $firestoreUpdateData[] = [
                'path' => $field,
                'value' => $value
            ];
        }
        
        $firestoreUpdateData[] = [
            'path' => 'updated_at',
            'value' => now()->toISOString()
        ];
        
        $this->firestore->getDb()
            ->collection('companyDocuments')
            ->document($documentId)
            ->update($firestoreUpdateData);
        
        return true;
    }

    public function deleteDocument($documentId)
    {
        $this->firestore->getDb()
            ->collection('companyDocuments')
            ->document($documentId)
            ->delete();
        
        return true;
    }

    public function deactivateDocument($documentId)
    {
        $this->firestore->getDb()
            ->collection('companyDocuments')
            ->document($documentId)
            ->update([
                ['path' => 'is_active', 'value' => false],
                ['path' => 'updated_at', 'value' => now()->toISOString()]
            ]);
        
        return true;
    }

    public function getDocumentHistory($documentType)
    {
        $query = $this->firestore->getDb()
            ->collection('companyDocuments')
            ->orderBy('created_at', 'desc');
        
        $documents = $query->documents();
        $result = [];
        
        foreach ($documents as $document) {
            $data = $document->data();
            // Check if this document contains the requested type
            if (isset($data['documents'][$documentType])) {
                $result[] = [
                    'id' => $document->id(),
                    'data' => $data
                ];
            }
        }
        
        return $result;
    }
}
