<?php

namespace App\Services;

use App\Services\FirestoreService;
use App\Services\UserHistoryService;

class UserService
{
    protected $firestore;
    protected $userHistoryService;

    public function __construct(FirestoreService $firestore, UserHistoryService $userHistoryService)
    {
        $this->firestore = $firestore;
        $this->userHistoryService = $userHistoryService;
    }

    public function findUserByEmail($email)
    {
        $query = $this->firestore->getDb()->collection('Users')->where('email', '=', $email)->limit(1);
        $documents = $query->documents();
        
        foreach ($documents as $document) {
            return [
                'id' => $document->id(),
                'data' => $document->data()
            ];
        }
        
        return null;
    }

    public function findUserByUsername($username)
    {
        $query = $this->firestore->getDb()->collection('Users')->where('username', '=', $username)->limit(1);
        $documents = $query->documents();
        
        foreach ($documents as $document) {
            return [
                'id' => $document->id(),
                'data' => $document->data()
            ];
        }
        
        return null;
    }

    public function findUserById($userId)
    {
        $document = $this->firestore->getDb()->collection('Users')->document($userId)->snapshot();
        
        if ($document->exists()) {
            return [
                'id' => $document->id(),
                'data' => $document->data()
            ];
        }
        
        return null;
    }

    public function createUser($userData)
    {
        // Ensure admin flag is not settable from external input
        if (!array_key_exists('isadmin', $userData)) {
            $userData['isadmin'] = false;
        }

        // Hash the password before storing
        $userData['password'] = password_hash($userData['password'], PASSWORD_DEFAULT);
        $userData['created_at'] = now()->toISOString();
        
        // Create the document and get the document reference
        $docRef = $this->firestore->getDb()->collection('Users')->add($userData);
        
        // Update the document with the uid field using the correct Firestore format
        $docRef->update([
            ['path' => 'uid', 'value' => $docRef->id()]
        ]);
        
        return $docRef;
    }

    public function verifyUserCredentials($email, $password)
    {
        $user = $this->findUserByEmail($email);
        
        if ($user && password_verify($password, $user['data']['password'])) {
            return $user;
        }
        
        return null;
    }

    public function updateUser($userId, $updateData)
    {
        // Prepare update data in Firestore format
        $firestoreUpdateData = [];
        
        foreach ($updateData as $field => $value) {
            // Hash the password if it's being updated
            if ($field === 'password') {
                $value = password_hash($value, PASSWORD_DEFAULT);
            }
            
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
        $this->firestore->getDb()->collection('Users')->document($userId)->update($firestoreUpdateData);
        
        return true;
    }

    public function getAllUsers()
    {
        $documents = $this->firestore->getDb()->collection('Users')->documents();
        $users = [];
        
        foreach ($documents as $document) {
            $userData = $document->data();
            unset($userData['password']); // Remove password from response
            
            $users[] = [
                'id' => $document->id(),
                'uid' => $document->id(),
                'data' => $userData
            ];
        }
        
        return $users;
    }

    public function deleteUser($userId)
    {
        // Delete all user histories first
        $deletedHistoryCount = $this->userHistoryService->deleteAllUserHistory($userId);
        
        // Delete the user
        $this->firestore->getDb()->collection('Users')->document($userId)->delete();
        
        return [
            'user_deleted' => true,
            'history_deleted_count' => $deletedHistoryCount
        ];
    }

    public function generatePasswordResetToken($email)
    {
        $user = $this->findUserByEmail($email);
        
        if (!$user) {
            return null;
        }

        // Generate a secure random token
        $token = bin2hex(random_bytes(32));
        $expiresAt = now()->addHours(1)->toISOString(); // Token expires in 1 hour

        // Store the reset token in Firestore
        $resetData = [
            'user_id' => $user['id'],
            'email' => $email,
            'token' => $token,
            'expires_at' => $expiresAt,
            'created_at' => now()->toISOString(),
            'used' => false
        ];

        $this->firestore->getDb()->collection('PasswordResetTokens')->add($resetData);

        return [
            'token' => $token,
            'expires_at' => $expiresAt,
            'user_id' => $user['id']
        ];
    }

    public function verifyPasswordResetToken($token)
    {
        $query = $this->firestore->getDb()
            ->collection('PasswordResetTokens')
            ->where('token', '=', $token)
            ->where('used', '=', false)
            ->limit(1);
        
        $documents = $query->documents();
        
        foreach ($documents as $document) {
            $data = $document->data();
            
            // Check if token is expired
            if (now()->isAfter($data['expires_at'])) {
                return null;
            }
            
            return [
                'id' => $document->id(),
                'data' => $data
            ];
        }
        
        return null;
    }

    public function resetPassword($token, $newPassword)
    {
        $resetToken = $this->verifyPasswordResetToken($token);
        
        if (!$resetToken) {
            return false;
        }

        $userId = $resetToken['data']['user_id'];
        
        // Update user password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->firestore->getDb()->collection('Users')->document($userId)->update([
            ['path' => 'password', 'value' => $hashedPassword],
            ['path' => 'updated_at', 'value' => now()->toISOString()]
        ]);

        // Mark token as used
        $this->firestore->getDb()->collection('PasswordResetTokens')->document($resetToken['id'])->update([
            ['path' => 'used', 'value' => true],
            ['path' => 'used_at', 'value' => now()->toISOString()]
        ]);

        return true;
    }

    public function createUserSession($userId, $ipAddress, $userAgent)
    {
        // Generate a secure session token
        $sessionToken = bin2hex(random_bytes(32));
        
        // Create session data
        $sessionData = [
            'user_id' => $userId,
            'session_token' => $sessionToken,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => now()->toISOString(),
            'last_activity' => now()->toISOString(),
            'is_active' => true
        ];

        // Store session in Firestore
        $this->firestore->getDb()->collection('UserSessions')->add($sessionData);

        return $sessionToken;
    }

    public function validateUserSession($sessionToken)
    {
        $query = $this->firestore->getDb()
            ->collection('UserSessions')
            ->where('session_token', '=', $sessionToken)
            ->where('is_active', '=', true)
            ->limit(1);
        
        $documents = $query->documents();
        
        foreach ($documents as $document) {
            $data = $document->data();
            
            // Update last activity
            $this->firestore->getDb()->collection('UserSessions')->document($document->id())->update([
                ['path' => 'last_activity', 'value' => now()->toISOString()]
            ]);
            
            return [
                'id' => $document->id(),
                'data' => $data
            ];
        }
        
        return null;
    }

    public function invalidateUserSession($sessionToken)
    {
        $query = $this->firestore->getDb()
            ->collection('UserSessions')
            ->where('session_token', '=', $sessionToken)
            ->where('is_active', '=', true)
            ->limit(1);
        
        $documents = $query->documents();
        
        foreach ($documents as $document) {
            // Mark session as inactive
            $this->firestore->getDb()->collection('UserSessions')->document($document->id())->update([
                ['path' => 'is_active', 'value' => false],
                ['path' => 'logged_out_at', 'value' => now()->toISOString()]
            ]);
            
            return true;
        }
        
        return false;
    }

    public function invalidateAllUserSessions($userId)
    {
        $query = $this->firestore->getDb()
            ->collection('UserSessions')
            ->where('user_id', '=', $userId)
            ->where('is_active', '=', true);
        
        $documents = $query->documents();
        $invalidatedCount = 0;
        
        foreach ($documents as $document) {
            // Mark session as inactive
            $this->firestore->getDb()->collection('UserSessions')->document($document->id())->update([
                ['path' => 'is_active', 'value' => false],
                ['path' => 'logged_out_at', 'value' => now()->toISOString()]
            ]);
            
            $invalidatedCount++;
        }
        
        return $invalidatedCount;
    }

    public function getUserFromSession($sessionToken)
    {
        $session = $this->validateUserSession($sessionToken);
        
        if (!$session) {
            return null;
        }
        
        $userId = $session['data']['user_id'];
        return $this->findUserById($userId);
    }

    public function verifyPassword($inputPassword, $hashedPassword)
    {
        return password_verify($inputPassword, $hashedPassword);
    }
}
