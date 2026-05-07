<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;

class RateLimitMiddleware
{
    public function handle(Request $request, Closure $next, $maxAttempts = 60, $decayMinutes = 1)
    {
        $key = 'rate_limit:' . $request->ip() . ':' . $request->route()->getName();
        
        if (Redis::exists($key)) {
            $attempts = Redis::get($key);
            if ($attempts >= $maxAttempts) {
                return response()->json([
                    'message' => 'Too many attempts. Please try again later.',
                    'retry_after' => Redis::ttl($key)
                ], 429);
            }
        }
        
        Redis::incr($key);
        Redis::expire($key, $decayMinutes * 60);
        
        return $next($request);
    }
}
