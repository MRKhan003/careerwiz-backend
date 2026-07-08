<?php

namespace App\Http\Controllers;

use App\Services\FirestoreService;
use Illuminate\Support\Facades\Log;

class FirestoreController extends Controller
{
    public function index(FirestoreService $firestore)
    {
        try {        
            $documents = $firestore->getCollection('Users');

            $data = [];
                    
            return response()->json([
                'success' => true,
                'message' => 'Firestore connection successful',
                'data' => $data,
                'timestamp' => now()->toISOString()
            ]);
            
        } catch (\Exception $e) {        
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to connect to Firestore'
            ], 500);
        }
    }
}
