<?php

namespace App\Services;

use App\Services\FirestoreService;

class SSOUserService
{
    protected $firestore;

    public function __construct(FirestoreService $firestore)
    {
        $this->firestore = $firestore;
    }

    public function findSSOUserByProviderId($providerId, $provider)
    {
        $query = $this->firestore->getDb()
            ->collection('SSOUsers')
            ->where('provider_id', '=', $providerId)
            ->where('provider', '=', $provider)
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

    public function findSSOUserByEmail($email, $provider)
    {
        $query = $this->firestore->getDb()
            ->collection('SSOUsers')
            ->where('email', '=', $email)
            ->where('provider', '=', $provider)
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

    public function findSSOUserByEmailAnyProvider($email)
    {
        $query = $this->firestore->getDb()
            ->collection('SSOUsers')
            ->where('email', '=', $email)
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

    public function createSSOUser($ssoData)
    {
        $ssoData['created_at'] = now()->toISOString();
        $ssoData['last_login'] = now()->toISOString();
        
        $docRef = $this->firestore->getDb()->collection('SSOUsers')->add($ssoData);
        
        $docRef->update([
            ['path' => 'uid', 'value' => $docRef->id()]
        ]);
        
        return $docRef;
    }

    public function updateSSOLastLogin($ssoUserId)
    {
        $this->firestore->getDb()->collection('SSOUsers')->document($ssoUserId)->update([
            ['path' => 'last_login', 'value' => now()->toISOString()]
        ]);
    }

    public function updateSSOUser($ssoUserId, $updateData)
    {
        // Prepare update data in Firestore format
        $firestoreUpdateData = [];
        
        foreach ($updateData as $field => $value) {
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
        
        // Update the document in Firestore
        $this->firestore->getDb()->collection('SSOUsers')->document($ssoUserId)->update($firestoreUpdateData);
        
        return true;
    }


    public function getSSOUserById($ssoUserId)
    {
        $document = $this->firestore->getDb()->collection('SSOUsers')->document($ssoUserId)->snapshot();
        
        if ($document->exists()) {
            return [
                'id' => $document->id(),
                'data' => $document->data()
            ];
        }
        
        return null;
    }

    public function getAllSSOUsers()
    {
        $documents = $this->firestore->getDb()->collection('SSOUsers')->documents();
        $ssoUsers = [];
        
        foreach ($documents as $document) {
            $ssoUsers[] = [
                'id' => $document->id(),
                'uid' => $document->id(),
                'data' => $document->data()
            ];
        }
        
        return $ssoUsers;
    }

    public function deleteSSOUser($ssoUserId)
    {
        $this->firestore->getDb()->collection('SSOUsers')->document($ssoUserId)->delete();
        return true;
    }

    public function createSSOSession($ssoUserId, $ipAddress, $userAgent)
    {
        $sessionToken = bin2hex(random_bytes(32));
        
        $sessionData = [
            'sso_user_id' => $ssoUserId,
            'session_token' => $sessionToken,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => now()->toISOString(),
            'last_activity' => now()->toISOString(),
            'is_active' => true
        ];

        $this->firestore->getDb()->collection('SSOSessions')->add($sessionData);
        return $sessionToken;
    }

    public function validateSSOSession($sessionToken)
    {
        $query = $this->firestore->getDb()
            ->collection('SSOSessions')
            ->where('session_token', '=', $sessionToken)
            ->where('is_active', '=', true)
            ->limit(1);
        
        $documents = $query->documents();
        
        foreach ($documents as $document) {
            $data = $document->data();
            
            $this->firestore->getDb()->collection('SSOSessions')->document($document->id())->update([
                ['path' => 'last_activity', 'value' => now()->toISOString()]
            ]);
            
            return [
                'id' => $document->id(),
                'data' => $data
            ];
        }
        
        return null;
    }

    public function invalidateSSOSession($sessionToken)
    {
        $query = $this->firestore->getDb()
            ->collection('SSOSessions')
            ->where('session_token', '=', $sessionToken)
            ->where('is_active', '=', true)
            ->limit(1);
        
        $documents = $query->documents();
        
        foreach ($documents as $document) {
            $this->firestore->getDb()->collection('SSOSessions')->document($document->id())->update([
                ['path' => 'is_active', 'value' => false],
                ['path' => 'logged_out_at', 'value' => now()->toISOString()]
            ]);
            
            return true;
        }
        
        return false;
    }

    public function getSSOUserFromSession($sessionToken)
    {
        $session = $this->validateSSOSession($sessionToken);
        
        if (!$session) {
            return null;
        }
        
        $ssoUserId = $session['data']['sso_user_id'];
        return $this->getSSOUserById($ssoUserId);
    }
}
