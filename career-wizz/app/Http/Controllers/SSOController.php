<?php

namespace App\Http\Controllers;

use App\Services\SSOUserService;
use App\Services\GeolocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SSOController extends Controller
{
    protected $ssoUserService;
    protected $geolocationService;

    public function __construct(SSOUserService $ssoUserService, GeolocationService $geolocationService)
    {
        $this->ssoUserService = $ssoUserService;
        $this->geolocationService = $geolocationService;
    }

    public function googleLogin(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'google_id' => 'required|string',
                'email' => 'required|email',
                'name' => 'required|string|max:255',
                'profile_picture' => 'sometimes|string|max:500',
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

            $googleId = $request->google_id;
            $email = $request->email;
            $name = $request->name;
            $profilePicture = $request->profile_picture;
            
            // Get user's location from IP
            $userIP = $this->geolocationService->getUserIP($request);
            $location = $this->geolocationService->getLocationFromIP($userIP);
            
            $city = $request->city ?? ($location['city'] ?? 'Unknown');
            $country = $request->country ?? ($location['country'] ?? 'Unknown');

            $existingSSOUser = $this->ssoUserService->findSSOUserByProviderId($googleId, 'google');
            
            if ($existingSSOUser) {
                $this->ssoUserService->updateSSOLastLogin($existingSSOUser['id']);
                
                // Update location if not already set or is unknown
                $userData = $existingSSOUser['data'];
                if (empty($userData['city']) || empty($userData['country']) || 
                    $userData['city'] === 'Unknown' || $userData['country'] === 'Unknown') {
                    
                    $updateData = [];
                    if (empty($userData['city']) || $userData['city'] === 'Unknown') {
                        $updateData['city'] = $city;
                    }
                    if (empty($userData['country']) || $userData['country'] === 'Unknown') {
                        $updateData['country'] = $country;
                    }
                    
                    if (!empty($updateData)) {
                        $this->ssoUserService->updateSSOUser($existingSSOUser['id'], $updateData);
                        // Update local user data for response
                        $userData = array_merge($userData, $updateData);
                    }
                }
                
                $sessionToken = $this->ssoUserService->createSSOSession($existingSSOUser['id'], $request->ip(), $request->userAgent());
                
                return response()->json([
                    'success' => true,
                    'message' => 'Google login successful',
                    'user' => [
                        'id' => $existingSSOUser['id'],
                        'uid' => $existingSSOUser['id'],
                        'email' => $userData['email'],
                        'name' => $userData['name'],
                        'provider' => 'google',
                        'profile_picture' => $userData['profile_picture'] ?? null,
                        'city' => $userData['city'] ?? null,
                        'country' => $userData['country'] ?? null,
                        'created_at' => $userData['created_at']
                    ],
                    'session_token' => $sessionToken,
                    'timestamp' => now()->toISOString()
                ]);
            }

            $ssoData = [
                'provider' => 'google',
                'provider_id' => $googleId,
                'email' => $email,
                'name' => $name,
                'profile_picture' => $profilePicture,
                'city' => $city,
                'country' => $country,
            ];

            $result = $this->ssoUserService->createSSOUser($ssoData);
            $sessionToken = $this->ssoUserService->createSSOSession($result->id(), $request->ip(), $request->userAgent());

            return response()->json([
                'success' => true,
                'message' => 'Google user created and logged in successfully',
                'user' => [
                    'id' => $result->id(),
                    'uid' => $result->id(),
                    'email' => $email,
                    'name' => $name,
                    'provider' => 'google',
                    'profile_picture' => $profilePicture,
                    'city' => $city,
                    'country' => $country,
                    'created_at' => now()->toISOString()
                ],
                'session_token' => $sessionToken,
                'timestamp' => now()->toISOString()
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Google login failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function appleLogin(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'apple_id' => 'required|string',
                'email' => 'required|email',
                'name' => 'required|string|max:255',
                'profile_picture' => 'sometimes|string|max:500',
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

            $appleId = $request->apple_id;
            $email = $request->email;
            $name = $request->name;
            $profilePicture = $request->profile_picture;
            
            // Get user's location from IP
            $userIP = $this->geolocationService->getUserIP($request);
            $location = $this->geolocationService->getLocationFromIP($userIP);
            
            $city = $request->city ?? ($location['city'] ?? 'Unknown');
            $country = $request->country ?? ($location['country'] ?? 'Unknown');

            $existingSSOUser = $this->ssoUserService->findSSOUserByProviderId($appleId, 'apple');
            
            if ($existingSSOUser) {
                $this->ssoUserService->updateSSOLastLogin($existingSSOUser['id']);
                
                // Update location if not already set or is unknown
                $userData = $existingSSOUser['data'];
                if (empty($userData['city']) || empty($userData['country']) || 
                    $userData['city'] === 'Unknown' || $userData['country'] === 'Unknown') {
                    
                    $updateData = [];
                    if (empty($userData['city']) || $userData['city'] === 'Unknown') {
                        $updateData['city'] = $city;
                    }
                    if (empty($userData['country']) || $userData['country'] === 'Unknown') {
                        $updateData['country'] = $country;
                    }
                    
                    if (!empty($updateData)) {
                        $this->ssoUserService->updateSSOUser($existingSSOUser['id'], $updateData);
                        // Update local user data for response
                        $userData = array_merge($userData, $updateData);
                    }
                }
                
                $sessionToken = $this->ssoUserService->createSSOSession($existingSSOUser['id'], $request->ip(), $request->userAgent());
                
                return response()->json([
                    'success' => true,
                    'message' => 'Apple login successful',
                    'user' => [
                        'id' => $existingSSOUser['id'],
                        'uid' => $existingSSOUser['id'],
                        'email' => $userData['email'],
                        'name' => $userData['name'],
                        'provider' => 'apple',
                        'profile_picture' => $userData['profile_picture'] ?? null,
                        'city' => $userData['city'] ?? null,
                        'country' => $userData['country'] ?? null,
                        'created_at' => $userData['created_at']
                    ],
                    'session_token' => $sessionToken,
                    'timestamp' => now()->toISOString()
                ]);
            }

            $ssoData = [
                'provider' => 'apple',
                'provider_id' => $appleId,
                'email' => $email,
                'name' => $name,
                'profile_picture' => $profilePicture,
                'city' => $city,
                'country' => $country,
            ];

            $result = $this->ssoUserService->createSSOUser($ssoData);
            $sessionToken = $this->ssoUserService->createSSOSession($result->id(), $request->ip(), $request->userAgent());

            return response()->json([
                'success' => true,
                'message' => 'Apple user created and logged in successfully',
                'user' => [
                    'id' => $result->id(),
                    'uid' => $result->id(),
                    'email' => $email,
                    'name' => $name,
                    'provider' => 'apple',
                    'profile_picture' => $profilePicture,
                    'city' => $city,
                    'country' => $country,
                    'created_at' => now()->toISOString()
                ],
                'session_token' => $sessionToken,
                'timestamp' => now()->toISOString()
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Apple login failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function getSSOUser(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'sso_user_id' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $ssoUserId = $request->sso_user_id;
            $ssoUser = $this->ssoUserService->getSSOUserById($ssoUserId);
            
            if (!$ssoUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'SSO user not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'SSO user retrieved successfully',
                'user' => [
                    'id' => $ssoUser['id'],
                    'uid' => $ssoUser['id'],
                    'email' => $ssoUser['data']['email'],
                    'username' => $ssoUser['data']['name'],
                    'provider' => $ssoUser['data']['provider'],
                    'profile_picture' => $ssoUser['data']['profile_picture'] ?? null,
                    'city' => $ssoUser['data']['city'] ?? null,
                    'country' => $ssoUser['data']['country'] ?? null,
                    'created_at' => $ssoUser['data']['created_at'],
                    'last_login' => $ssoUser['data']['last_login'] ?? null
                ],
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve SSO user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getAllSSOUsers(Request $request)
    {
        try {
            $ssoUsers = $this->ssoUserService->getAllSSOUsers();

            return response()->json([
                'success' => true,
                'message' => 'SSO users retrieved successfully',
                'users' => $ssoUsers,
                'count' => count($ssoUsers),
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve SSO users',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function deleteSSOUser(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'sso_user_id' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $ssoUserId = $request->sso_user_id;
            
            $ssoUser = $this->ssoUserService->getSSOUserById($ssoUserId);
            if (!$ssoUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'SSO user not found'
                ], 404);
            }

            $this->ssoUserService->deleteSSOUser($ssoUserId);

            return response()->json([
                'success' => true,
                'message' => 'SSO user deleted successfully',
                'sso_user_id' => $ssoUserId,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete SSO user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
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
            $result = $this->ssoUserService->invalidateSSOSession($sessionToken);

            if (!$result) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid session token'
                ], 401);
            }

            return response()->json([
                'success' => true,
                'message' => 'SSO logout successful',
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'SSO logout failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function checkSSOEmailExists(Request $request)
    {
        try {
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

            $existingSSOUser = $this->ssoUserService->findSSOUserByEmailAnyProvider($request->email);
            $emailExists = $existingSSOUser ? true : false;

            return response()->json([
                'success' => true,
                'email_exists' => $emailExists,
                'provider' => $existingSSOUser ? $existingSSOUser['data']['provider'] : null,
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'SSO email check failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
