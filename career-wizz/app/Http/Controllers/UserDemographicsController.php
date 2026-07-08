<?php

namespace App\Http\Controllers;

use App\Services\UserService;
use App\Services\SSOUserService;
use Illuminate\Http\Request;

class UserDemographicsController extends Controller
{
    protected $userService;
    protected $ssoUserService;

    public function __construct(UserService $userService, SSOUserService $ssoUserService)
    {
        $this->userService = $userService;
        $this->ssoUserService = $ssoUserService;
    }

    public function getUserDemographics(Request $request)
    {
        try {
            $regularUsers = $this->userService->getAllUsers();
            $ssoUsers = $this->ssoUserService->getAllSSOUsers();

            $countriesData = $this->getCountriesData($regularUsers, $ssoUsers);
            $citiesData = $this->getCitiesData($regularUsers, $ssoUsers);

            return response()->json([
                'success' => true,
                'message' => 'User demographics retrieved successfully',
                'data' => [
                    'countries' => $countriesData,
                    'cities' => $citiesData
                ],
                'timestamp' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            \Log::error('User demographics retrieval failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve user demographics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function getCountriesData($regularUsers, $ssoUsers)
    {
        $countryCounts = [];
        $allUsers = array_merge($regularUsers, $ssoUsers);

        foreach ($allUsers as $user) {
            $userData = isset($user['data']) ? $user['data'] : $user;
            
            $country = $userData['country'] ?? null;
            
            if ($this->isValidLocationData($country)) {
                $country = trim($country);
                if (!isset($countryCounts[$country])) {
                    $countryCounts[$country] = 0;
                }
                $countryCounts[$country]++;
            }
        }

        arsort($countryCounts);

        $countries = [];
        foreach ($countryCounts as $country => $count) {
            $countries[] = [
                'name' => $country,
                'count' => $count
            ];
        }

        return $countries;
    }

    private function getCitiesData($regularUsers, $ssoUsers)
    {
        $cityCounts = [];
        $allUsers = array_merge($regularUsers, $ssoUsers);
        $totalValidUsers = 0;

        foreach ($allUsers as $user) {
            $userData = isset($user['data']) ? $user['data'] : $user;
            
            $city = $userData['city'] ?? null;
            $country = $userData['country'] ?? null;
            
            if ($this->isValidLocationData($city) && $this->isValidLocationData($country)) {
                $city = trim($city);
                $country = trim($country);
                $cityKey = $city . ', ' . $country;
                
                if (!isset($cityCounts[$cityKey])) {
                    $cityCounts[$cityKey] = [
                        'city' => $city,
                        'country' => $country,
                        'count' => 0
                    ];
                }
                $cityCounts[$cityKey]['count']++;
                $totalValidUsers++;
            }
        }

        uasort($cityCounts, function($a, $b) {
            return $b['count'] - $a['count'];
        });

        $cities = [];
        foreach ($cityCounts as $cityData) {
            $percentage = $totalValidUsers > 0 
                ? round(($cityData['count'] / $totalValidUsers) * 100, 1) 
                : 0;
            
            $cities[] = [
                'city' => $cityData['city'],
                'country' => $cityData['country'],
                'count' => $cityData['count'],
                'percentage' => $percentage
            ];
        }

        return array_slice($cities, 0, 10);
    }

    private function isValidLocationData($value)
    {
        if ($value === null || $value === '') {
            return false;
        }
        
        $value = trim(strtolower($value));
        
        return $value !== 'unknown' && $value !== '';
    }
}
