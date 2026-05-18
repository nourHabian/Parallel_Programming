<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ApiLoggingMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        Log::info('API Request Started', [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_id' => auth()->id(),
            'body' => $request->all(),
        ]);

        try {

            $response = $next($request);

            $duration = round((microtime(true) - $start) * 1000, 2);

            Log::info('API Request Finished', [
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'status' => $response->getStatusCode(),
                'duration_ms' => $duration,
            ]);

            return $response;

        } catch (\Throwable $e) {

            Log::error('API Request Failed', [
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}