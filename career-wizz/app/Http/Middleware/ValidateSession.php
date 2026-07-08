<?php

namespace App\Http\Middleware;

use App\Services\UserService;
use App\Services\SSOUserService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateSession
{
    protected $userService;
    protected $ssoUserService;

    public function __construct(UserService $userService, SSOUserService $ssoUserService)
    {
        $this->userService = $userService;
        $this->ssoUserService = $ssoUserService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $sessionToken = $request->header('X-Session-Token') ?? $request->input('session_token');

        if (!$sessionToken) {
            // For API requests, return JSON error
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session token required'
                ], 401);
            }
            
            // For web requests, redirect to login
            return redirect('/login');
        }

        $user = $this->userService->getUserFromSession($sessionToken) 
            ?? $this->ssoUserService->getSSOUserFromSession($sessionToken);

        if (!$user) {
            // For API requests, return JSON error
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired session'
                ], 401);
            }
            
            // For web requests, redirect to login
            return redirect('/login');
        }

        // Add user data to request for use in controllers
        $request->merge(['authenticated_user' => $user]);

        return $next($request);
    }
}
