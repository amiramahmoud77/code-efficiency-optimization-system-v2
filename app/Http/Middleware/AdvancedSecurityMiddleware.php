<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Carbon\Carbon;

class AdvancedSecurityMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $userId = auth()->id();
        $ip = $request->ip();
        $userAgent = $request->userAgent();

        // Check for suspicious patterns
        if ($this->isSuspiciousRequest($request, $userId, $ip, $userAgent)) {
            return response()->json([
                'message' => 'Request blocked due to suspicious activity',
                'code' => 'SECURITY_VIOLATION'
            ], 403);
        }

        // Track user activity
        $this->trackUserActivity($userId, $ip, $userAgent);

        // Check for session hijacking
        if ($this->detectSessionHijacking($userId, $ip, $userAgent)) {
            auth()->logout();
            return response()->json([
                'message' => 'Session terminated due to security concerns',
                'code' => 'SESSION_HIJACKING_DETECTED'
            ], 401);
        }

        return $next($request);
    }

    private function isSuspiciousRequest(Request $request, $userId, $ip, $userAgent): bool
    {
        // Check for rapid requests from same IP
        $key = "rapid_requests:{$ip}";
        Redis::incr($key);
        Redis::expire($key, 60);

        if (Redis::get($key) > 100) { // More than 100 requests per minute
            return true;
        }

        // Check for unusual user agents
        $suspiciousAgents = ['bot', 'crawler', 'spider', 'scraper'];
        foreach ($suspiciousAgents as $agent) {
            if (stripos($userAgent, $agent) !== false && !$request->is('api/*')) {
                return true;
            }
        }

        return false;
    }

    private function trackUserActivity($userId, $ip, $userAgent): void
    {
        $key = "user_activity:{$userId}";
        $activity = [
            'ip' => $ip,
            'user_agent' => $userAgent,
            'last_seen' => now()->toISOString(),
        ];

        Redis::hset($key, 'current', json_encode($activity));
        Redis::expire($key, 86400); // 24 hours
    }

    private function detectSessionHijacking($userId, $ip, $userAgent): bool
    {
        if (!$userId) return false;

        $key = "user_activity:{$userId}";
        $currentActivity = Redis::hget($key, 'current');

        if (!$currentActivity) return false;

        $activity = json_decode($currentActivity, true);

        // Check if IP or user agent changed
        $ipChanged = $activity['ip'] !== $ip;
        $agentChanged = $activity['user_agent'] !== $userAgent;

        // If both changed, it's suspicious
        return $ipChanged && $agentChanged;
    }
}
