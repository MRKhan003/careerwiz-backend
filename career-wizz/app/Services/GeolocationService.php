<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeolocationService
{
    /**
     * Get city and country from IP address using ipapi.co
     *
     * @param string $ipAddress
     * @return array
     */
    public function getLocationFromIP($ipAddress)
    {
        try {
            // Skip for local/private/reserved IPs
            if ($this->isPrivateIP($ipAddress)) {
                return [
                    'city' => 'Unknown',
                    'country' => 'Unknown'
                ];
            }

            $response = Http::timeout(5)
                ->withHeaders(['User-Agent' => 'career-wizz-backend/1.0'])
                ->get("https://ipapi.co/{$ipAddress}/json/");
            
            if ($response->successful()) {
                $data = $response->json();
                
                return [
                    'city' => $data['city'] ?? 'Unknown',
                    'country' => $data['country_name'] ?? 'Unknown'
                ];
            }

            return [
                'city' => 'Unknown',
                'country' => 'Unknown'
            ];
        } catch (\Exception $e) {
            Log::error('Geolocation service error: ' . $e->getMessage(), [
                'ip' => $ipAddress
            ]);
            
            return [
                'city' => 'Unknown',
                'country' => 'Unknown'
            ];
        }
    }

    /**
     * Check if IP address is private/local
     * 
     * @param string $ipAddress
     * @return bool
     */
    private function isPrivateIP($ipAddress)
    {
        // Normalize possible Forwarded header host:port or IPv6 with port
        if (is_string($ipAddress)) {
            $ipAddress = trim($ipAddress);
            if (str_contains($ipAddress, ',')) {
                $parts = explode(',', $ipAddress);
                $ipAddress = trim($parts[0]);
            }
            // Strip port for IPv4
            if (preg_match('/^\d+\.\d+\.\d+\.\d+:\d+$/', $ipAddress)) {
                $ipAddress = explode(':', $ipAddress)[0];
            }
            // Strip brackets/port for IPv6 like [::1]:443
            if (preg_match('/^\[.*\]/', $ipAddress)) {
                $ipAddress = trim($ipAddress, '[]');
                if (str_contains($ipAddress, ']:')) {
                    $ipAddress = substr($ipAddress, 0, strpos($ipAddress, ']:'));
                }
            }
        }

        // Localhost shortcuts
        if ($ipAddress === '127.0.0.1' || $ipAddress === '::1' || $ipAddress === 'localhost') {
            return true;
        }

        // Use PHP filter to detect private and reserved ranges
        $isValidPublic = filter_var($ipAddress, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        return $isValidPublic === false;
    }

    /**
     * Get user's real IP address from request
     * 
     * @param \Illuminate\Http\Request $request
     * @return string
     */
    public function getUserIP($request)
    {
        // Check for forwarded IP first (for load balancers/proxies)
        $ip = $request->header('X-Forwarded-For');
        if ($ip) {
            $ips = explode(',', $ip);
            $ip = trim($ips[0]);
        }

        // RFC 7239 Forwarded: for=198.51.100.17;proto=https;by=203.0.113.43
        if (!$ip) {
            $forwarded = $request->header('Forwarded');
            if ($forwarded && preg_match('/for=\"?\[?([^;\"]+)\]?/i', $forwarded, $m)) {
                $ip = $m[1];
            }
        }

        // Other common headers
        if (!$ip) {
            $ip = $request->header('X-Real-IP');
        }
        if (!$ip) {
            $ip = $request->header('CF-Connecting-IP'); // Cloudflare
        }

        // Final fallback to request IP
        if (!$ip) {
            $ip = $request->ip();
        }

        return $ip ?: '127.0.0.1';
    }
}



