<?php

namespace App\Http\Controllers;

use App\Services\UserService;
use App\Services\GeolocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    protected $userService;
    protected $geolocationService;

    public function __construct(UserService $userService, GeolocationService $geolocationService)
    {
        $this->userService = $userService;
        $this->geolocationService = $geolocationService;
    }

    public function signup(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|max:255',
                'username' => 'required|string|max:50',
                'password' => 'required|string|min:6|max:255',
                'profile_picture' => 'sometimes|string|max:255',
                'city' => 'sometimes|string|max:100',
                'country' => 'sometimes|string|max:100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Check if email already exists
            $existingUser = $this->userService->findUserByEmail($request->email);
            if ($existingUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email already registered'
                ], 409);
            }

            // Check if username already exists
            $existingUsername = $this->userService->findUserByUsername($request->username);
            if ($existingUsername) {
                return response()->json([
                    'success' => false,
                    'message' => 'Username already taken'
                ], 409);
            }

            // Get user's location from IP
            $userIP = $this->geolocationService->getUserIP($request);
            $location = $this->geolocationService->getLocationFromIP($userIP);

            // Create user data
            $userData = [
                'email' => $request->email,
                'username' => $request->username,
                'password' => $request->password,
                'profile_picture' => $request->profile_picture,
                'city' => $request->city ?? ($location['city'] ?? 'Unknown'),
                'country' => $request->country ?? ($location['country'] ?? 'Unknown'),
                'isadmin' => false,
            ];

            // Create user in Firestore
            $result = $this->userService->createUser($userData);

            // Create session token for the newly registered user
            $sessionToken = $this->userService->createUserSession($result->id(), $request->ip(), $request->userAgent());

            return response()->json([
                'success' => true,
                'message' => 'User registered successfully',
                'user_id' => $result->id(),
                'uid' => $result->id(),
                'session_token' => $sessionToken,
                'timestamp' => now()->toISOString()
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function login(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Verify credentials
            $user = $this->userService->verifyUserCredentials($request->email, $request->password);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials'
                ], 401);
            }

            // Update location if not already set
            $userData = $user['data'];
            if (empty($userData['city']) || empty($userData['country']) || 
                $userData['city'] === 'Unknown' || $userData['country'] === 'Unknown') {
                
                $userIP = $this->geolocationService->getUserIP($request);
                $location = $this->geolocationService->getLocationFromIP($userIP);
                
                $updateData = [];
                if (empty($userData['city']) || $userData['city'] === 'Unknown') {
                    $updateData['city'] = $location['city'] ?? 'Unknown';
                }
                if (empty($userData['country']) || $userData['country'] === 'Unknown') {
                    $updateData['country'] = $location['country'] ?? 'Unknown';
                }
                
                if (!empty($updateData)) {
                    $this->userService->updateUser($user['id'], $updateData);
                    // Update local user data for response
                    $user['data'] = array_merge($userData, $updateData);
                }
            }

            // Create session token for mobile
            $sessionToken = $this->userService->createUserSession($user['id'], $request->ip(), $request->userAgent());

            // Return user data (excluding password)
            $userData = $user['data'];
            unset($userData['password']);

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'user' => [
                    'id' => $user['id'],
                    'uid' => $user['id'],
                    'email' => $userData['email'],
                    'username' => $userData['username'],
                    'city' => $userData['city'] ?? null,
                    'country' => $userData['country'] ?? null,
                    'created_at' => $userData['created_at']
                ],
                'session_token' => $sessionToken,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Login failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function adminLogin(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Verify credentials
            $user = $this->userService->verifyUserCredentials($request->email, $request->password);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials'
                ], 401);
            }

            // Ensure user is admin
            $userData = $user['data'];
            if (empty($userData['isadmin']) || $userData['isadmin'] !== true) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied: admin account required'
                ], 403);
            }

            // Optionally update location if unknown
            if (empty($userData['city']) || empty($userData['country']) || 
                $userData['city'] === 'Unknown' || $userData['country'] === 'Unknown') {
                $userIP = $this->geolocationService->getUserIP($request);
                $location = $this->geolocationService->getLocationFromIP($userIP);

                $updateData = [];
                if (empty($userData['city']) || $userData['city'] === 'Unknown') {
                    $updateData['city'] = $location['city'] ?? 'Unknown';
                }
                if (empty($userData['country']) || $userData['country'] === 'Unknown') {
                    $updateData['country'] = $location['country'] ?? 'Unknown';
                }

                if (!empty($updateData)) {
                    $this->userService->updateUser($user['id'], $updateData);
                    $user['data'] = array_merge($userData, $updateData);
                    $userData = $user['data'];
                }
            }

            // Create session token
            $sessionToken = $this->userService->createUserSession($user['id'], $request->ip(), $request->userAgent());

            // Prepare response (exclude password)
            unset($userData['password']);

            return response()->json([
                'success' => true,
                'message' => 'Admin login successful',
                'user' => [
                    'id' => $user['id'],
                    'uid' => $user['id'],
                    'email' => $userData['email'],
                    'username' => $userData['username'],
                    'city' => $userData['city'] ?? null,
                    'country' => $userData['country'] ?? null,
                    'created_at' => $userData['created_at']
                ],
                'session_token' => $sessionToken,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Admin login failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getUser(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $userId = $request->user_id;
            
            // Find user by ID
            $user = $this->userService->findUserById($userId);
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            // Return user data (excluding password)
            $userData = $user['data'];
            unset($userData['password']);

            return response()->json([
                'success' => true,
                'message' => 'User retrieved successfully',
                'user' => [
                    'id' => $user['id'],
                    'uid' => $user['id'],
                    'email' => $userData['email'],
                    'username' => $userData['username'],
                    'profile_picture' => $userData['profile_picture'] ?? null,
                    'city' => $userData['city'] ?? null,
                    'country' => $userData['country'] ?? null,
                    'created_at' => $userData['created_at']
                ],
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function checkEmailExists(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Check if email exists
            $existingUser = $this->userService->findUserByEmail($request->email);
            $emailExists = $existingUser ? true : false;

            return response()->json([
                'success' => true,
                'email_exists' => $emailExists,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Email check failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function forgotPassword(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Generate password reset token
            $resetData = $this->userService->generatePasswordResetToken($request->email);

            if (!$resetData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email not found'
                ], 404);
            }

            // In a real application, you would send the reset token via email
            // For now, we'll return it in the response for testing purposes
            return response()->json([
                'success' => true,
                'message' => 'Password reset token generated successfully',
                'reset_token' => $resetData['token'],
                'expires_at' => $resetData['expires_at'],
                'note' => 'In production, this token should be sent via email',
                'timestamp' => now()->toISOString(),
                'email' => $request->email,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate password reset token',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function resetPassword(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'token' => 'required|string',
                'new_password' => 'required|string|min:6|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Reset password using token
            $success = $this->userService->resetPassword($request->token, $request->new_password);

            if (!$success) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired reset token'
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => 'Password reset successfully',
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Password reset failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function deleteUser(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|string',
                'password' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $userId = $request->user_id;
            
            $existingUser = $this->userService->findUserById($userId);
            if (!$existingUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            $isPasswordCorrect = $this->userService->verifyPassword(
                $request->password,
                $existingUser['data']['password']
            );

            if (!$isPasswordCorrect) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password is incorrect. Cannot delete user.'
                ], 401);
            }

            $deleteResult = $this->userService->deleteUser($userId);

            return response()->json([
                'success' => true,
                'message' => 'User and associated data deleted successfully',
                'user_id' => $userId,
                'deleted_history_count' => $deleteResult['history_deleted_count'],
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateUser(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|string',
                'email' => 'sometimes|email|max:255',
                'username' => 'sometimes|string|max:50',
                'password' => 'sometimes|string|min:6|max:255',
                'profile_picture' => 'sometimes|string|max:255',
                'city' => 'sometimes|string|max:100',
                'country' => 'sometimes|string|max:100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $userId = $request->user_id;
            
            // Check if user exists
            $existingUser = $this->userService->findUserById($userId);
            if (!$existingUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            // Check if email is being updated and if it already exists for another user
            if ($request->has('email') && $request->email !== $existingUser['data']['email']) {
                $emailExists = $this->userService->findUserByEmail($request->email);
                if ($emailExists && $emailExists['id'] !== $userId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Email already registered by another user'
                    ], 409);
                }
            }

            // Check if username is being updated and if it already exists for another user
            if ($request->has('username') && $request->username !== $existingUser['data']['username']) {
                $usernameExists = $this->userService->findUserByUsername($request->username);
                if ($usernameExists && $usernameExists['id'] !== $userId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Username already taken by another user'
                    ], 409);
                }
            }

            // Prepare update data (only include fields that are being updated)
            $updateData = [];
            if ($request->has('email')) {
                $updateData['email'] = $request->email;
            }
            if ($request->has('username')) {
                $updateData['username'] = $request->username;
            }
            if ($request->has('password')) {
                $updateData['password'] = $request->password; // Will be hashed in the service
            }
            if ($request->has('profile_picture')) {
                $updateData['profile_picture'] = $request->profile_picture;
            }
            if ($request->has('city')) {
                $updateData['city'] = $request->city;
            }
            if ($request->has('country')) {
                $updateData['country'] = $request->country;
            }

            if (empty($updateData)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No fields to update'
                ], 400);
            }

            // Update user in Firestore
            $result = $this->userService->updateUser($userId, $updateData);

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully',
                'user_id' => $userId,
                'uid' => $userId,
                'updated_fields' => array_keys($updateData),
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            \Log::error('User update failed: ' . $e->getMessage(), [
                'user_id' => $request->user_id ?? 'not_provided',
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Update failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'session_token' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $sessionToken = $request->session_token;
            
            // Invalidate session token
            $result = $this->userService->invalidateUserSession($sessionToken);

            if (!$result) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid session token'
                ], 401);
            }

            return response()->json([
                'success' => true,
                'message' => 'Logout successful',
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Logout failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function changePassword(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'user_id' => 'required|string',
                'old_password' => 'required|string',
                'new_password' => 'required|string|min:6|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $userId = $request->user_id;
            
            // Find user by ID
            $user = $this->userService->findUserById($userId);
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            // Verify old password
            $isPasswordCorrect = $this->userService->verifyPassword(
                $request->old_password,
                $user['data']['password']
            );

            if (!$isPasswordCorrect) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect'
                ], 401);
            }

            // Check if new password is same as old password
            if ($request->old_password === $request->new_password) {
                return response()->json([
                    'success' => false,
                    'message' => 'New password must be different from current password'
                ], 400);
            }

            // Update password
            $updateData = [
                'password' => $request->new_password
            ];
            
            $this->userService->updateUser($userId, $updateData);

            return response()->json([
                'success' => true,
                'message' => 'Password changed successfully',
                'user_id' => $userId,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Password change failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
