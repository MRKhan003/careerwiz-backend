<?php

namespace App\Services;

use Google\Cloud\Firestore\FirestoreClient;

class FirestoreService
{
    protected $db;

    public function __construct()
    {
        $this->db = new FirestoreClient([
            'keyFilePath' => storage_path('app/firebase-key.json'),
            'projectId' => env('FIREBASE_PROJECT_ID'),
        ]);
    }

    public function getDb()
    {
        return $this->db;
    }

    public function getCollection($collection)
    {
        return $this->db->collection($collection)->documents();
    }

    public function addDocument($collection, $data)
    {
        return $this->db->collection($collection)->add($data);
    }

}
